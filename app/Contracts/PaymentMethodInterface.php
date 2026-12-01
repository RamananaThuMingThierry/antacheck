<?php

namespace App\Contracts;

use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Collection;

interface PaymentMethodInterface
{
    /** @return Collection<int, PaymentMethod> */
    public function getAll(): Collection;

    public function getById(int $id): PaymentMethod;

    public function create(array $data): PaymentMethod;

    public function update(PaymentMethod $paymentMethod, array $data): PaymentMethod;

    public function delete(PaymentMethod $paymentMethod): void;
}
