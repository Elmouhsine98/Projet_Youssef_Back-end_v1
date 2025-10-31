<?php

namespace App\EventListener\Log;

use App\Entity\ActionLog;
use App\Entity\ActionLogDetail;
use App\Entity\OfflineOrder;
use App\Entity\OfflineOrderItem;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\ProductTranslate;
use App\Entity\User;
use App\Enum\ActionType;
use App\Enum\RoleEnum;
use App\Services\EntityChangeTracker;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Event\PreRemoveEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\SecurityBundle\Security;

// #[AsDoctrineListener(event: Events::postPersist)]
// #[AsDoctrineListener(event: Events::postUpdate)]
// #[AsDoctrineListener(event: Events::preRemove)]
// #[AsDoctrineListener(event: Events::preUpdate)]
class LogListener
{
    public function __construct(
        private readonly Security $security,
        private readonly EntityManagerInterface $entityManager,
        private readonly EntityChangeTracker $tracker
    ) {}

    private array $excludedEntities = [
        ActionLog::class,
        ActionLogDetail::class,
        OfflineOrder::class,
        OfflineOrderItem::class,
        OrderItem::class,
    ];

    private array $excludedFields = [
        'global' => ['updatedAt'],
    ];

    public function postPersist(PostPersistEventArgs $args): void
    {
        $entity = $args->getObject();
        if ($this->shouldSkip($entity) || !$this->shouldSaveLog()) return;

        $description = sprintf(
            "%s created a new record in table '%s'",
            $this->getUserFullName(),
            $this->getEntityName($entity)
        );

        $actionLog = $this->createActionLog(ActionType::CREATE, $entity, $description);
        $this->persistLog($actionLog, $args);
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        if ($this->shouldSkip($entity) || !$this->shouldSaveLog()) return;

        $className = ClassUtils::getClass($entity);
        $entityId = $entity->getId();
        $changeSet = $this->tracker->getChangeSet($className, $entityId);

        if (!$changeSet) return;

        $excluded = $this->getExcludedFields($className);
        $modifiedFields = [];

        $actionLog = $this->createActionLog(ActionType::UPDATE, $entity, '');

        foreach ($changeSet as $field => [$old, $new]) {
            if (!in_array($field, $excluded, true)) {
                $actionLog->addActionLogDetail(
                    (new ActionLogDetail())
                        ->setColumnName($field)
                        ->setOldValue($old)
                        ->setNewValue($new)
                );
                $modifiedFields[] = $field;
            }
        }

        $description = empty($modifiedFields)
            ? sprintf("%s performed an update on table '%s' without modifying tracked fields", $this->getUserFullName(), $this->getEntityName($entity))
            : sprintf("%s updated the field(s) %s in table '%s'", $this->getUserFullName(), $this->formatFieldList($modifiedFields), $this->getEntityName($entity));

        $actionLog->setDescription($description);
        $this->persistLog($actionLog, $args);
        $this->tracker->clear($className, $entityId);
    }


    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity->getId()) return;

        $changeSet = $args->getEntityChangeSet();
        if (!empty($changeSet)) {
            $this->tracker->track(
                ClassUtils::getClass($entity),
                $entity->getId(),
                $changeSet
            );
        }
    }

    // ===== Helpers =====

    private function shouldSkip(object $entity): bool
    {
        return in_array(ClassUtils::getClass($entity), $this->excludedEntities, true);
    }

    private function shouldSaveLog(): bool
    {
        $user = $this->security->getUser();

        if (!$user instanceof User) {
            return false;
        }

        $role = $user->getRole();
        $this->entityManager->initializeObject($role);

        return $role->getName() === RoleEnum::ROLE_ADMIN->value;
    }

    private function getUserFullName(): string
    {
        $user = $this->security->getUser();
        return $user instanceof User ? $user->getFullName() : 'An anonymous user';
    }

    private function getEntityName(object $entity): string
    {
        return (new \ReflectionClass($entity))->getShortName();
    }

    private function getEntityIdentifier(object $entity): string
    {
        return sprintf('%s:%d', ClassUtils::getClass($entity), $entity->getId());
    }

    private function createActionLog(ActionType $action, object $entity, string $description): ActionLog
    {
        return (new ActionLog())
            ->setAction($action)
            ->setTarget($this->getEntityIdentifier($entity))
            ->setDescription($description)
            ->setUser($this->security->getUser());
    }

    private function persistLog(ActionLog $actionLog, PostPersistEventArgs|PostUpdateEventArgs|PreRemoveEventArgs $args): void
    {
        $om = $args->getObjectManager();
        $om->persist($actionLog);
        $om->flush();
    }

    private function getExcludedFields(string $className): array
    {
        return array_merge(
            $this->excludedFields['global'] ?? [],
            $this->excludedFields[$className] ?? []
        );
    }

    private function formatFieldList(array $fields): string
    {
        return '[' . implode(', ', $fields) . ']';
    }
}
