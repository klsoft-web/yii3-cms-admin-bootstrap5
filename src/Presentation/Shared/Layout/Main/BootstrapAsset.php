<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Layout\Main;

use Yiisoft\Assets\AssetBundle;

final class BootstrapAsset extends AssetBundle
{
    public ?string $basePath = '@assets/main';
    public ?string $baseUrl = '@assetsUrl/main';
    public ?string $sourcePath = '@vendor/npm-asset/bootstrap/dist';

    public array $css = [
        'css/bootstrap.min.css',
    ];
    public array $js = [
        'js/bootstrap.bundle.min.js',
    ];
}
