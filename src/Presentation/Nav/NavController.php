<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Nav;

use Klsoft\Yii3CmsAdminBootstrap5\Data\Category\CategoryRepositoryInterface;
use Klsoft\Yii3CmsEntities\Data\Event\EntityChanged;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Messages\App;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Nav\NavRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Post\PostRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Rbac\Permission as RbacPermission;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Role\RoleRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Data\User\UserRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Form\DeleteEntitiesForm;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Klsoft\Yii3Authz\Permission;
use Klsoft\Yii3CmsEntities\Data\Entities\Category;
use Klsoft\Yii3CmsEntities\Data\Entities\Nav;
use Klsoft\Yii3CmsEntities\Data\Entities\NavItem;
use Klsoft\Yii3CmsEntities\Data\Entities\Post;
use Klsoft\Yii3CmsEntities\Data\Nav\NavItemType;
use Klsoft\Yii3CmsEntities\Data\Nav\NavPosition;
use Klsoft\Yii3DataReaderDoctrine\DoctrineDataReader;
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
final class NavController
{
    public function __construct(
        private readonly EntityManagerInterface      $entityManager,
        private readonly NavRepositoryInterface      $navRepository,
        private readonly PostRepositoryInterface     $postRepository,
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

    #[Permission(RbacPermission::CREATE_NAVIGATION . '|' . RbacPermission::UPDATE_NAVIGATION . '|' . RbacPermission::DELETE_NAVIGATION)]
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
                        Nav::class,
                        ['id', 'name', 'position', 'order']
                    ))
                        ->withSort(Sort::any(['name', 'position', 'order'])->withOrder(['name' => 'asc'])),
                    'canUserCreateNav' => $this->authManager->can(RbacPermission::CREATE_NAVIGATION),
                    'canUserUpdateNav' => $this->roleRepository->userHasPermission($userId, RbacPermission::UPDATE_NAVIGATION),
                    'canUserDeleteNav' => $this->authManager->can(RbacPermission::DELETE_NAVIGATION),
                ]
            );
    }

    #[Permission(RbacPermission::CREATE_NAVIGATION)]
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
                NavController::class,
                'findNavByRouteArgument',
            ],
        ]
    )]
    public function update(
        ServerRequestInterface $request,
        #[RouteArgument('id')]
        int                    $id
    ): ResponseInterface {
        return $this->edit($request, $id);
    }

    /**
     * @throws Throwable
     */
    public function findNavByRouteArgument(): Nav
    {
        $id = $this->currentRoute->getArgument('id');
        if ($id !== null) {
            $nav = $this->entityManager->find(Nav::class, $id);
            if ($nav !== null) {
                return $nav;
            }
        }
        throw new Exception($this->translator->translate(App::THE_RECORD_WAS_NOT_FOUND));
    }

    private function edit(
        ServerRequestInterface $request,
        #[RouteArgument('id')]
        ?int                   $id = null
    ): ResponseInterface {
        $form = new NavForm(
            $this->navRepository,
            $this->translator
        );
        try {
            $nav = new Nav();
            if ($id !== null) {
                $nav = $this->navRepository->find($id);
                if ($nav === null) {
                    throw new Exception($this->translator->translate(App::THE_RECORD_WAS_NOT_FOUND));
                }
            }
            if ($this->formHydrator->populateFromPost($form, $request)) {
                $navItems = [];
                /** @var array<string, string> $value */
                foreach ($form->nav_items as $value) {
                    $navItem = new NavItem();
                    if ($value['id'] !== '') {
                        $navItem = $this->navRepository->findNavItem((int) $value['id']);
                    }
                    if ($navItem !== null) {
                        $navItem->setName($value['name']);
                        $navItem->setNavItemType(NavItemType::from($value['nav_item_type']));
                        $navItem->setValue($value['value']);
                        $navItem->setOrder((int) $value['order']);
                        $navItems[] = $navItem;
                    }
                }
                $form->nav_items = $navItems;

                if (
                    $this->formHydrator->validate($form)->isValid()
                    && $this->validate($id, $nav, $form)
                ) {
                    /** @var string $userId */
                    $userId = $this->authManager->getId();
                    $nav->setName($form->name);
                    $nav->setPosition(NavPosition::from($form->position));
                    $nav->setOrder($form->order);
                    if ($nav->getId() === null) {
                        $userWithRoles = $this->userRepository->find((int) $userId);
                        $nav->setCreatedByUser($userWithRoles->user);
                    }

                    $entityChangedResult = $this->navRepository->save($nav, $navItems);
                    $this->eventDispatcher->dispatch(new EntityChanged($entityChangedResult->entity, $entityChangedResult->entityEventType, (int) $userId));

                    return $this->responseFactory->createResponse()
                        ->withStatus(Status::FOUND)
                        ->withHeader('Location', $this->urlGenerator->generate('admin/navs'));
                }
            } else {
                if (
                    $this->validate($id, $nav, $form)
                    && $nav->getId() !== null
                ) {
                    $form->id = $nav->getId();
                    $form->name = $nav->getName();
                    $form->position = $nav->getPosition()->value;
                    $form->order = $nav->getOrder();
                    $form->nav_items = $this->navRepository->getAllNavItemsByNav($nav);
                }
            }
        } catch (Throwable $throwable) {
            $form->addError($throwable->getMessage());
        }

        return $this->viewRenderer->render(
            __DIR__ . '/edit_template',
            [
                'form' => $form,
            ]
        );
    }

    private function validate(
        ?int    $id,
        Nav     $nav,
        NavForm $form
    ): bool {
        if (
            $id !== null
            && $nav->getId() === null
        ) {
            $form->addError($this->translator->translate(App::THE_RECORD_WAS_NOT_FOUND));
            return false;
        }
        return true;
    }

    #[Permission(RbacPermission::CREATE_NAVIGATION . '|' . RbacPermission::UPDATE_NAVIGATION)]
    public function findEntities(ServerRequestInterface $request): ResponseInterface
    {
        $form = new FindEntitiesForm();
        $entities = [];
        if ($this->formHydrator->populateFromPostAndValidate($form, $request)) {
            if ($form->entity_type === 'Category') {
                $entities = array_map(fn(Category $category) => ['id' => $category->getSlug()?->getId(), 'name' => $category->getName()], $this->categoryRepository->findAllByNameLikeTo($form->search, 0, 5));
            } else {
                $entities = array_map(fn(Post $post) => ['id' => $post->getSlug()?->getId(), 'name' => $post->getName()], $this->postRepository->findAllPagesByNameLikeTo($form->search, 0, 5));
            }
        }
        return $this->viewRenderer->renderPartial(
            __DIR__ . '/found_entities_template',
            [
                'data' => $entities,
            ]
        );
    }

    #[Permission(RbacPermission::CREATE_NAVIGATION . '|' . RbacPermission::UPDATE_NAVIGATION)]
    public function fetchNavItems(ServerRequestInterface $request): ResponseInterface
    {
        $form = new NavItemsForm();
        $navItems = [];
        if ($this->formHydrator->populateFromPostAndValidate($form, $request)) {
            foreach ($form->nav_items as $item) {
                $navItem = new NavItem();
                $navItem->setNavItemType($form->nav_item_type === AddNavItemType::Url->value ? NavItemType::Url : NavItemType::Slug);
                $navItem->setName($item['name']);
                $navItem->setValue($item['value']);
                $navItem->setOrder(1);
                $navItems[] = $navItem;
            }
        }
        return $this->viewRenderer->renderPartial(
            __DIR__ . '/nav_items_template',
            [
                'navItems' => $navItems,
            ]
        );
    }

    #[Permission(RbacPermission::DELETE_NAVIGATION)]
    public function delete(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $form = new DeleteEntitiesForm();
            if ($this->formHydrator->populateFromPostAndValidate($form, $request)) {
                $entityChangedResultList = $this->navRepository->delete($form->delete_ids);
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
