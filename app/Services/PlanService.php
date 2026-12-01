<?php

namespace App\Services;

use App\Contracts\PlanInterface;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class PlanService
{
    public function __construct(private readonly PlanInterface $plans) {}

    /** @return Collection<int, Plan> */
    public function getAll(): Collection
    {
        return $this->plans->getAll();
    }

    public function create(array $data): Plan
    {
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();
        $data['prices'] = array_map(fn (array $price): array => [...$price, 'created_by' => Auth::id(), 'updated_by' => Auth::id()], $data['prices'] ?? []);

        return $this->plans->create($data);
    }

    public function update(int $id, array $data): Plan
    {
        $data['updated_by'] = Auth::id();
        $data['prices'] = array_map(fn (array $price): array => [...$price, 'created_by' => Auth::id(), 'updated_by' => Auth::id()], $data['prices'] ?? []);

        return $this->plans->update($this->plans->getById($id), $data);
    }

    public function delete(int $id): void
    {
        $this->plans->delete($this->plans->getById($id));
    }
}
