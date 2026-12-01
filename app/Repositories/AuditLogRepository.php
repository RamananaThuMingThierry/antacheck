<?php

namespace App\Repositories;

use App\Contracts\AuditLogInterface;
use App\Models\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class AuditLogRepository extends BaseRepository implements AuditLogInterface
{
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
}
