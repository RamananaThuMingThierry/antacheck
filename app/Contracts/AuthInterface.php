<?php

namespace App\Contracts;

use App\Models\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface AuditLogInterface
{
    public function getAll(string|array|null $keys = null, mixed $values = null, array $fields = ['*'], array $relations = [], ?int $paginate = null, array $orderBy = ['id' => 'desc']): Collection|LengthAwarePaginator;

    public function getById(int|string|null $id, array $fields = ['*'], array $relations = []): ?AuditLog;

    public function getByKeys(string|array|null $keys, mixed $values = null, array $fields = ['*'], array $relations = []): ?AuditLog;

    public function create(array $data): AuditLog;

    public function delete(AuditLog $log): void;
}
