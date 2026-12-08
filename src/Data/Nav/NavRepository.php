<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Data\Nav;

use Klsoft\Yii3CmsAdminBootstrap5\Data\Event\EntityChangedResult;
use Doctrine\ORM\EntityManagerInterface;
use Klsoft\Yii3CmsEntities\Data\EntityLog\EntityEventType;
use Klsoft\Yii3CmsEntities\Data\Entities\Nav;
use Klsoft\Yii3CmsEntities\Data\Entities\NavItem;

/** @api*/
final readonly class NavRepository implements NavRepositoryInterface
{
    public function __construct(private EntityManagerInterface $entityManager) {}

    #[\Override]
    public function save(Nav $nav, array $navItems): EntityChangedResult
    {
        $isNewEntity = $nav->getId() === null;
        $navItemIds = [];
        $this->entityManager->persist($nav);
        foreach ($navItems as $navItem) {
            $navItem->setNav($nav);
            if ($navItem->getId() !== null) {
                $navItemIds[] = $navItem->getId();
            }
            $this->entityManager->persist($navItem);
        }
        if (!$isNewEntity) {
            $qb = $this->entityManager->createQueryBuilder()
                ->delete(NavItem::class, 'n')
                ->where('n.nav = :nav')
                ->setParameter('nav', $nav->getId());

            if (count($navItemIds) > 0) {
                $qb = $qb
                    ->andWhere($qb->expr()->notIn('n.id', ':navItemIds'))
                    ->setParameter('navItemIds', $navItemIds);
            }
            $qb->getQuery()->execute();
        }
        $this->entityManager->flush();

        return new EntityChangedResult($nav, $isNewEntity ? EntityEventType::Insert : EntityEventType::Update);
    }

    #[\Override]
    public function delete(array $ids): array
    {
        $deletedEntities = [];
        foreach ($ids as $id) {
            $nav = $this->entityManager->find(Nav::class, $id);
            if ($nav !== null) {
                $navRemoved = clone $nav;
                $this->entityManager->createQueryBuilder()
                    ->delete(NavItem::class, 'n')
                    ->where('n.nav = :nav')
                    ->setParameter('nav', $nav->getId())
                    ->getQuery()
                    ->execute();
                $this->entityManager->remove($nav);
                $deletedEntities[] = new EntityChangedResult($navRemoved, EntityEventType::Delete);
            }
        }
        $this->entityManager->flush();

        return $deletedEntities;
    }

    #[\Override]
    public function find(int $id): ?Nav
    {
        return $this->entityManager->find(Nav::class, $id);
    }

    #[\Override]
    public function findByName(string $name): ?Nav
    {
        /** @var Nav|null $nav */
        $nav = $this->entityManager->createQueryBuilder()
            ->select('n')
            ->from(Nav::class, 'n')
            ->where('n.name = :name')
            ->setParameter('name', $name)
            ->getQuery()
            ->getOneOrNullResult();

        return $nav;
    }

    #[\Override]
    public function findNavItem(int $id): ?NavItem
    {
        return $this->entityManager->find(NavItem::class, $id);
    }

    #[\Override]
    public function getAllNavItemsByNav(Nav $nav, ?NavItem $parent = null): array
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('n')
            ->from(NavItem::class, 'n')
            ->where('n.nav = :nav');
        if ($parent !== null) {
            $qb->andWhere('n.parent = :parent');
            $qb->setParameter('parent', $parent->getId());
        } else {
            $qb->andWhere($qb->expr()->isNull('n.parent'));
        }
        return (array) $qb
            ->setParameter('nav', $nav->getId())
            ->orderBy('n.order', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
