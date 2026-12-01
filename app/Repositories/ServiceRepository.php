<?php

namespace App\Repositories;

use App\Contracts\ServiceInterface;
use App\Models\Service;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ServiceRepository implements ServiceInterface
{
    public function getAll(): Collection
    {
        return Service::query()->with('module')->orderBy('module_id')->orderBy('sort_order')->orderBy('name')->get();
    }

    public function getById(int $id): Service
    {
        return Service::query()->with('module')->findOrFail($id);
    }

    public function create(array $data): Service
    {
        return DB::transaction(fn (): Service => Service::query()->create($data)->load('module'));
    }

    public function update(Service $service, array $data): Service
    {
        return DB::transaction(function () use ($service, $data): Service {
            $service->update($data);

            return $service->refresh()->load('module');
        });
    }

    public function delete(Service $service): void
    {
        DB::transaction(fn () => $service->delete());
    }
}
