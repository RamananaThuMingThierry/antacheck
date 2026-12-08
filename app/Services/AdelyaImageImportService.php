<?php

namespace App\Services;

use App\Exceptions\AdelyaImageImportException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Psr\Http\Message\StreamInterface;

class AdelyaImageImportService
{
    private const MAX_IMAGE_BYTES = 5_242_880;

    /**
     * Download and store an approved Adelya image for an employee.
     */
    public function import(string $imageUrl, int $organizationId): string
    {
        $this->assertApprovedImageUrl($imageUrl);

        try {
            $response = Http::connectTimeout((int) config('services.adelya.connect_timeout', 3))
                ->timeout((int) config('services.adelya.timeout', 10))
                ->withOptions([
                    'proxy' => $this->proxyOptions(),
                    'verify' => config('services.adelya.ca_bundle') ?: true,
                ])
                ->withoutRedirecting()
                ->withOptions(['stream' => true])
                ->get($imageUrl);
        } catch (ConnectionException $exception) {
            throw new AdelyaImageImportException('Adelya image could not be reached.', previous: $exception);
        }

        if (! $response->successful()) {
            throw new AdelyaImageImportException('Adelya image could not be downloaded.');
        }

        $contentLength = $response->header('Content-Length');

        if (is_numeric($contentLength) && (int) $contentLength > self::MAX_IMAGE_BYTES) {
            throw new AdelyaImageImportException('Adelya image exceeds the allowed size.');
        }

        $imageContents = $this->readLimitedBody($response->toPsrResponse()->getBody());
        $imageInformation = @getimagesizefromstring($imageContents);
        $extension = match ($imageInformation['mime'] ?? null) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => null,
        };

        if ($extension === null) {
            throw new AdelyaImageImportException('Adelya returned an unsupported image.');
        }

        $path = "employees/{$organizationId}/".Str::uuid().".{$extension}";

        if (! Storage::disk('public')->put($path, $imageContents)) {
            throw new AdelyaImageImportException('Adelya image could not be stored.');
        }

        return $path;
    }

    private function assertApprovedImageUrl(string $imageUrl): void
    {
        $imageBaseUrl = config('services.adelya.image_url');
        $allowedHost = config('services.adelya.image_host');
        $baseParts = is_string($imageBaseUrl) ? parse_url($imageBaseUrl) : false;
        $imageParts = parse_url($imageUrl);

        if (! is_array($baseParts) || ! is_array($imageParts)
            || ($baseParts['scheme'] ?? null) !== 'https'
            || ($imageParts['scheme'] ?? null) !== 'https'
            || ! is_string($allowedHost)
            || strtolower((string) ($imageParts['host'] ?? '')) !== strtolower($allowedHost)
            || strtolower((string) ($baseParts['host'] ?? '')) !== strtolower($allowedHost)
            || ($imageParts['path'] ?? null) !== ($baseParts['path'] ?? null)
            || isset($imageParts['user'])
            || isset($imageParts['pass'])
            || isset($imageParts['fragment'])
            || isset($imageParts['port']) && (int) $imageParts['port'] !== 443) {
            throw new AdelyaImageImportException('Adelya image URL is not approved.');
        }

        parse_str((string) ($baseParts['query'] ?? ''), $baseQuery);
        parse_str((string) ($imageParts['query'] ?? ''), $imageQuery);
        $filename = $imageQuery['filename'] ?? null;

        if (array_keys($baseQuery) !== ['filename']
            || ($baseQuery['filename'] ?? null) !== ''
            || array_keys($imageQuery) !== ['filename']
            || ! is_string($filename)
            || $filename === ''
            || mb_strlen($filename) > 255
            || str_contains($filename, '/')
            || str_contains($filename, '\\')
            || $filename === '.'
            || $filename === '..'
            || preg_match('/[\x00-\x1F\x7F]/', $filename) === 1) {
            throw new AdelyaImageImportException('Adelya image URL is not approved.');
        }
    }

    private function readLimitedBody(StreamInterface $stream): string
    {
        $contents = '';

        while (! $stream->eof()) {
            $contents .= $stream->read(65_536);

            if (strlen($contents) > self::MAX_IMAGE_BYTES) {
                throw new AdelyaImageImportException('Adelya image exceeds the allowed size.');
            }
        }

        if ($contents === '') {
            throw new AdelyaImageImportException('Adelya returned an empty image.');
        }

        return $contents;
    }

    private function proxyOptions(): string|array
    {
        $proxy = config('services.adelya.http_proxy');

        return is_string($proxy) && $proxy !== '' ? $proxy : ['no' => '*'];
    }
}
