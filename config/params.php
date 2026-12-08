<?php

declare(strict_types=1);

return [
    'klsoft/yii3-cms' => [
        'admin' => [
            'forbiddenUrl' => '/admin/forbidden',
            'uploadImagesDir' => 'uploads/images',
            'uploadFilesDir' => 'uploads/files',
            'messagesPath' => __DIR__ . '/../src/Data/Messages',
        ],
    ],
];
