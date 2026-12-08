<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Data\Slug;

use Klsoft\Yii3CmsEntities\Data\Entities\Slug;
use Throwable;

interface SlugRepositoryInterface
{
    public function save(Slug $slug): void;

    /**
     * @throws Throwable
     */
    public function find(string $id): ?Slug;
}
