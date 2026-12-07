<?php

namespace App\Services;

use App\Contracts\SubscriptionInterface;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class SubscriptionService
{
    public function __construct(private readonly SubscriptionInterface $subscriptions) {}

    /** @return Collection<int, Subscription> */
    public function getAll(): Collection { return $this->subscriptions->getAll(); }

    public function create(array $data): Subscription
    {
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        return $this->subscriptions->create($data);
    }

    public function update(int $id, array $data): Subscription
    {
        $data['updated_by'] = Auth::id();

        return $this->subscriptions->update(Subscription::query()->findOrFail($id), $data);
    }

    public function delete(int $id): void { $this->subscriptions->delete(Subscription::query()->findOrFail($id)); }

    public function activateAfterPayment(int $id, \DateTimeInterface $paidAt, \DateTimeInterface $periodEnd): Subscription
    {
        return $this->subscriptions->activateAfterPayment(Subscription::query()->findOrFail($id), $paidAt, $periodEnd);
    }
}
