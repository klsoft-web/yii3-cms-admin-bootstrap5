<?php

declare(strict_types=1);

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Layout\Main;

use Yiisoft\Assets\AssetBundle;

final class MainAsset extends AssetBundle
{
    public ?string $basePath = '@assets/admin';
    public ?string $baseUrl = '@assetsUrl/admin';
    public ?string $sourcePath = '@vendor/klsoft/yii3-cms-admin-bootstrap5/assets/main';

    public array $css = [
        'admin.css',
    ];

    public array $depends = [
        BootstrapAsset::class,
        BootstrapIconsAsset::class,
    ];
}
