<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Post;

use Klsoft\Yii3CmsAdminBootstrap5\Data\Category\CategoryRepositoryInterface;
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
use Klsoft\Yii3CmsEntities\Data\Entities\PostCategory;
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
final class PostController
{
    public function __construct(
        private readonly EntityManagerInterface      $entityManager,
        private readonly PostRepositoryInterface     $postRepository,
        private readonly SlugRepositoryInterface     $slugRepository,
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly UserRepositoryInterface     $userRepository,
        private readonly RoleRepositoryInterface     $roleRepository,
        private readonly EventDispatcherInterface    $eventDispatcher,
        private readonly AuthManager                 $authManager,
        private readonly FormHydrator                $formHydrator,
        private readonly TranslatorInterface         $translator,
        private readonly UrlGeneratorInterface       $urlGenerator,
        private readonly CurrentRoute                $currentRoute,
        private readonly ResponseFactoryInterface    $responseFactory,
        private WebViewRenderer                      $viewRenderer,
        WebView                                      $webView
    ) {
        $this->viewRenderer = $this->viewRenderer
            ->withLayout('@vendor/klsoft/yii3-cms-admin-bootstrap5/src/Presentation/Shared/Layout/Main/layout.php');
        WidgetFactory::setDefaultTheme('bootstrap5');
        $webView->setParameter('translator', $this->translator);
    }

    #[Permission(RbacPermission::CREATE_POST . '|' . RbacPermission::UPDATE_POST . '|' . RbacPermission::DELETE_POST)]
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
                        ->withFilter(new ObjectEquals('post_type', PostType::Post))
                        ->withSort(Sort::any(['date_time'])->withOrder(['date_time' => 'desc'])),
                    'canUserCreatePost' => $this->authManager->can(RbacPermission::CREATE_POST),
                    'canUserUpdatePost' => $this->roleRepository->userHasPermission($userId, RbacPermission::UPDATE_POST),
                    'canUserDeletePost' => $this->authManager->can(RbacPermission::DELETE_POST),
                ]
            );
    }

    #[Permission(RbacPermission::CREATE_POST)]
    public function create(ServerRequestInterface $request): ResponseInterface
    {
        return $this->edit($request);
    }

    #[Permission(
        RbacPermission::UPDATE_POST,
        [
            'entity'
            => [
                '__container_entry_identifier',
                PostController::class,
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
        $form = new PostForm(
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
                        $post->setPostType(PostType::Post);
                        $post->setDateTime(new DateTimeImmutable());
                        $userWithRoles = $this->userRepository->find((int) $userId);
                        $post->setCreatedByUser($userWithRoles->user);
                    }
                    $post->setName($form->name);
                    $post->setSummary($form->summary);
                    $post->setSummaryImgPath($form->summary_img_path);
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
                        $form->categories
                    ) : $this->postRepository->save($post, $metaItems, $form->categories);
                    $this->eventDispatcher->dispatch(new EntityChanged($entityChangedResult->entity, $entityChangedResult->entityEventType, (int) $userId));

                    return $this->responseFactory->createResponse()
                        ->withStatus(Status::FOUND)
                        ->withHeader('Location', $this->urlGenerator->generate('admin/posts'));
                }
                $this->setCategories($form->categories, $form);
            } else {
                if ($this->validate($id, $post, $form)) {
                    $postSlug = $post->getSlug();
                    if ($postSlug !== null) {
                        $form->id = $postSlug->getId();
                        $form->slug = $postSlug->getId();
                        $form->summary = $post->getSummary() ?? '';
                        $form->summary_img_path = $post->getSummaryImgPath();
                        $form->name = $post->getName();
                        $form->content = $post->getContent();
                        $form->status = $post->getStatus()->value;
                        foreach ($post->getMetaItems() as $metaItem) {
                            if ($metaItem->getName() === 'description') {
                                $form->description = $metaItem->getContent();
                            }
                        }
                        $this->setCategories(array_map(fn(PostCategory $postCategory) => $postCategory->getCategory()->getSlug()?->getId(), $this->postRepository->getPostCategories($post)), $form);
                    } else {
                        $this->setCategories([], $form);
                    }
                } else {
                    $this->setCategories([], $form);
                }
            }
        } catch (Throwable $throwable) {
            $form->addError($throwable->getMessage());
        }

        return $this->viewRenderer->render(
            __DIR__ . '/edit_template',
            [
                'form' => $form,
                'canUserChangeExistingSlug' => $this->authManager->can(RbacPermission::CHANGE_EXISTING_POST_SLUG),
            ]
        );
    }

    private function setCategories(array $postCategories, PostForm $form): void
    {
        $postBelongToCategories = [];
        $categories = $this->categoryRepository->getAll();
        foreach ($categories as $category) {
            /** @var string $categorySlugId */
            $categorySlugId = $category->getSlug()?->getId();
            $postBelongToCategories[$categorySlugId] = ['name' => $category->getName(), 'isPostBelongsToCategory' => in_array($categorySlugId, $postCategories)];
        }
        $form->categories = $postBelongToCategories;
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
        PostForm $form
    ): bool {
        if (
            $id !== null
            && ($post->getSlug() === null || $post->getPostType() !== PostType::Post)
        ) {
            $form->addError($this->translator->translate(App::THE_RECORD_WAS_NOT_FOUND));
            return false;
        }
        return true;
    }

    private function createSlug(PostForm $form): Slug
    {
        $slug = new Slug();
        $slug->setId($form->slug);
        $slug->setEntityClass(Post::class);
        $this->slugRepository->save($slug);

        return $slug;
    }

    #[Permission(RbacPermission::DELETE_POST)]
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
