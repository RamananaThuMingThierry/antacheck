<?php

namespace App\Services;

use App\Contracts\PaymentMethodInterface;
use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class PaymentMethodService
{
    public function __construct(private readonly PaymentMethodInterface $paymentMethods) {}

    /** @return Collection<int, PaymentMethod> */
    public function getAll(): Collection
    {
        return $this->paymentMethods->getAll();
    }

    public function create(array $data): PaymentMethod
    {
        $logo = $data['logo'] ?? null;
        unset($data['logo']);

        if ($logo instanceof UploadedFile) {
            $data['logo'] = $this->storeLogo($logo);
        }

        try {
            return $this->paymentMethods->create($data);
        } catch (Throwable $exception) {
            if (! empty($data['logo'])) {
                Storage::disk('public')->delete($data['logo']);
            }

            throw $exception;
        }
    }

    public function update(int $id, array $data): PaymentMethod
    {
        $paymentMethod = $this->paymentMethods->getById($id);
        $oldLogo = $paymentMethod->logo;
        $logo = $data['logo'] ?? null;
        unset($data['logo']);

        $newLogo = $logo instanceof UploadedFile ? $this->storeLogo($logo) : null;

        if ($newLogo !== null) {
            $data['logo'] = $newLogo;
        }

        try {
            $paymentMethod = $this->paymentMethods->update($paymentMethod, $data);
        } catch (Throwable $exception) {
            if ($newLogo !== null) {
                Storage::disk('public')->delete($newLogo);
            }

            throw $exception;
        }

        if ($newLogo !== null && $oldLogo) {
            Storage::disk('public')->delete($oldLogo);
        }

        return $paymentMethod;
    }

    public function delete(int $id): void
    {
        $paymentMethod = $this->paymentMethods->getById($id);
        $logo = $paymentMethod->logo;

        $this->paymentMethods->delete($paymentMethod);

        if ($logo) {
            Storage::disk('public')->delete($logo);
        }
    }

    private function storeLogo(UploadedFile $logo): string
    {
        $path = $logo->storePublicly('payment-methods', 'public');

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Unable to store the payment method logo.');
        }

        return $path;
    }
}
