<?php

namespace App\Repositories;

use App\Models\Organization;
use App\Contracts\OrganizationInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrganizationRepository extends BaseRepository implements OrganizationInterface
{
    public function getAll(string|array|null $keys = null, mixed $values = null, array $fields = ['*'], array $relations = [], ?int $paginate = null, array $orderBy = ['name' => 'asc']): Collection|LengthAwarePaginator
    {
        $fields = $this->withRequiredColumns($fields);

        $q = Organization::query();
        $q = $this->applyRelation($q, $relations);
        $q = $this->applyFilter($q, $keys, $values);
        $q = $this->applyOrderBy($q, $orderBy);

        return $paginate ? $q->paginate($paginate, $fields) : $q->get($fields);
    }

    public function getById(int|string|null $id, array $fields = ['*'], array $relations = []): ?Organization
    {
        $fields = $this->withRequiredColumns($fields);

        $q = Organization::query();
        $q = $this->applyRelation($q, $relations);

        return $q->findOrFail($id, $fields);
    }

    public function create(array $data): Organization
    {
        return Organization::create($data);
    }

    public function update(Organization $organization, array $data): Organization
    {
        $organization->update($data);

        return $organization;
    }

    public function delete(Organization $organization): void
    {
        $organization->delete();
    }
}
