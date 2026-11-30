<?php

namespace App\Contracts;

use App\Models\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface AuditLogInterface
{
    public function getAll(string|array|null $keys = null, mixed $values = null, array $fields = ['*'], array $relations = [], ?int $paginate = null, array $orderBy = ['id' => 'desc']): Collection|LengthAwarePaginator;

    /** A null organization list grants global read scope; an empty list grants no access. */
    public function paginateVisible(?array $organizationIds, array $filters, int $perPage): LengthAwarePaginator;

    /** A null organization list grants global read scope; an empty list grants no access. */
    public function findVisible(int|string $id, ?array $organizationIds): ?AuditLog;

    public function getById(int|string|null $id, array $fields = ['*'], array $relations = []): ?AuditLog;

    public function getByKeys(string|array|null $keys, mixed $values = null, array $fields = ['*'], array $relations = []): ?AuditLog;

    public function create(array $data): AuditLog;

    public function delete(AuditLog $log): void;
}
