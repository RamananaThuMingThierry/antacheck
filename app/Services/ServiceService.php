<?php

namespace App\Services;

use App\Contracts\ServiceInterface;
use App\Models\Service;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class ServiceService
{
    public function __construct(private readonly ServiceInterface $services) {}

    /** @return Collection<int, Service> */
    public function getAll(): Collection
    {
        return $this->services->getAll();
    }

    public function create(array $data): Service
    {
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        return $this->services->create($data);
    }

    public function update(int $id, array $data): Service
    {
        $data['updated_by'] = Auth::id();

        return $this->services->update($this->services->getById($id), $data);
    }

    public function delete(int $id): void
    {
        $this->services->delete($this->services->getById($id));
    }
}
