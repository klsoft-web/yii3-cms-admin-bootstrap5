<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Data\Category;

use Klsoft\Yii3CmsAdminBootstrap5\Data\Event\EntityChangedResult;
use Klsoft\Yii3CmsEntities\Data\Entities\Category;
use Klsoft\Yii3CmsEntities\Data\Entities\Meta;
use Klsoft\Yii3CmsEntities\Data\Entities\Slug;
use Throwable;

/** @api*/
interface CategoryRepositoryInterface
{
    /**
     * @param Category $category
     * @param array<Meta> $metaItems
     * @param array<Category> $childCategories
     * @throws Throwable
     */
    public function save(Category $category, array $metaItems, array $childCategories): EntityChangedResult;

    /**
     * @throws Throwable
     */
    public function updateSlug(Category $category, Slug $slug): EntityChangedResult;

    /**
     * @param array<Slug> $slugs
     * @return array<EntityChangedResult>
     * @throws Throwable
     */
    public function delete(array $slugs): array;

    /**
     * @throws Throwable
     */
    public function find(String $slugId): ?Category;

    public function findByName(string $name): ?Category;

    /**
     * @return array<Category>
     */
    public function getAll(): array;

    /**
     * @return array<Category>
     */
    public function findAllByNameLikeTo(
        string $text,
        int    $offset,
        ?int   $limit,
        string $sort = '',
        string $order = ''
    ): array;

    /**
     * @return array<Category>
     */
    public function findAllWithoutParentAndNotEqualCurrentCategoryByNameLikeTo(
        string $text,
        ?string $currentCategoryId,
        int    $offset,
        ?int   $limit,
        string $sort = '',
        string $order = ''
    ): array;

    /**
     * @return array<Category>
     */
    public function findByParent(Category $parent): array;
}
