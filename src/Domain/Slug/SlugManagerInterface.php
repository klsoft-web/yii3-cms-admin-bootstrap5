<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Domain\Slug;

interface SlugManagerInterface
{
    public function create(string $text): string;
}
