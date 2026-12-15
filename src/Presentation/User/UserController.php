<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\User;

use Klsoft\Yii3CmsAuthBootstrap5\Data\Auth\AuthKeyRepositoryInterface;
use Klsoft\Yii3CmsAuthBootstrap5\Domain\Auth\AuthManagerInterface;
use Klsoft\Yii3CmsEntities\Data\Event\EntityChanged;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Messages\App;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Rbac\Permission as RbacPermission;
use Klsoft\Yii3CmsAdminBootstrap5\Data\User\UserRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Data\User\UserWithRoles;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Form\DeleteEntitiesForm;
use Doctrine\ORM\EntityManagerInterface;
use Klsoft\Yii3Authz\Permission;
use Klsoft\Yii3CmsEntities\Data\Entities\User;
use Klsoft\Yii3CmsEntities\Data\User\UserStatus;
use Klsoft\Yii3DataReaderDoctrine\DoctrineDataReader;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Http\Status;
use Yiisoft\Router\HydratorAttribute\RouteArgument;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Security\PasswordHasher;
use Klsoft\Yii3CmsAdminBootstrap5\TranslatorInterface;
use Yiisoft\View\WebView;
use Yiisoft\Yii\Auth\Session\AuthManager;
use Yiisoft\Widget\WidgetFactory;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/** @api */
final class UserController
{
    public function __construct(
        private readonly EntityManagerInterface       $entityManager,
        private readonly UserRepositoryInterface      $userRepository,
        private readonly AuthManagerInterface         $authManagerAuth,
        private readonly AuthKeyRepositoryInterface   $authKeyRepository,
        private readonly PasswordHasher               $passwordHasher,
        private readonly AuthManager                  $authManager,
        private readonly EventDispatcherInterface     $eventDispatcher,
        private readonly FormHydrator                 $formHydrator,
        private readonly TranslatorInterface          $translator,
        private readonly UrlGeneratorInterface        $urlGenerator,
        private readonly ResponseFactoryInterface     $responseFactory,
        private WebViewRenderer                       $viewRenderer,
        WebView                                       $webView
    ) {
        $this->viewRenderer = $this->viewRenderer
            ->withLayout('@vendor/klsoft/yii3-cms-admin-bootstrap5/src/Presentation/Shared/Layout/Main/layout.php');
        WidgetFactory::setDefaultTheme('bootstrap5');
        $webView->setParameter('translator', $this->translator);
    }

    #[Permission(RbacPermission::CREATE_USER . '|' . RbacPermission::UPDATE_USER . '|' . RbacPermission::DELETE_USER)]
    public function list(): ResponseInterface
    {
        return $this->viewRenderer
            ->withLayout('@vendor/klsoft/yii3-cms-admin-bootstrap5/src/Presentation/Shared/Layout/Main/layout.php')
            ->render(
                __DIR__ . '/list_template',
                [
                    'dataReader' => (new DoctrineDataReader(
                        $this->entityManager,
                        User::class,
                        ['id', 'name', 'email', 'status'],
                    ))
                        ->withSort(Sort::any(['name'])->withOrder(['name' => 'asc'])),
                    'canUserCreateUser' => $this->authManager->can(RbacPermission::CREATE_USER),
                    'canUserUpdateUser' => $this->authManager->can(RbacPermission::UPDATE_USER),
                    'canUserDeleteUser' => $this->authManager->can(RbacPermission::DELETE_USER),
                ],
            );
    }

    #[Permission(RbacPermission::CREATE_USER)]
    public function create(ServerRequestInterface $request): ResponseInterface
    {
        return $this->edit($request);
    }

    #[Permission(RbacPermission::UPDATE_USER)]
    public function update(
        ServerRequestInterface $request,
        #[RouteArgument('id')]
        int                    $id,
    ): ResponseInterface {
        return $this->edit($request, $id);
    }

    private function edit(
        ServerRequestInterface $request,
        #[RouteArgument('id')]
        ?int                   $id = null,
    ): ResponseInterface {
        $form = new UserForm(
            $this->userRepository,
            $this->authManagerAuth,
            $this->translator,
        );
        try {
            $userWithRoles = $id !== null ? $this->userRepository->find($id) : $this->userRepository->create();
            if ($this->formHydrator->populateFromPost($form, $request)) {
                $roles = [];
                foreach ($userWithRoles->roles as $name => $_) {
                    $roles[$name] = in_array($name, $form->roles);
                }
                $form->roles = $roles;
                if (
                    $this->formHydrator->validate($form)->isValid()
                    && $this->validate($id, $userWithRoles, $form)
                ) {
                    /** @var string $userId */
                    $userId = $this->authManager->getId();
                    $user = $userWithRoles->user;
                    $user->setName($form->name);
                    $user->setEmail($form->email);
                    if (
                        $user->getId() === null
                        || $user->getPasswordHash() !== $form->password
                    ) {
                        $user->setPasswordHash($this->passwordHasher->hash($form->password));
                    }
                    $user->setStatus(UserStatus::from($form->status));
                    if (
                        $user->getId() === null
                        || $user->getStatus() === UserStatus::Inactive
                    ) {
                        $user->setAuthKey($this->authKeyRepository->generate());
                    }

                    $entityChangedResult = $this->userRepository->save(new UserWithRoles($user, $form->roles));
                    $this->eventDispatcher->dispatch(new EntityChanged($user, $entityChangedResult->entityEventType, (int) $userId));

                    return $this->responseFactory->createResponse()
                        ->withStatus(Status::FOUND)
                        ->withHeader('Location', $this->urlGenerator->generate('admin/users'));
                }
            } else {
                if (
                    $this->validate($id, $userWithRoles, $form)
                    && $userWithRoles->user->getId() !== null
                ) {
                    $form->id = $userWithRoles->user->getId();
                    $form->name = $userWithRoles->user->getName();
                    $form->email = $userWithRoles->user->getEmail();
                    $form->password = $userWithRoles->user->getPasswordHash();
                    $form->password_hash = $userWithRoles->user->getPasswordHash();
                    $form->status = $userWithRoles->user->getStatus()->value;
                } else {
                    $form->password = $this->authManagerAuth->generatePassword();
                }
                $form->roles = $userWithRoles->roles;
            }
        } catch (Throwable $throwable) {
            $form->addError($throwable->getMessage());
        }

        return $this->viewRenderer->render(
            __DIR__ . '/edit_template',
            [
                'form' => $form,
            ],
        );
    }

    private function validate(
        ?int          $id,
        UserWithRoles $userWithRoles,
        UserForm      $form,
    ): bool {
        if (
            $id !== null
            && $userWithRoles->user->getId() === null
        ) {
            $form->addError($this->translator->translate(App::THE_RECORD_WAS_NOT_FOUND));
            return false;
        }
        return true;
    }

    #[Permission(RbacPermission::DELETE_USER)]
    public function delete(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $form = new DeleteEntitiesForm();
            if ($this->formHydrator->populateFromPostAndValidate($form, $request)) {
                $entityChangedResultList = $this->userRepository->delete($form->delete_ids);
                /** @var int $userId */
                $userId = $this->authManager->getId();
                foreach ($entityChangedResultList as $entityChangedResult) {
                    $this->eventDispatcher->dispatch(new EntityChanged($entityChangedResult->entity, $entityChangedResult->entityEventType, $userId));
                }
            }
            return $this->responseFactory->createResponse()->withStatus(Status::OK);
        } catch (Throwable $throwable) {
            $response = $this->responseFactory->createResponse(Status::INTERNAL_SERVER_ERROR);
            $response->getBody()->write($throwable->getMessage());
            return $response;
        }
    }
}
