<?php

namespace App\Repositories;

use App\Contracts\AuditLogInterface;
use App\Models\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Builder;

class AuditLogRepository extends BaseRepository implements AuditLogInterface
{
    public function paginateVisible(?array $organizationIds, array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->visibleQuery($organizationIds, $filters)
            ->with(['actor:id,pseudo,email', 'organization:id,code,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function findVisible(int|string $id, ?array $organizationIds): ?AuditLog
    {
        return $this->visibleQuery($organizationIds, [])
            ->with(['actor:id,pseudo,email', 'organization:id,code,name'])
            ->find($id);
    }

    public function getAll(
        string|array|null $keys = null,
        mixed $values = null,
        array $fields = ['*'],
        array $relations = [],
        ?int $paginate = null,
        array $orderBy = ['id' => 'desc'],
    ): Collection|LengthAwarePaginator {
        $fields = $this->withRequiredColumns($fields);

        $query = AuditLog::query();
        $query = $this->applyRelation($query, $relations);
        $query = $this->applyFilter($query, $keys, $values);
        $query = $this->applyOrderBy($query, $orderBy);

        return $paginate !== null
            ? $query->paginate($paginate, $fields)
            : $query->get($fields);
    }

    public function getById(int|string|null $id, array $fields = ['*'], array $relations = []): ?AuditLog
    {
        if ($id === null) {
            return null;
        }

        $fields = $this->withRequiredColumns($fields);

        return $this->applyRelation(AuditLog::query(), $relations)
            ->find($id, $fields);
    }

    public function getByKeys(
        string|array|null $keys,
        mixed $values = null,
        array $fields = ['*'],
        array $relations = [],
    ): ?AuditLog {
        $fields = $this->withRequiredColumns($fields);

        $query = AuditLog::query();
        $query = $this->applyRelation($query, $relations);
        $query = $this->applyFilter($query, $keys, $values);

        return $query->first($fields);
    }

    public function create(array $data): AuditLog
    {
        return AuditLog::query()->create($data);
    }

    public function delete(AuditLog $log): void
    {
        $log->delete();
    }

    private function visibleQuery(?array $organizationIds, array $filters): Builder
    {
        $query = AuditLog::query();

        if ($organizationIds !== null) {
            $query->whereIn('organization_id', $organizationIds);
        }

        foreach (['event', 'user_id', 'organization_id', 'subject_type'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (isset($filters['from'])) {
            $query->where('created_at', '>=', $filters['from'].' 00:00:00');
        }

        if (isset($filters['to'])) {
            $query->where('created_at', '<=', $filters['to'].' 23:59:59.999999');
        }

        return $query;
    }
}
