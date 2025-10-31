<?php

namespace App\Services;

class EntityChangeTracker
{
    private array $trackedChanges = [];

    public function track(string $className, int $id, array $changeSet): void
    {
        $this->trackedChanges[$className][$id] = $changeSet;
    }

    public function getChangeSet(string $className, int $id): ?array
    {
        return $this->trackedChanges[$className][$id] ?? null;
    }

    public function clear(string $className, int $id): void
    {
        unset($this->trackedChanges[$className][$id]);
    }

    public function getTrackedChangesByClass(string $className): array
    {
        return $this->trackedChanges[$className] ?? [];
    }
}