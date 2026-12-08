<?php

declare(strict_types=1);

use Klsoft\Yii3CmsAdminBootstrap5\Data\Category\CategoryRepository;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Category\CategoryRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Data\FileBrowser\FileBrowserRepository;
use Klsoft\Yii3CmsAdminBootstrap5\Data\FileBrowser\FileBrowserRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Nav\NavRepository;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Nav\NavRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Post\PostRepository;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Post\PostRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Rbac\RbacPermissionsRepository;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Rbac\RbacPermissionsRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Role\RoleRepository;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Role\RoleRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Slug\SlugRepository;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Slug\SlugRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Data\User\UserRepository;
use Klsoft\Yii3CmsAdminBootstrap5\Data\User\UserRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Domain\Slug\SlugManager;
use Klsoft\Yii3CmsAdminBootstrap5\Domain\Slug\SlugManagerInterface;
use Yiisoft\Aliases\Aliases;
use Yiisoft\Auth\IdentityRepositoryInterface;
use Yiisoft\Definitions\Reference;
use Yiisoft\Translator\CategorySource;
use Yiisoft\Translator\MessageFormatterInterface;
use Yiisoft\Translator\Message\Php\MessageSource;
use Yiisoft\Translator\Translator;
use Yiisoft\Translator\TranslatorInterface;

/** @var array $params */

class_alias(TranslatorInterface::class, 'Klsoft\Yii3CmsAdminBootstrap5\TranslatorInterface');

return [
    RbacPermissionsRepositoryInterface::class => RbacPermissionsRepository::class,
    RoleRepositoryInterface::class => RoleRepository::class,
    UserRepositoryInterface::class => UserRepository::class,
    SlugRepositoryInterface::class => SlugRepository::class,
    CategoryRepositoryInterface::class => CategoryRepository::class,
    PostRepositoryInterface::class => PostRepository::class,
    NavRepositoryInterface::class => NavRepository::class,
    FileBrowserRepositoryInterface::class => [
        'class' => FileBrowserRepository::class,
        '__construct()' => [
            'uploadImagesDir' => $params['klsoft/yii3-cms']['admin']['uploadImagesDir'],
            'uploadFilesDir' => $params['klsoft/yii3-cms']['admin']['uploadFilesDir'],
            'aliases' => Reference::to(Aliases::class),
        ],
    ],
    SlugManagerInterface::class => SlugManager::class,

    Klsoft\Yii3CmsAdminBootstrap5\TranslatorInterface::class => [
        'class' => Translator::class,
        '__construct()' => [
            'locale' => $params['application']['locale'],
            'fallbackLocale' => $params['yiisoft/translator']['fallbackLocale'],
            'defaultCategory' => $params['yiisoft/translator']['defaultCategory'],
            'defaultMessageFormatter ' => Reference::to(MessageFormatterInterface::class),
        ],
        'addCategorySources()' => ['categories' => [
            new CategorySource($params['yiisoft/translator']['defaultCategory'], new MessageSource($params['klsoft/yii3-cms']['admin']['messagesPath'])),
        ]],
        'reset' => function () use ($params) {
            /** @var Translator $this */
            $this->setLocale($params['application']['locale']);
        },
    ],
];
