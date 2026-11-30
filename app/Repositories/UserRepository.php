<?php

namespace App\Repositories;

use App\Contracts\UserInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class UserRepository extends BaseRepository implements UserInterface
{
    public function getAll(string|array|null $keys = null, mixed $values = null, array $fields = ['*'], array $relations = [], bool $withTrashed = false, bool $onlyTrashed = false, ?int $paginate = null, array $orderBy = ['id' => 'desc']): Collection|LengthAwarePaginator
    {
        $fields = $this->withRequiredColumns($fields);

        $q = User::query();
        $q = $this->applyRelation($q, $relations);
        $q = $this->applyFilter($q, $keys, $values);
        $q = $this->applyOrderBy($q, $orderBy);
        $q = $this->applyTrashed($q, $withTrashed, $onlyTrashed);

        return $paginate ? $q->paginate($paginate, $fields) : $q->get($fields);
    }

    public function getById(int|string|null $id, array $fields = ['*'], array $relations = [], bool $withTrashed = false, bool $onlyTrashed = false): ?User
    {
        $fields = $this->withRequiredColumns($fields);

        $q = User::query();
        $q = $this->applyRelation($q, $relations);
        $q = $this->applyTrashed($q, $withTrashed, $onlyTrashed);

        return $q->findOrFail($id, $fields);
    }

    public function getByKeys(string|array|null $keys, mixed $values = null, array $fields = ['*'], array $relations = [], bool $withTrashed = false, bool $onlyTrashed = false): ?User
    {
        $fields = $this->withRequiredColumns($fields);

        $q = User::query();
        $q = $this->applyRelation($q, $relations);
        $q = $this->applyFilter($q, $keys, $values);
        $q = $this->applyTrashed($q, $withTrashed, $onlyTrashed);

        return $q->first($fields);
    }

    public function create(array $data): User
    {
        return User::create($data);
    }

    public function update(User $user, array $data): User
    {
        $user->update($data);

        return $user;
    }

    public function delete(User $user): void
    {
        $user->delete();
    }

    public function restore(int|string $id): User
    {
        $user = User::withTrashed()->findOrFail($id);

        if ($user->trashed()) {
            $user->restore();
        }

        return $user->refresh();
    }

    public function forceDelete(int|string $id): void
    {
        User::withTrashed()->findOrFail($id)->forceDelete();
    }
}
