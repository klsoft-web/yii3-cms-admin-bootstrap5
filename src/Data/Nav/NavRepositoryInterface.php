<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Data\Nav;

use Klsoft\Yii3CmsAdminBootstrap5\Data\Event\EntityChangedResult;
use Klsoft\Yii3CmsEntities\Data\Entities\Nav;
use Klsoft\Yii3CmsEntities\Data\Entities\NavItem;
use Throwable;

interface NavRepositoryInterface
{
    /**
     * @param Nav $nav
     * @param array<NavItem> $navItems
     * @return EntityChangedResult
     * @throws Throwable
     */
    public function save(Nav $nav, array $navItems): EntityChangedResult;

    /**
     * @param array<string|int> $ids
     * @return array<EntityChangedResult>
     * @throws Throwable
     */
    public function delete(array $ids): array;

    /**
     * @throws Throwable
     */
    public function find(int $id): ?Nav;

    public function findByName(string $name): ?Nav;

    /**
     * @throws Throwable
     */
    public function findNavItem(int $id): ?NavItem;

    public function getAllNavItemsByNav(Nav $nav, ?NavItem $parent = null): array;
}
