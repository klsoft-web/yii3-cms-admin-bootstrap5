<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Data\Event;

use Klsoft\Yii3CmsEntities\Data\EntityLog\EntityEventType;
use Klsoft\Yii3CmsEntities\Data\Id\IdProviderInterface;

final readonly class EntityChangedResult
{
    public function __construct(public IdProviderInterface $entity, public EntityEventType $entityEventType) {}
}
