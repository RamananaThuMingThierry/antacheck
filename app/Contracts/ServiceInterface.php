<?php

namespace App\Contracts;

use App\Models\Service;
use Illuminate\Database\Eloquent\Collection;

interface ServiceInterface
{
    /** @return Collection<int, Service> */
    public function getAll(): Collection;

    public function getById(int $id): Service;

    public function create(array $data): Service;

    public function update(Service $service, array $data): Service;

    public function delete(Service $service): void;
}
