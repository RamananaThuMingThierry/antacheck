<?php

namespace App\Contracts;

use App\Models\Role;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface RoleInterface
{
    public function getAll(string|array|null $keys = null, mixed $values = null, array $fields = ['*'], array $relations = [], ?int $paginate = null, array $orderBy = ['name' => 'asc'], bool $withTrashed = false, bool $onlyTrashed = false): Collection|LengthAwarePaginator;

    public function getById(int|string|null $id, array $fields = ['*'], array $relations = [], bool $withTrashed = false, bool $onlyTrashed = false): ?Role;

    public function getByKeys(string|array|null $keys, mixed $values = null, array $fields = ['*'], array $relations = [], bool $withTrashed = false, bool $onlyTrashed = false): ?Role;

    public function create(array $data): Role;

    public function update(Role $role, array $data): Role;

    public function delete(Role $role): void;
}
