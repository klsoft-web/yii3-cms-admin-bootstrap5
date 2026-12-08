<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Data\Rbac;

use Klsoft\Yii3CmsEntities\Data\User\CreatedByUserProviderInterface;
use Yiisoft\Rbac\Item;
use Yiisoft\Rbac\RuleContext;
use Yiisoft\Rbac\RuleInterface;

final readonly class OnlyYourEntityRule implements RuleInterface
{
    /**
     * @inheritDoc
     */
    #[\Override]
    public function execute(?string $userId, Item $item, RuleContext $context): bool
    {
        /** @var object|null $entity */
        $entity = $context->getParameterValue('entity');
        return $entity !== null
            && $entity instanceof CreatedByUserProviderInterface
            && $entity->getCreatedByUser()->getId() == $userId;
    }
}
