<?php

namespace App\Contracts;

use App\Models\Subscription;
use Illuminate\Database\Eloquent\Collection;

interface SubscriptionInterface
{
    /** @return Collection<int, Subscription> */
    public function getAll(): Collection;

    public function create(array $data): Subscription;

    public function update(Subscription $subscription, array $data): Subscription;

    public function delete(Subscription $subscription): void;

    public function activateAfterPayment(Subscription $subscription, \DateTimeInterface $paidAt, \DateTimeInterface $periodEnd): Subscription;
}
