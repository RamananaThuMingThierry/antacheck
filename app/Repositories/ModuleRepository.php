<?php

namespace App\Repositories;

use App\Contracts\ModuleInterface;
use App\Models\Module;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ModuleRepository implements ModuleInterface
{
    public function getAll(): Collection
    {
        return Module::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function getById(int $id): Module
    {
        return Module::query()->findOrFail($id);
    }

    public function create(array $data): Module
    {
        return DB::transaction(fn (): Module => Module::query()->create($data));
    }

    public function update(Module $module, array $data): Module
    {
        return DB::transaction(function () use ($module, $data): Module {
            $module->update($data);

            return $module->refresh();
        });
    }

    public function delete(Module $module): void
    {
        DB::transaction(fn () => $module->delete());
    }
}
