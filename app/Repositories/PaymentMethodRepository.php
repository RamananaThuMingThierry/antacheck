<?php

namespace App\Repositories;

use App\Contracts\PaymentMethodInterface;
use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PaymentMethodRepository implements PaymentMethodInterface
{
    public function getAll(): Collection
    {
        return PaymentMethod::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function getById(int $id): PaymentMethod
    {
        return PaymentMethod::query()->findOrFail($id);
    }

    public function create(array $data): PaymentMethod
    {
        return DB::transaction(fn (): PaymentMethod => PaymentMethod::query()->create($data));
    }

    public function update(PaymentMethod $paymentMethod, array $data): PaymentMethod
    {
        return DB::transaction(function () use ($paymentMethod, $data): PaymentMethod {
            $paymentMethod->update($data);

            return $paymentMethod->refresh();
        });
    }

    public function delete(PaymentMethod $paymentMethod): void
    {
        DB::transaction(fn () => $paymentMethod->delete());
    }
}
