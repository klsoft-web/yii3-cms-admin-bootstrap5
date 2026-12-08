<?php

declare(strict_types=1);

use Klsoft\Yii3CmsAdminBootstrap5\Console\InitCommand;

return [
    'yiisoft/yii-console' => [
        'commands' => [
            'init' => InitCommand::class,
        ],
    ],
];
