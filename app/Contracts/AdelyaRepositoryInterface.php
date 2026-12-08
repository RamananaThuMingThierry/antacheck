<?php

namespace App\Contracts;

interface AdelyaRepositoryInterface
{
    /** @return array<string, mixed>|null */
    public function findFidelityMemberByCardNumber(string $cardNumber): ?array;
}
