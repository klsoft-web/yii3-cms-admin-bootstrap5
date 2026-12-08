<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Data\FileBrowser;

use Yiisoft\Aliases\Aliases;

/** @api*/
final readonly class FileBrowserRepository implements FileBrowserRepositoryInterface
{
    public function __construct(
        private string  $uploadImagesDir,
        private string  $uploadFilesDir,
        private Aliases $aliases
    ) {}

    #[\Override]
    public function getUploadImagesDir(): string
    {
        return $this->uploadImagesDir;
    }

    #[\Override]
    public function getUploadFilesDir(): string
    {
        return $this->uploadFilesDir;
    }

    #[\Override]
    public function getUploadPath(): string
    {
        return $this->aliases->get('@public');
    }
}
