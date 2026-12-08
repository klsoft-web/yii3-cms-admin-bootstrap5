<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Data\Post;

use Klsoft\Yii3CmsAdminBootstrap5\Data\Event\EntityChangedResult;
use Klsoft\Yii3CmsEntities\Data\Entities\Meta;
use Klsoft\Yii3CmsEntities\Data\Entities\Post;
use Klsoft\Yii3CmsEntities\Data\Entities\Slug;
use Throwable;

/** @api*/
interface PostRepositoryInterface
{
    /**
     * @param array<Meta> $metaItems
     * @param array<string, array<string, mixed>> $categories
     * @throws Throwable
     */
    public function save(Post $post, array $metaItems, array $categories): EntityChangedResult;

    /**
     * @throws Throwable
     */
    public function updateSlug(Post $post, Slug $slug, bool $removeMetaItems, array $categories): EntityChangedResult;

    /**
     * @param array<Slug> $slugs
     * @return array<EntityChangedResult>
     * @throws Throwable
     */
    public function delete(array $slugs): array;

    /**
     * @throws Throwable
     */
    public function find(String $slugId): ?Post;

    public function findByName(string $name): ?Post;

    /**
     * @return array<Post>
     */
    public function findAllPagesByNameLikeTo(
        string $text,
        int    $offset,
        ?int   $limit,
        string $sort = '',
        string $order = ''
    ): array;

    public function getPostCategories(Post $post): array;
}
