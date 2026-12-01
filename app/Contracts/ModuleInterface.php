<?php

namespace App\Contracts;

use App\Models\Module;
use Illuminate\Database\Eloquent\Collection;

interface ModuleInterface
{
    /** @return Collection<int, Module> */
    public function getAll(): Collection;

    public function getById(int $id): Module;

    public function create(array $data): Module;

    public function update(Module $module, array $data): Module;

    public function delete(Module $module): void;
}
