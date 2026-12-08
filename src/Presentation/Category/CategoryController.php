<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Category;

use Klsoft\Yii3CmsAdminBootstrap5\Data\Category\CategoryRepositoryInterface;
use Klsoft\Yii3CmsEntities\Data\Event\EntityChanged;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Messages\App;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Rbac\Permission as RbacPermission;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Role\RoleRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Slug\SlugRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Data\User\UserRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Form\DeleteEntitiesForm;
use Doctrine\ORM\EntityManagerInterface;
use Klsoft\Yii3Authz\Permission;
use Klsoft\Yii3CmsEntities\Data\Entities\Category;
use Klsoft\Yii3CmsEntities\Data\Entities\Meta;
use Klsoft\Yii3CmsEntities\Data\Entities\Slug;
use Klsoft\Yii3DataReaderDoctrine\DoctrineDataReader;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Exception;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Http\Status;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\HydratorAttribute\RouteArgument;
use Yiisoft\Router\RouteCollectionInterface;
use Yiisoft\Router\UrlGeneratorInterface;
use Klsoft\Yii3CmsAdminBootstrap5\TranslatorInterface;
use Yiisoft\View\WebView;
use Yiisoft\Yii\Auth\Session\AuthManager;
use Yiisoft\Widget\WidgetFactory;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/** @api */
final class CategoryController
{
    public function __construct(
        private readonly EntityManagerInterface      $entityManager,
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly SlugRepositoryInterface     $slugRepository,
        private readonly UserRepositoryInterface     $userRepository,
        private readonly RoleRepositoryInterface     $roleRepository,
        private readonly AuthManager                 $authManager,
        private readonly EventDispatcherInterface    $eventDispatcher,
        private readonly FormHydrator                $formHydrator,
        private readonly TranslatorInterface         $translator,
        private readonly RouteCollectionInterface    $routeCollection,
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

    #[Permission(RbacPermission::CREATE_CATEGORY . '|' . RbacPermission::UPDATE_CATEGORY . '|' . RbacPermission::DELETE_CATEGORY)]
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
                        Category::class
                    ))
                        ->withSort(Sort::any(['name', 'order'])->withOrder(['name' => 'asc'])),
                    'canUserCreateCategory' => $this->authManager->can(RbacPermission::CREATE_CATEGORY),
                    'canUserUpdateCategory' => $this->roleRepository->userHasPermission($userId, RbacPermission::UPDATE_CATEGORY),
                    'canUserDeleteCategory' => $this->authManager->can(RbacPermission::DELETE_CATEGORY),
                ]
            );
    }

    #[Permission(RbacPermission::CREATE_CATEGORY)]
    public function create(ServerRequestInterface $request): ResponseInterface
    {
        return $this->edit($request);
    }

    #[Permission(
        RbacPermission::UPDATE_CATEGORY,
        [
            'entity'
            => [
                '__container_entry_identifier',
                CategoryController::class,
                'findCategoryByRouteArgument',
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
    public function findCategoryByRouteArgument(): Category
    {
        $id = $this->currentRoute->getArgument('id');
        if ($id !== null) {
            return $this->findCategory($id);
        }
        throw new Exception($this->translator->translate(App::THE_RECORD_WAS_NOT_FOUND));
    }

    private function edit(
        ServerRequestInterface $request,
        ?string                $id = null
    ): ResponseInterface {
        $form = new CategoryForm(
            $this->slugRepository,
            $this->routeCollection,
            $this->translator
        );
        try {
            $category = $id !== null ? $this->findCategory($id) : new Category();
            if ($this->formHydrator->populateFromPost($form, $request)) {
                $childCategories = [];
                /** @var array<string, string> $value */
                foreach ($form->child_categories as $value) {
                    $catItem = $this->categoryRepository->find($value['id']);
                    if ($catItem !== null) {
                        $catItem->setOrder((int) $value['order']);
                        $childCategories[] = $catItem;
                    }
                }
                $form->child_categories = $childCategories;

                if (
                    $this->formHydrator->validate($form)->isValid()
                    && $this->validate($id, $category, $form)
                ) {
                    /** @var int $userId */
                    $userId = $this->authManager->getId();
                    if ($category->getSlug() === null) {
                        $category->setSlug($this->createSlug($form));
                        $userWithRoles = $this->userRepository->find($userId);
                        $category->setCreatedByUser($userWithRoles->user);
                    }
                    $category->setName($form->name);
                    $category->setSummary($form->summary);
                    $category->setSummaryImgPath($form->summary_img_path);
                    $category->setOrder($form->order);
                    /** @var array<Meta> $metaItems */
                    $metaItems = [];
                    if ($form->description !== '') {
                        $meta = new Meta();
                        $meta->setName('description');
                        $meta->setContent($form->description);
                        $metaItems[] = $meta;
                    }
                    $entityChangedResult = $category->getSlug()?->getId() !== $form->slug ? $this->categoryRepository->updateSlug(
                        $category,
                        $this->createSlug($form)
                    ) : $this->categoryRepository->save($category, $metaItems, $childCategories);
                    $this->eventDispatcher->dispatch(new EntityChanged($entityChangedResult->entity, $entityChangedResult->entityEventType, $userId));

                    return $this->responseFactory->createResponse()
                        ->withStatus(Status::FOUND)
                        ->withHeader('Location', $this->urlGenerator->generate('admin/categories'));
                }
            } else {
                if ($this->validate($id, $category, $form)) {
                    $categorySlug = $category->getSlug();
                    if ($categorySlug !== null) {
                        $form->id = $categorySlug->getId();
                        $form->slug = $categorySlug->getId();
                        $form->summary = $category->getSummary() ?? '';
                        $form->summary_img_path = $category->getSummaryImgPath();
                        $form->name = $category->getName();
                        $form->order = $category->getOrder();
                        foreach ($category->getMetaItems() as $metaItem) {
                            if ($metaItem->getName() === 'description') {
                                $form->description = $metaItem->getContent();
                            }
                        }
                        $form->child_categories = $this->categoryRepository->findByParent($category);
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
                'canUserChangeExistingSlug' => $this->authManager->can(RbacPermission::CHANGE_EXISTING_CATEGORY_SLUG),
            ]
        );
    }

    /**
     * @throws Throwable
     */
    private function findCategory(string $id): Category
    {
        $category = $this->categoryRepository->find($id);
        if ($category !== null) {
            return $category;
        }
        throw new Exception($this->translator->translate(App::THE_RECORD_WAS_NOT_FOUND));
    }

    private function validate(
        ?string      $id,
        Category     $category,
        CategoryForm $form
    ): bool {
        if (
            $id !== null
            && $category->getSlug() === null
        ) {
            $form->addError($this->translator->translate(App::THE_RECORD_WAS_NOT_FOUND));
            return false;
        }
        return true;
    }

    private function createSlug(CategoryForm $form): Slug
    {
        $slug = new Slug();
        $slug->setId($form->slug);
        $slug->setEntityClass(Category::class);
        $this->slugRepository->save($slug);

        return $slug;
    }

    #[Permission(RbacPermission::CREATE_CATEGORY . '|' . RbacPermission::UPDATE_CATEGORY)]
    public function findChildCategories(ServerRequestInterface $request): ResponseInterface
    {
        $form = new FindChildCategoriesForm();
        $entities = [];
        if ($this->formHydrator->populateFromPostAndValidate($form, $request)) {
            $entities = array_map(
                fn(Category $category) => [
                    'id' => $category->getSlug()?->getId(),
                    'name' => $category->getName(),
                ],
                $this->categoryRepository->findAllWithoutParentAndNotEqualCurrentCategoryByNameLikeTo($form->search, $form->currentCategoryId, 0, 5)
            );
        }
        return $this->viewRenderer->renderPartial(
            __DIR__ . '/found_child_categories_template',
            [
                'data' => $entities,
            ]
        );
    }

    #[Permission(RbacPermission::CREATE_CATEGORY . '|' . RbacPermission::UPDATE_CATEGORY)]
    public function fetchChildCategories(ServerRequestInterface $request): ResponseInterface
    {
        $form = new ChildCategoriesForm();
        $childCategories = [];
        if ($this->formHydrator->populateFromPostAndValidate($form, $request)) {
            foreach ($form->child_categories as $item) {
                $childCategories[] = $this->categoryRepository->find($item['value']);
            }
        }
        return $this->viewRenderer->renderPartial(
            __DIR__ . '/child_categories_template',
            [
                'childCategories' => $childCategories,
            ]
        );
    }

    #[Permission(RbacPermission::DELETE_CATEGORY)]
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
                $entityChangedResultList = $this->categoryRepository->delete($slugs);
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
