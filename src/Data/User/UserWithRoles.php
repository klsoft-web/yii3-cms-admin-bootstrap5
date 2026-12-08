<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Data\User;

use Klsoft\Yii3CmsEntities\Data\Entities\User;

final readonly class UserWithRoles
{
    /**
     * @param User $user
     * @param array<string, bool> $roles
     */
    public function __construct(
        public User  $user,
        public array $roles,
    ) {}
}
