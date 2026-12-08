<?php

namespace App\Services;

use App\Contracts\AdelyaRepositoryInterface;

class AdelyaService
{
    public function __construct(private readonly AdelyaRepositoryInterface $adelya) {}

    /** @return array{cardNumber: string, name: string, firstname: string, email: string, mobile: string, gender: string|null, birth_date: string|null, address: string, cin: string, photo: string|null}|null */
    public function findCustomerByCardNumber(string $cardNumber): ?array
    {
        $member = $this->adelya->findFidelityMemberByCardNumber($cardNumber);

        if ($member === null) {
            return null;
        }

        return [
            'cardNumber' => $cardNumber,
            'name' => $this->stringValue($member['name'] ?? null),
            'firstname' => $this->stringValue($member['firstname'] ?? null),
            'email' => $this->stringValue($member['email'] ?? null),
            'mobile' => $this->stringValue($member['mobile'] ?? null),
            'gender' => match (strtoupper((string) ($member['gender'] ?? ''))) {
                'M' => 'Masculin',
                'F' => 'Féminin',
                default => null,
            },
            'birth_date' => $this->formatBirthday($member['birthday'] ?? null),
            'address' => trim(implode(' ', array_filter([
                $this->stringValue($member['address']['line1'] ?? null),
                $this->stringValue($member['address']['line2'] ?? null),
            ]))),
            'cin' => $this->stringValue($member['criteria']['cc1'] ?? null),
            'photo' => $this->imageUrl($member['image'] ?? null),
        ];
    }

    private function formatBirthday(mixed $birthday): ?string
    {
        if (! is_string($birthday) || trim($birthday) === '') {
            return null;
        }

        try {
            return (new \DateTimeImmutable($birthday))->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function stringValue(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private function imageUrl(mixed $image): ?string
    {
        if (! is_string($image) || trim($image) === '') {
            return null;
        }

        $image = trim($image);
        $imageBaseUrl = config('services.adelya.image_url');
        $allowedHost = config('services.adelya.image_host');
        $baseParts = is_string($imageBaseUrl) ? parse_url($imageBaseUrl) : false;

        if (! is_array($baseParts) || ($baseParts['scheme'] ?? null) !== 'https' || ! is_string($allowedHost) || $allowedHost === '') {
            return null;
        }

        $imageParts = parse_url($image);

        if (is_array($imageParts) && isset($imageParts['host'])) {
            parse_str((string) ($imageParts['query'] ?? ''), $query);

            if (($imageParts['scheme'] ?? null) !== 'https'
                || strtolower($imageParts['host']) !== strtolower($allowedHost)
                || ($imageParts['path'] ?? null) !== ($baseParts['path'] ?? null)
                || isset($imageParts['user'])
                || isset($imageParts['pass'])
                || isset($imageParts['fragment'])
                || array_keys($query) !== ['filename']
                || ! is_string($query['filename'])
                || $query['filename'] === '') {
                return null;
            }

            return $image;
        }

        return $imageBaseUrl.rawurlencode($image);
    }
}
