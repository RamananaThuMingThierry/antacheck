<?php

namespace App\Contracts;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Collection;

interface PlanInterface
{
    /** @return Collection<int, Plan> */
    public function getAll(): Collection;

    public function getById(int $id): Plan;

    public function create(array $data): Plan;

    public function update(Plan $plan, array $data): Plan;

    public function delete(Plan $plan): void;
}
