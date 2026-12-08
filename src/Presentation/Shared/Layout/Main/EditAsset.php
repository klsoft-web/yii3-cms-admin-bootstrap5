<?php

declare(strict_types=1);

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Layout\Main;

use Yiisoft\Assets\AssetBundle;

final class EditAsset extends AssetBundle
{
    public ?string $basePath = '@assets/admin';
    public ?string $baseUrl = '@assetsUrl/admin';
    public ?string $sourcePath = '@vendor/klsoft/yii3-cms-admin-bootstrap5/assets/main';

    public array $css = [
        'edit.css',
    ];

    public array $js = [
        'edit.js',
    ];

    public array $depends = [
        MainAsset::class,
        CkeditorAsset::class,
    ];
}
