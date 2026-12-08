<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Data\Slug;

use Klsoft\Yii3CmsEntities\Data\Entities\Slug;
use Doctrine\ORM\EntityManagerInterface;

/** @api*/
final readonly class SlugRepository implements SlugRepositoryInterface
{
    public function __construct(private EntityManagerInterface $entityManager) {}

    #[\Override]
    public function save(Slug $slug): void
    {
        $this->entityManager->persist($slug);
        $this->entityManager->flush();
    }


    #[\Override]
    public function find(string $id): ?Slug
    {
        return $this->entityManager->find(Slug::class, $id);
    }
}
