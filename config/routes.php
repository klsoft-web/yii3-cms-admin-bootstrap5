<?php

declare(strict_types=1);

use Klsoft\Yii3CmsAuthBootstrap5\Authentication;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Authz\ApiAuthorization;
use Klsoft\Yii3Authz\Middleware\Authorization;
use Yiisoft\Csrf\CsrfTokenMiddleware;
use Yiisoft\ErrorHandler\Middleware\ErrorCatcher;
use Yiisoft\Router\Group;
use Yiisoft\Router\Route;
use Yiisoft\Session\SessionMiddleware;
use Yiisoft\Yii\Auth\Session\Login\Cookie\CookieLoginMiddleware;

return [
    Group::create(prefix: '/admin')
        ->prependMiddleware(
            ErrorCatcher::class,
            SessionMiddleware::class,
            CookieLoginMiddleware::class,
            CsrfTokenMiddleware::class,
            Authentication::class,
            Authorization::class
        )
        ->routes(
            Route::get('/forbidden')
                ->action(Presentation\Forbidden\Action::class)
                ->name('admin/forbidden'),
            Route::get('/posts')
                ->action([Presentation\Post\PostController::class, 'list'])
                ->name('admin/posts'),
            Route::methods(['GET', 'POST'], '/post')
                ->action([Presentation\Post\PostController::class, 'create'])
                ->name('admin/create-post'),
            Route::methods(['GET', 'POST'], '/post/{id}')
                ->action([Presentation\Post\PostController::class, 'update'])
                ->name('admin/update-post'),
            Route::get('/pages')
                ->action([Presentation\Page\PageController::class, 'list'])
                ->name('admin/pages'),
            Route::methods(['GET', 'POST'], '/page')
                ->action([Presentation\Page\PageController::class, 'create'])
                ->name('admin/create-page'),
            Route::methods(['GET', 'POST'], '/page/{id}')
                ->action([Presentation\Page\PageController::class, 'update'])
                ->name('admin/update-page'),
            Route::get('/categories')
                ->action([Presentation\Category\CategoryController::class, 'list'])
                ->name('admin/categories'),
            Route::methods(['GET', 'POST'], '/category')
                ->action([Presentation\Category\CategoryController::class, 'create'])
                ->name('admin/create-category'),
            Route::methods(['GET', 'POST'], '/category/{id}')
                ->action([Presentation\Category\CategoryController::class, 'update'])
                ->name('admin/update-category'),
            Route::post('/category-find-child-categories')
                ->action([Presentation\Category\CategoryController::class, 'findChildCategories'])
                ->name('admin/category-find-child-categories'),
            Route::post('/category-fetch-child-categories')
                ->action([Presentation\Category\CategoryController::class, 'fetchChildCategories'])
                ->name('admin/category-fetch-child-categories'),
            Route::get('/navs')
                ->action([Presentation\Nav\NavController::class, 'list'])
                ->name('admin/navs'),
            Route::methods(['GET', 'POST'], '/nav')
                ->action([Presentation\Nav\NavController::class, 'create'])
                ->name('admin/create-nav'),
            Route::methods(['GET', 'POST'], '/nav/{id}')
                ->action([Presentation\Nav\NavController::class, 'update'])
                ->name('admin/update-nav'),
            Route::post('/nav-find-entities')
                ->action([Presentation\Nav\NavController::class, 'findEntities'])
                ->name('admin/nav-find-entities'),
            Route::post('/nav-fetch-nav-items')
                ->action([Presentation\Nav\NavController::class, 'fetchNavItems'])
                ->name('admin/nav-fetch-nav-items'),
            Route::get('/users')
                ->action([Presentation\User\UserController::class, 'list'])
                ->name('admin/users'),
            Route::methods(['GET', 'POST'], '/user')
                ->action([Presentation\User\UserController::class, 'create'])
                ->name('admin/create-user'),
            Route::methods(['GET', 'POST'], '/user/{id}')
                ->action([Presentation\User\UserController::class, 'update'])
                ->name('admin/update-user'),
            Route::get('/roles')
                ->action([Presentation\Role\RoleController::class, 'list'])
                ->name('admin/roles'),
            Route::methods(['GET', 'POST'], '/role')
                ->action([Presentation\Role\RoleController::class, 'create'])
                ->name('admin/create-role'),
            Route::methods(['GET', 'POST'], '/role/{id}')
                ->action([Presentation\Role\RoleController::class, 'update'])
                ->name('admin/update-role'),
            Route::methods(['GET', 'POST'], '/cache')
                ->action(Presentation\Cache\Action::class)
                ->name('admin/cache'),
            Route::get('/log')
                ->action(Presentation\Log\Action::class)
                ->name('admin/log'),
            Route::get('/file-browser/browser/{type}')
                ->action([Presentation\FileBrowser\FileBrowserController::class, 'browser'])
                ->name('admin/file-browser/browser'),
        ),

    Group::create(prefix: '/admin')
        ->prependMiddleware(
            ErrorCatcher::class,
            SessionMiddleware::class,
            CookieLoginMiddleware::class,
            CsrfTokenMiddleware::class,
            Authentication::class,
            ApiAuthorization::class
        )
        ->routes(
            Route::post('/posts')
                ->action([Presentation\Post\PostController::class, 'delete'])
                ->name('admin/posts/delete'),
            Route::post('/pages')
                ->action([Presentation\Page\PageController::class, 'delete'])
                ->name('admin/pages/delete'),
            Route::post('/categories')
                ->action([Presentation\Category\CategoryController::class, 'delete'])
                ->name('admin/categories/delete'),
            Route::post('/navs')
                ->action([Presentation\Nav\NavController::class, 'delete'])
                ->name('admin/navs/delete'),
            Route::post('/file-browser/files')
                ->action([Presentation\FileBrowser\FileBrowserController::class, 'files'])
                ->name('admin/file-browser/files'),
            Route::post('/file-browser/create-folder')
                ->action([Presentation\FileBrowser\FileBrowserController::class, 'createFolder'])
                ->name('admin/file-browser/create-folder'),
            Route::post('/file-browser/upload')
                ->action([Presentation\FileBrowser\FileBrowserController::class, 'upload'])
                ->name('admin/file-browser/upload'),
            Route::post('/users')
                ->action([Presentation\User\UserController::class, 'delete'])
                ->name('admin/users/delete'),
            Route::post('/roles')
                ->action([Presentation\Role\RoleController::class, 'delete'])
                ->name('admin/roles/delete'),
            Route::post('/slug')
                ->action(Presentation\Slug\Action::class)
                ->name('admin/slug'),
        ),
];
