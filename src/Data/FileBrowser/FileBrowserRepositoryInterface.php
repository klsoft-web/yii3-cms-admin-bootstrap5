<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Data\FileBrowser;

interface FileBrowserRepositoryInterface
{
    public function getUploadImagesDir(): string;
    public function getUploadFilesDir(): string;
    public function getUploadPath(): string;
}
