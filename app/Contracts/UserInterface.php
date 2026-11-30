<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface UserInterface
{
    public function getAll(string|array|null $keys = null, mixed $values = null, array $fields = ['*'], array $relations = [], bool $withTrashed = false, bool $onlyTrashed = false, ?int $paginate = null, array $orderBy = ['id' => 'desc']): Collection|LengthAwarePaginator;

    public function getById(int|string|null $id, array $fields = ['*'], array $relations = [], bool $withTrashed = false, bool $onlyTrashed = false): ?User;

    public function getByKeys(string|array|null $keys, mixed $values = null, array $fields = ['*'], array $relations = [], bool $withTrashed = false, bool $onlyTrashed = false): ?User;

    public function create(array $data): User;

    public function update(User $user, array $data): User;

    public function delete(User $user): void;

    public function restore(int|string $id): User;

    public function forceDelete(int|string $id): void;
}
