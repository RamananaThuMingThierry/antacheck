<?php

namespace App\Contracts;

use App\Models\Organization;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface OrganizationInterface
{
    public function getAll(string|array|null $keys = null, mixed $values = null, array $fields = ['*'], array $relations = [], ?int $paginate = null, array $orderBy = ['name' => 'asc'], bool $withTrashed = false): Collection|LengthAwarePaginator;

    public function getById(int|string|null $id, array $fields = ['*'], array $relations = []): ?Organization;

    public function create(array $data): Organization;

    public function update(Organization $organization, array $data): Organization;

    public function delete(Organization $organization): void;
}
