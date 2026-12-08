<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Data\User;

use Klsoft\Yii3CmsAdminBootstrap5\Data\Event\EntityChangedResult;
use Klsoft\Yii3CmsEntities\Data\Entities\User;
use Throwable;

interface UserRepositoryInterface
{
    public function create(): UserWithRoles;

    /**
     * @throws Throwable
     */
    public function save(UserWithRoles $userWithRoles): EntityChangedResult;

    /**
     * @param array<string|int> $ids
     * @return array<EntityChangedResult>
     * @throws Throwable
     */
    public function delete(array $ids): array;

    /**
     * @throws Throwable
     */
    public function find(int $id): UserWithRoles;
    public function findByName(string $name): ?User;
    public function findByEmail(string $email): ?User;
}
