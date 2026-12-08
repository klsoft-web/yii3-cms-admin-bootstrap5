<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Page;

use Klsoft\Yii3CmsEntities\Data\Event\EntityChanged;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Messages\App;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Post\PostRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Rbac\Permission as RbacPermission;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Role\RoleRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Slug\SlugRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Data\User\UserRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Form\DeleteEntitiesForm;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Klsoft\Yii3Authz\Permission;
use Klsoft\Yii3CmsEntities\Data\Entities\Meta;
use Klsoft\Yii3CmsEntities\Data\Entities\Post;
use Klsoft\Yii3CmsEntities\Data\Entities\Slug;
use Klsoft\Yii3CmsEntities\Data\Post\PostStatus;
use Klsoft\Yii3CmsEntities\Data\Post\PostType;
use Klsoft\Yii3DataReaderDoctrine\DoctrineDataReader;
use Klsoft\Yii3DataReaderDoctrine\Filter\ObjectEquals;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Http\Status;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\HydratorAttribute\RouteArgument;
use Yiisoft\Router\UrlGeneratorInterface;
use Klsoft\Yii3CmsAdminBootstrap5\TranslatorInterface;
use Yiisoft\View\WebView;
use Yiisoft\Yii\Auth\Session\AuthManager;
use Yiisoft\Widget\WidgetFactory;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/** @api */
final class PageController
{
    public function __construct(
        private readonly EntityManagerInterface   $entityManager,
        private readonly PostRepositoryInterface  $postRepository,
        private readonly SlugRepositoryInterface  $slugRepository,
        private readonly UserRepositoryInterface  $userRepository,
        private readonly RoleRepositoryInterface  $roleRepository,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly AuthManager              $authManager,
        private readonly FormHydrator             $formHydrator,
        private readonly TranslatorInterface      $translator,
        private readonly UrlGeneratorInterface    $urlGenerator,
        private readonly CurrentRoute             $currentRoute,
        private readonly ResponseFactoryInterface $responseFactory,
        private WebViewRenderer                   $viewRenderer,
        WebView                                   $webView
    ) {
        $this->viewRenderer = $this->viewRenderer
            ->withLayout('@vendor/klsoft/yii3-cms-admin-bootstrap5/src/Presentation/Shared/Layout/Main/layout.php');
        WidgetFactory::setDefaultTheme('bootstrap5');
        $webView->setParameter('translator', $this->translator);
    }

    #[Permission(RbacPermission::CREATE_PAGE . '|' . RbacPermission::UPDATE_PAGE . '|' . RbacPermission::DELETE_PAGE)]
    public function list(): ResponseInterface
    {
        /** @var string $userId */
        $userId = $this->authManager->getId();

        return $this->viewRenderer
            ->render(
                __DIR__ . '/list_template',
                [
                    'dataReader' => (new DoctrineDataReader(
                        $this->entityManager,
                        Post::class
                    ))
                        ->withFilter(new ObjectEquals('post_type', PostType::Page))
                        ->withSort(Sort::any(['name'])->withOrder(['name' => 'asc'])),
                    'canUserCreatePage' => $this->authManager->can(RbacPermission::CREATE_PAGE),
                    'canUserUpdatePage' => $this->roleRepository->userHasPermission($userId, RbacPermission::UPDATE_PAGE),
                    'canUserDeletePage' => $this->authManager->can(RbacPermission::DELETE_PAGE),
                ]
            );
    }

    #[Permission(RbacPermission::CREATE_PAGE)]
    public function create(ServerRequestInterface $request): ResponseInterface
    {
        return $this->edit($request);
    }

    #[Permission(
        RbacPermission::UPDATE_PAGE,
        [
            'entity'
            => [
                '__container_entry_identifier',
                PageController::class,
                'findPostByRouteArgument',
            ],
        ]
    )]
    public function update(
        ServerRequestInterface $request,
        #[RouteArgument('id')]
        string                 $id
    ): ResponseInterface {
        return $this->edit($request, $id);
    }

    /**
     * @throws Throwable
     */
    public function findPostByRouteArgument(): Post
    {
        $id = $this->currentRoute->getArgument('id');
        if ($id !== null) {
            return $this->findPost($id);
        }
        throw new Exception($this->translator->translate(App::THE_RECORD_WAS_NOT_FOUND));
    }

    private function edit(
        ServerRequestInterface $request,
        #[RouteArgument('id')]
        ?string                $id = null
    ): ResponseInterface {
        $form = new PageForm(
            $this->slugRepository,
            $this->translator
        );
        try {
            $post = $id !== null ? $this->findPost($id) : new Post();
            if ($this->formHydrator->populateFromPost($form, $request)) {
                if (
                    $this->formHydrator->validate($form)->isValid()
                    && $this->validate($id, $post, $form)
                ) {
                    /** @var string $userId */
                    $userId = $this->authManager->getId();
                    if ($post->getSlug() === null) {
                        $post->setSlug($this->createSlug($form));
                        $post->setPostType(PostType::Page);
                        $post->setDateTime(new DateTimeImmutable());
                        $userWithRoles = $this->userRepository->find((int) $userId);
                        $post->setCreatedByUser($userWithRoles->user);
                    }
                    $post->setName($form->name);
                    $post->setContent($form->content);
                    $post->setStatus(PostStatus::from($form->status));
                    /** @var array<Meta> $metaItems */
                    $metaItems = [];
                    if ($form->description !== '') {
                        $meta = new Meta();
                        $meta->setName('description');
                        $meta->setContent($form->description);
                        $metaItems[] = $meta;
                    }

                    $entityChangedResult = $post->getSlug()?->getId() !== $form->slug ? $this->postRepository->updateSlug(
                        $post,
                        $this->createSlug($form),
                        $form->description === '',
                        []
                    ) : $this->postRepository->save($post, $metaItems, []);
                    $this->eventDispatcher->dispatch(new EntityChanged($entityChangedResult->entity, $entityChangedResult->entityEventType, (int) $userId));

                    return $this->responseFactory->createResponse()
                        ->withStatus(Status::FOUND)
                        ->withHeader('Location', $this->urlGenerator->generate('admin/pages'));
                }
            } else {
                if ($this->validate($id, $post, $form)) {
                    $postSlug = $post->getSlug();
                    if ($postSlug !== null) {
                        $form->id = $postSlug->getId();
                        $form->slug = $postSlug->getId();
                        $form->name = $post->getName();
                        $form->content = $post->getContent();
                        $form->status = $post->getStatus()->value;
                        foreach ($post->getMetaItems() as $metaItem) {
                            if ($metaItem->getName() === 'description') {
                                $form->description = $metaItem->getContent();
                            }
                        }
                    }
                }
            }
        } catch (Throwable $throwable) {
            $form->addError($throwable->getMessage());
        }

        return $this->viewRenderer->render(
            __DIR__ . '/edit_template',
            [
                'form' => $form,
                'canUserChangeExistingSlug' => $this->authManager->can(RbacPermission::CHANGE_EXISTING_PAGE_SLUG),
            ]
        );
    }

    /**
     * @throws Throwable
     */
    private function findPost(string $id): Post
    {
        $post = $this->postRepository->find($id);
        if ($post !== null) {
            return $post;
        }
        throw new Exception($this->translator->translate(App::THE_RECORD_WAS_NOT_FOUND));
    }

    private function validate(
        ?string  $id,
        Post     $post,
        PageForm $form
    ): bool {
        if (
            $id !== null
            && ($post->getSlug() === null || $post->getPostType() !== PostType::Page)
        ) {
            $form->addError($this->translator->translate(App::THE_RECORD_WAS_NOT_FOUND));
            return false;
        }
        return true;
    }

    private function createSlug(PageForm $form): Slug
    {
        $slug = new Slug();
        $slug->setId($form->slug);
        $slug->setEntityClass(Post::class);
        $this->slugRepository->save($slug);

        return $slug;
    }

    #[Permission(RbacPermission::DELETE_PAGE)]
    public function delete(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $form = new DeleteEntitiesForm();
            if ($this->formHydrator->populateFromPostAndValidate($form, $request)) {
                $slugs = [];
                foreach ($form->delete_ids as $id) {
                    $slug = $this->slugRepository->find((string) $id);
                    if ($slug !== null) {
                        $slugs[] = $slug;
                    }
                }
                $entityChangedResultList = $this->postRepository->delete($slugs);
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
