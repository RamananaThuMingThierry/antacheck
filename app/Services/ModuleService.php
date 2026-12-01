<?php

namespace App\Services;

use App\Contracts\ModuleInterface;
use App\Models\Module;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class ModuleService
{
    public function __construct(private readonly ModuleInterface $modules) {}

    /** @return Collection<int, Module> */
    public function getAll(): Collection
    {
        return $this->modules->getAll();
    }

    public function create(array $data): Module
    {
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        return $this->modules->create($data);
    }

    public function update(int $id, array $data): Module
    {
        $data['updated_by'] = Auth::id();

        return $this->modules->update($this->modules->getById($id), $data);
    }

    public function delete(int $id): void
    {
        $this->modules->delete($this->modules->getById($id));
    }
}
