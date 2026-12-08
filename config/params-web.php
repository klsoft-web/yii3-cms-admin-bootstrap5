<?php

declare(strict_types=1);

use Yiisoft\Definitions\Reference;

return [
    'yiisoft/view' => [
        'parameters' => [
            'adminGridView' => Reference::to(Klsoft\Yii3CmsAdminBootstrap5\GridView::class),
        ],
    ],
];
