<?php

declare(strict_types=1);

use Doctrine\ORM\EntityManagerInterface;
use Klsoft\Yii3CmsEntities\Data\Entities\EntityLog;
use Klsoft\Yii3CmsEntities\Data\Entities\User;
use Klsoft\Yii3CmsEntities\Data\Event\EntityChanged;
use Psr\Log\LoggerInterface;

return [
    EntityChanged::class => [
        static function (
            EntityChanged          $event,
            EntityManagerInterface $entityManager,
            LoggerInterface $logger,
        ) {
            $user = $entityManager->find(User::class, $event->userId);
            if ($user !== null) {
                try {
                    $log = new EntityLog();
                    $log->setEventType($event->entityEventType);
                    $log->setDateTime(new DateTimeImmutable());
                    $log->setEntityClass($event->entity::class);
                    $log->setEntityId($event->entity->getIdAsString());
                    $log->setUser($user);
                    $entityManager->persist($log);
                    $entityManager->flush();
                } catch (Exception $e) {
                    $logger->error($e->getMessage());
                }
            }
        },
    ],
];
