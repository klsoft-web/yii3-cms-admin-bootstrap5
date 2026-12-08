<?php

declare(strict_types=1);

use Psr\Container\ContainerInterface;
use Klsoft\Yii3Authz\Middleware\Authorization;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Authz\ApiAuthorization;
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\YiiRouter\UrlCreator;
use Yiisoft\Yii\DataView\YiiRouter\UrlParameterProvider;

/** @var array $params */

class_alias(GridView::class, 'Klsoft\Yii3CmsAdminBootstrap5\GridView');

return [
    Authorization::class => [
        'class' => Authorization::class,
        '__construct()' => [
            'forbiddenUrl' => $params['klsoft/yii3-cms' ]['admin']['forbiddenUrl'],
        ],
    ],

    ApiAuthorization::class => [
        'class' => Authorization::class,
        '__construct()' => [
            'forbiddenUrl' => $params['klsoft/yii3-cms' ]['admin']['forbiddenUrl'],
        ],
    ],

    Klsoft\Yii3CmsAdminBootstrap5\GridView::class => static function (ContainerInterface $container) {
        return GridView::widget()
            ->urlParameterProvider($container->get(UrlParameterProvider::class))
            ->urlCreator($container->get(UrlCreator::class))
            ->sortableHeaderAscAppend(' &uarr;')
            ->sortableHeaderDescAppend(' &darr;');
    },
];
