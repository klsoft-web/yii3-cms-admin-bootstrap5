<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Data\Rbac;

use Yiisoft\Rbac\Permission as RbacPermission;

interface RbacPermissionsRepositoryInterface
{
    /**
     * @return array<string, array<RbacPermission>> Return groups of permissions:
     */
    public function getGroupsOfPermissions(): array;
}
