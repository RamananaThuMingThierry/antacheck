<?php

namespace App\Repositories;

use App\Contracts\AdelyaRepositoryInterface;
use App\Exceptions\AdelyaApiException;
use App\Exceptions\AdelyaInvalidResponseException;
use App\Exceptions\AdelyaUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AdelyaRepository implements AdelyaRepositoryInterface
{
    public function findFidelityMemberByCardNumber(string $cardNumber): ?array
    {
        $cardNumber = trim($cardNumber);

        if ($cardNumber === '') {
            return null;
        }

        $response = $this->doAdelyaRequest('show', [
            'FidelityMember' => [
                'cardnumber' => $cardNumber,
            ],
        ]);

        return $this->extractFidelityMember(
            $response,
            $cardNumber
        );
    }

    /**
     * Exécuter une requête vers l'API Adelya.
     */
    private function doAdelyaRequest(
        string $action,
        array $data
    ): array {
        $apiUrl = config('services.adelya.api_url');
        $apiKey = config('services.adelya.api_key');
        $username = config('services.adelya.username');
        $password = config('services.adelya.password');

        if (
            ! is_string($apiUrl) || $apiUrl === ''
            || ! is_string($apiKey) || $apiKey === ''
            || ! is_string($username) || $username === ''
            || ! is_string($password) || $password === ''
        ) {
            throw new AdelyaUnavailableException(
                'Adelya is not configured.'
            );
        }

        $urlParts = parse_url($apiUrl);

        if (
            ! is_array($urlParts)
            || ($urlParts['scheme'] ?? null) !== 'https'
            || empty($urlParts['host'])
        ) {
            throw new AdelyaUnavailableException(
                'Adelya endpoint configuration is invalid.'
            );
        }

        $options = [
            'verify' => config('services.adelya.ca_bundle') ?: true,
        ];

        $proxy = config('services.adelya.http_proxy');

        if (is_string($proxy) && $proxy !== '') {
            $options['proxy'] = $proxy;
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->withBasicAuth(
                    $apiKey.';'.$username,
                    $password
                )
                ->withOptions($options)
                ->connectTimeout(
                    (int) config(
                        'services.adelya.connect_timeout',
                        5
                    )
                )
                ->timeout(
                    (int) config(
                        'services.adelya.timeout',
                        15
                    )
                )
                ->withoutRedirecting()
                ->post($apiUrl, [
                    'json_header' => '{action:"'.$action.'"}',
                    'json_data' => json_encode(
                        $data,
                        JSON_THROW_ON_ERROR
                        | JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                    ),
                ]);

        } catch (ConnectionException $exception) {
            Log::warning('Adelya API connection failed.', [
                'action' => $action,
                'host' => $urlParts['host'],
            ]);

            throw new AdelyaUnavailableException(
                'Adelya could not be reached.',
                previous: $exception
            );
        }

        if ($response->redirect()) {
            throw new AdelyaUnavailableException(
                'Adelya endpoint returned a redirect. '
                .'Check the configured API URL.'
            );
        }

        if (
            $response->status() === 429
            || $response->serverError()
        ) {
            Log::warning('Adelya API unavailable.', [
                'action' => $action,
                'status' => $response->status(),
            ]);

            throw new AdelyaUnavailableException(
                'Adelya is temporarily unavailable.'
            );
        }

        if (! $response->successful()) {
            Log::warning('Adelya API rejected request.', [
                'action' => $action,
                'status' => $response->status(),
            ]);

            throw new AdelyaApiException(
                'Adelya rejected the request. HTTP '
                .$response->status()
            );
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            Log::warning('Invalid Adelya response.', [
                'action' => $action,
                'status' => $response->status(),
                'content_type' => $response->header('Content-Type'),
            ]);

            throw new AdelyaInvalidResponseException(
                'Adelya returned an invalid JSON response.'
            );
        }

        $apiReturn = $payload['ApiReturn'] ?? null;

        if (is_array($apiReturn)) {
            $code = (string) ($apiReturn['code'] ?? '');

            if (in_array($code, ['ERROR', '3001', '3007', '3015'], true)) {
                Log::warning('Adelya application error.', [
                    'action' => $action,
                    'code' => $code,
                ]);

                throw new AdelyaApiException(
                    'Adelya returned an error. Code: '.$code
                );
            }
        }

        return $payload;
    }

    /**
     * Extraire le client correspondant exactement
     * au numéro de carte recherché.
     */
    private function extractFidelityMember(
        array $payload,
        string $cardNumber
    ): ?array {
        $members = array_key_exists('list', $payload)
            ? $payload['list']
            : (array_key_exists('FidelityMember', $payload)
                ? $payload['FidelityMember']
                : $payload);

        if (empty($members)) {
            return null;
        }

        if (! is_array($members)) {
            throw new AdelyaInvalidResponseException(
                'Invalid FidelityMember structure.'
            );
        }

        // Transformer un objet unique en liste.
        if (isset($members['cardnumber'])) {
            $members = [$members];
        } elseif (! array_is_list($members)) {
            throw new AdelyaInvalidResponseException(
                'Invalid FidelityMember record.'
            );
        }

        // Retenir uniquement les correspondances exactes et actives.
        $members = array_values(array_filter(
            $members,
            static fn (mixed $member): bool => is_array($member)
                && (string) ($member['cardnumber'] ?? '') === $cardNumber
                && (! array_key_exists('actif', $member)
                    || (string) $member['actif'] === '1'),
        ));

        if ($members === []) {
            return null;
        }

        // Adelya peut renvoyer plusieurs membres pour une carte partagée.
        // Retourner uniquement l'enregistrement actif le plus récemment mis à jour.
        usort($members, static function (array $left, array $right): int {
            $leftUpdatedAt = strtotime((string) ($left['dateUpdate'] ?? '')) ?: 0;
            $rightUpdatedAt = strtotime((string) ($right['dateUpdate'] ?? '')) ?: 0;
            $updatedAtComparison = $rightUpdatedAt <=> $leftUpdatedAt;

            if ($updatedAtComparison !== 0) {
                return $updatedAtComparison;
            }

            $leftCreatedAt = strtotime((string) ($left['dateCreate'] ?? '')) ?: 0;
            $rightCreatedAt = strtotime((string) ($right['dateCreate'] ?? '')) ?: 0;

            return $rightCreatedAt <=> $leftCreatedAt;
        });

        return $members[0];
    }
}
