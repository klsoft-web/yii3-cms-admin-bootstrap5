<?php

declare(strict_types=1);

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Layout\Main;

use Yiisoft\Assets\AssetBundle;

final class CkeditorAsset extends AssetBundle
{
    public ?string $basePath = '@assets/admin';
    public ?string $baseUrl = '@assetsUrl/admin';
    public ?string $sourcePath = '@vendor/npm-asset/ckeditor';

    public array $js = [
        'ckeditor.js',
    ];
}
