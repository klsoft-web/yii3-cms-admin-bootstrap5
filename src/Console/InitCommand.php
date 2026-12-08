<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Console;

use Klsoft\Yii3CmsAuthBootstrap5\Data\Auth\AuthKeyRepositoryInterface;
use Klsoft\Yii3CmsAuthBootstrap5\Data\Auth\AuthRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Rbac\Permission;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Role\RoleRepositoryInterface;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Klsoft\Yii3CmsEntities\Data\Entities\Post;
use Klsoft\Yii3CmsEntities\Data\Entities\Slug;
use Klsoft\Yii3CmsEntities\Data\Entities\User;
use Klsoft\Yii3CmsEntities\Data\Post\PostStatus;
use Klsoft\Yii3CmsEntities\Data\Post\PostType;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Yiisoft\Rbac\ManagerInterface;
use Yiisoft\Rbac\Permission as RbacPermission;
use Yiisoft\Rbac\Role;
use Yiisoft\Security\PasswordHasher;
use Yiisoft\Security\Random;
use Yiisoft\Yii\Console\Application;
use Yiisoft\Yii\Console\ExitCode;

/** @api*/
#[AsCommand(
    name: 'init',
    description: 'Initialize the Yii3-CMS',
)]
final class InitCommand extends Command
{
    private const ROLE_ADMIN = 'admin';
    private const USER_ADMIN = 'admin';
    private const EMAIL_ADMIN = 'admin@example.com';

    public function __construct(
        private readonly Application                $application,
        private readonly ManagerInterface           $manager,
        private readonly RoleRepositoryInterface    $roleRepository,
        private readonly AuthRepositoryInterface    $authRepository,
        private readonly AuthKeyRepositoryInterface $authKeyRepository,
        private readonly EntityManagerInterface     $entityManager,
        private readonly PasswordHasher             $passwordHasher
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $greetInput = new ArrayInput([
            'command' => 'doctrine:orm:schema-tool:create',
        ]);
        $greetInput->setInteractive(false);

        if ($this->application->doRun($greetInput, $output) === 0) {
            $this->manager->addRole(new Role(self::ROLE_ADMIN));
            foreach ($this->roleRepository->getGroupsOfPermissions() as $permissions) {
                foreach ($permissions as $permission) {
                    if ($permission->getName() !== Permission::UPDATE_ONLY_YOUR_POSTS
                        && $permission->getName() !== Permission::UPDATE_ONLY_YOUR_PAGES
                        && $permission->getName() !== Permission::UPDATE_ONLY_YOUR_CATEGORIES
                        && $permission->getName() !== Permission::UPDATE_ONLY_YOUR_NAVIGATIONS) {
                        $this->manager->addPermission($permission);
                        $this->manager->addChild(self::ROLE_ADMIN, $permission->getName());
                    }
                }
            }
            $password = Random::string($this->authRepository->getMinPasswordLength());
            $user = new User();
            $user->setName(self::USER_ADMIN);
            $user->setEmail(self::EMAIL_ADMIN);
            $user->setPasswordHash($this->passwordHasher->hash($password));
            $user->setAuthKey($this->authKeyRepository->generate());
            $this->entityManager->persist($user);
            $this->entityManager->flush();
            /** @var int $userId */
            $userId = $user->getId();
            $this->manager->assign(self::ROLE_ADMIN, $userId);

            $symfonyStyle = new SymfonyStyle($input, $output);
            $symfonyStyle->success('Yii3 CMS has been successfully initialized!');
            $symfonyStyle->text([
                'You can use the following credentials to access the admin panel: /admin/pages',
                'Login:' . self::USER_ADMIN,
                'Password:' . $password,
            ]);

            $slug = new Slug();
            $slug->setId('home-page');
            $slug->setEntityClass(Post::class);
            $post = new Post();
            $post->setSlug($slug);
            $post->setPostType(PostType::Page);
            $post->setStatus(PostStatus::Active);
            $post->setName('My site');
            $post->setDateTime(new DateTimeImmutable());
            $post->setContent('This is the home page content created during initialization.</br>You can edit it using the <a href="/admin/pages">admin panel</a>.');
            $post->setCreatedByUser($user);
            $this->entityManager->persist($slug);
            $this->entityManager->persist($post);

            $slug = new Slug();
            $slug->setId('not-found');
            $slug->setEntityClass(Post::class);
            $post = new Post();
            $post->setSlug($slug);
            $post->setPostType(PostType::Page);
            $post->setStatus(PostStatus::Active);
            $post->setName('Not found');
            $post->setDateTime(new DateTimeImmutable());
            $post->setContent('This is the "Not Found" page content created during initialisation.</br>You can edit it using the <a href="/admin/pages">admin panel</a>.');
            $post->setCreatedByUser($user);
            $this->entityManager->persist($slug);
            $this->entityManager->persist($post);

            $this->entityManager->flush();

            return ExitCode::OK;
        }

        return ExitCode::UNSPECIFIED_ERROR;
    }
}
