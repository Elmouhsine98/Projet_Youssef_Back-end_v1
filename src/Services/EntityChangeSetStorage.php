<?php

namespace App\Services;

class EntityChangeSetStorage
{
    private array $changeSets = [];

    public function setChangeSet(string $entityClass, int $entityId, array $changeSet): void
    {
        $this->changeSets[$entityClass][$entityId] = $changeSet;
    }

    public function getChangeSet(string $entityClass, int $entityId): ?array
    {
        return $this->changeSets[$entityClass][$entityId] ?? null;
    }

    public function clearChangeSet(string $entityClass, int $entityId): void
    {
        unset($this->changeSets[$entityClass][$entityId]);
    }
}
