<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Data\Category;

use Klsoft\Yii3CmsAdminBootstrap5\Data\Event\EntityChangedResult;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface;
use Klsoft\Yii3CmsEntities\Data\EntityLog\EntityEventType;
use Klsoft\Yii3CmsEntities\Data\Entities\Category;
use Klsoft\Yii3CmsEntities\Data\Entities\Meta;
use Klsoft\Yii3CmsEntities\Data\Entities\NavItem;
use Klsoft\Yii3CmsEntities\Data\Entities\PostCategory;
use Klsoft\Yii3CmsEntities\Data\Entities\Slug;

/** @api */
final readonly class CategoryRepository implements CategoryRepositoryInterface
{
    public function __construct(private EntityManagerInterface $entityManager) {}


    #[\Override]
    public function save(Category $category, array $metaItems, array $childCategories): EntityChangedResult
    {
        $isNewEntity = $this->entityManager->find(Category::class, $category->getSlug()) === null;
        $catItemIds = [];
        $category->setMetaItems(new ArrayCollection([]));
        $this->entityManager->persist($category);
        if (count($metaItems) > 0) {
            $metaItemsCollection = new ArrayCollection();
            foreach ($metaItems as $metaItem) {
                $metaItemsCollection->add($metaItem);
            }
            $category->setMetaItems($metaItemsCollection);
            foreach ($category->getMetaItems() as $metaItem) {
                $this->entityManager->persist($metaItem);
            }
        }
        foreach ($childCategories as $catItem) {
            $catItem->setParent($category);
            $this->entityManager->persist($catItem);
            $catItemIds[] = $catItem->getSlug();
        }
        if (!$isNewEntity) {
            $qb = $this->entityManager->createQueryBuilder()
                ->update(Category::class, 'c')
                ->set('c.parent', ':nullParent')
                ->where('c.parent = :parent')
                ->setParameter('nullParent', null)
                ->setParameter('parent', $category->getSlug());

            if (count($catItemIds) > 0) {
                $qb = $qb
                    ->andWhere($qb->expr()->notIn('c.slug', ':catItemIds'))
                    ->setParameter('catItemIds', $catItemIds);
            }
            $qb->getQuery()->execute();
        }
        $this->entityManager->flush();

        return new EntityChangedResult($category, $isNewEntity ? EntityEventType::Insert : EntityEventType::Update);
    }

    #[\Override]
    public function updateSlug(Category $category, Slug $slug): EntityChangedResult
    {
        $newCategory = new Category();
        $newCategory->setSlug($slug);
        $newCategory->setName($category->getName());
        $newCategory->setSummary($category->getSummary());
        $newCategory->setSummaryImgPath($category->getSummaryImgPath());
        $newCategory->setOrder($category->getOrder());
        $newCategory->setCreatedByUser($category->getCreatedByUser());
        $metaItems = [];
        /** @var array<Meta> $removedMetaItems */
        $removedMetaItems = $category->getMetaItems();
        foreach ($removedMetaItems as $metaItem) {
            $meta = new Meta();
            $meta->setName($metaItem->getName());
            $meta->setContent($metaItem->getContent());
            $metaItems[] = $meta;
        }
        /** @var Collection<int, Meta> $collection */
        $collection = new ArrayCollection($metaItems);
        $newCategory->setMetaItems($collection);

        $this->entityManager->wrapInTransaction(function ($em) use ($removedMetaItems, $category, $newCategory) {
            foreach ($newCategory->getMetaItems() as $metaItem) {
                $em->persist($metaItem);
            }
            $em->persist($newCategory);
            $em->flush();

            $this->updateCategoryParent($category, $newCategory, $em);
            $this->updatePostCategory($category, $newCategory, $em);
            /** @var string $categorySlugId */
            $categorySlugId = $category->getSlug()?->getId();
            /** @var string $newCategorySlugId */
            $newCategorySlugId = $newCategory->getSlug()?->getId();
            $this->updateNavItems($categorySlugId, $newCategorySlugId, $em);

            $em->remove($category);
            /** @var Slug $slug */
            $slug = $category->getSlug();
            $em->remove($slug);
            foreach ($removedMetaItems as $metaItem) {
                $em->remove($metaItem);
            }
            $em->flush();
        });

        return new EntityChangedResult($newCategory, EntityEventType::Insert);
    }

    private function updateCategoryParent(
        Category               $oldCategory,
        Category               $newCategory,
        EntityManagerInterface $em
    ): void {
        $em->createQueryBuilder()
            ->update(Category::class, 'c')
            ->set('c.parent', ':newCategory')
            ->where('c.parent = :oldCategory')
            ->setParameter('oldCategory', $oldCategory->getSlug())
            ->setParameter('newCategory', $newCategory->getSlug())
            ->getQuery()
            ->execute();
    }

    private function updatePostCategory(
        Category               $oldCategory,
        Category               $newCategory,
        EntityManagerInterface $em
    ): void {
        $em->createQueryBuilder()
            ->update(PostCategory::class, 'p')
            ->set('p.category', ':newCategory')
            ->where('p.category = :oldCategory')
            ->setParameter('oldCategory', $oldCategory->getSlug())
            ->setParameter('newCategory', $newCategory->getSlug())
            ->getQuery()
            ->execute();
    }

    private function updateNavItems(
        string                 $oldSlug,
        string                 $newSlug,
        EntityManagerInterface $em
    ): void {
        $em->createQueryBuilder()
            ->update(NavItem::class, 'n')
            ->set('n.value', ':newSlug')
            ->where('n.value = :oldSlug')
            ->setParameter('oldSlug', $oldSlug)
            ->setParameter('newSlug', $newSlug)
            ->getQuery()
            ->execute();
    }

    #[\Override]
    public function delete(array $slugs): array
    {
        $deletedEntities = [];
        foreach ($slugs as $slug) {
            $category = $this->entityManager->find(Category::class, $slug);
            if ($category !== null) {
                $categoryRemoved = clone $category;
                $removedMataItems = $category->getMetaItems();
                $this->entityManager->remove($category);
                $deletedEntities[] = new EntityChangedResult($categoryRemoved, EntityEventType::Delete);
                foreach ($removedMataItems as $metaItem) {
                    $this->entityManager->remove($metaItem);
                }
                $this->entityManager->remove($slug);
            }
        }
        $this->entityManager->flush();

        return $deletedEntities;
    }

    #[\Override]
    public function find(String $slugId): ?Category
    {
        return $this->entityManager->find(Category::class, $slugId);
    }

    #[\Override]
    public function findByName(string $name): ?Category
    {
        /** @var Category|null $category */
        $category = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(Category::class, 'c')
            ->where('c.name = :name')
            ->setParameter('name', $name)
            ->getQuery()
            ->getOneOrNullResult();

        return $category;
    }

    #[\Override]
    public function getAll(): array
    {
        /** @var array<Category> $result */
        $result = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(Category::class, 'c')
            ->orderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();

        return $result;
    }

    #[\Override]
    public function findAllByNameLikeTo(
        string $text,
        int    $offset = 0,
        ?int   $limit = 20,
        string $sort = 'name',
        string $order = 'ASC'
    ): array {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(Category::class, 'c')
            ->setFirstResult($offset);
        if ($limit !== null) {
            $qb->setMaxResults($limit);
        }

        /** @var array<Category> $result */
        $result = $qb
            ->where($qb->expr()->like('c.name', ':text'))
            ->setParameter('text', '%' . $text . '%')
            ->orderBy("c.$sort", $order)
            ->getQuery()
            ->getResult();

        return $result;
    }

    #[\Override]
    public function findAllWithoutParentAndNotEqualCurrentCategoryByNameLikeTo(
        string $text,
        ?string $currentCategoryId = null,
        int    $offset = 0,
        ?int   $limit = 20,
        string $sort = 'name',
        string $order = 'ASC'
    ): array {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(Category::class, 'c')
            ->setFirstResult($offset);
        if ($limit !== null) {
            $qb->setMaxResults($limit);
        }

        /** @var array<Category> $result */
        $result = $qb
            ->where($qb->expr()->isNull('c.parent'), $qb->expr()->neq('c.slug', ':slug'), $qb->expr()->like('c.name', ':text'))
            ->setParameter('text', '%' . $text . '%')
            ->setParameter('slug', $currentCategoryId)
            ->orderBy("c.$sort", $order)
            ->getQuery()
            ->getResult();

        return $result;
    }

    #[\Override]
    public function findByParent(Category $parent): array
    {
        /** @var array<Category> $result */
        $result = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(Category::class, 'c')
            ->where('c.parent = :parent')
            ->setParameter('parent', $parent->getSlug())
            ->orderBy('c.order', 'ASC')
            ->getQuery()
            ->getResult();

        return $result;
    }
}
