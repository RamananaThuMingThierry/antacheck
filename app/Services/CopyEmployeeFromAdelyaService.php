<?php

namespace App\Services;

use App\Exceptions\EmployeeCardAlreadyExistsException;
use App\Models\Organization;

class CopyEmployeeFromAdelyaService
{
    public function __construct(private readonly AdelyaService $adelya) {}

    /** @return array{cardNumber: string, name: string, firstname: string, email: string, tel2: string, image: string|null}|null */
    public function findEmployeeCandidate(Organization $organization, string $cardNumber): ?array
    {
        if ($organization->employees()->withTrashed()->where('cardnumber', $cardNumber)->exists()) {
            throw new EmployeeCardAlreadyExistsException('An employee with this card number already exists.');
        }

        return $this->adelya->findCustomerByCardNumber($cardNumber);
    }
}
