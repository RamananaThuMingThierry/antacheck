<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Model;
use WeakMap;

class AuditLogObserver
{
    /** @var WeakMap<Model, array<string, mixed>>|null */
    private static ?WeakMap $snapshots = null;

    public function __construct(private readonly AuditLogService $auditLogs) {}

    public function created(Model $model): void
    {
        if ($model instanceof AuditLog) {
            return;
        }

        $this->auditLogs->recordEvent('CREATE', $model, newValues: $model->getAttributes());
    }

    public function updated(Model $model): void
    {
        $changes = $model->getChanges();
        $deletedAt = method_exists($model, 'getDeletedAtColumn') ? $model->getDeletedAtColumn() : null;

        if ($deletedAt !== null && method_exists($model, 'trashed') && array_key_exists($deletedAt, $changes) && ! $model->trashed()) {
            // A soft-delete restore also fires "updated". The dedicated restored event below records it once.
            return;
        }

        unset($changes['updated_at'], $changes['created_at']);

        if ($changes === []) {
            return;
        }

        $oldValues = [];

        foreach (array_keys($changes) as $attribute) {
            $oldValues[$attribute] = $model->getOriginal($attribute);
        }

        $this->auditLogs->recordEvent('UPDATE', $model, $oldValues, $changes);
    }

    public function deleting(Model $model): void
    {
        self::$snapshots ??= new WeakMap;
        self::$snapshots[$model] = $model->getAttributes();
    }

    public function deleted(Model $model): void
    {
        $oldValues = $this->takeSnapshot($model);
        unset($oldValues['deleted_at'], $oldValues['updated_at']);
        $this->auditLogs->recordEvent('DELETE', $model, oldValues: $oldValues);
    }

    public function restoring(Model $model): void
    {
        self::$snapshots ??= new WeakMap;
        self::$snapshots[$model] = $model->getAttributes();
    }

    public function restored(Model $model): void
    {
        $oldValues = $this->takeSnapshot($model);
        $newValues = $model->getAttributes();
        unset($oldValues['updated_at'], $newValues['updated_at']);
        $this->auditLogs->recordEvent('RESTORE', $model, $oldValues, $newValues);
    }

    /** @return array<string, mixed> */
    private function takeSnapshot(Model $model): array
    {
        $snapshot = self::$snapshots[$model] ?? $model->getAttributes();
        unset(self::$snapshots[$model]);

        return $snapshot;
    }
}
