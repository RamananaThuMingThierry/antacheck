<?php

namespace Tests\Feature\Services;

use App\Exceptions\AdelyaImageImportException;
use App\Services\AdelyaImageImportService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdelyaImageImportServiceTest extends TestCase
{
    public function test_stores_a_valid_image_from_the_configured_adelya_host(): void
    {
        $this->configureImageHost();
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake([
            'cdn-asp-webapps.loyaltyoperator.com/loyaltyoperator/ImageProducer.do*' => Http::response(
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j+ioAAAAASUVORK5CYII='),
                200,
                ['Content-Type' => 'image/png'],
            ),
        ]);

        $path = app(AdelyaImageImportService::class)->import(
            'https://cdn-asp-webapps.loyaltyoperator.com/loyaltyoperator/ImageProducer.do?filename=photo.png',
            13,
        );

        $this->assertStringStartsWith('employees/13/', $path);
        $this->assertStringEndsWith('.png', $path);
        Storage::disk('public')->assertExists($path);
        Http::assertSent(fn ($request): bool => $request->method() === 'GET'
            && $request->url() === 'https://cdn-asp-webapps.loyaltyoperator.com/loyaltyoperator/ImageProducer.do?filename=photo.png');
    }

    public function test_rejects_an_image_host_outside_the_allowlist_without_sending_a_request(): void
    {
        $this->configureImageHost();
        Http::preventStrayRequests();
        Http::fake();

        $this->expectException(AdelyaImageImportException::class);

        try {
            app(AdelyaImageImportService::class)->import('https://attacker.example/image.png', 13);
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_does_not_follow_an_image_redirect(): void
    {
        $this->configureImageHost();
        Http::preventStrayRequests();
        Http::fake([
            'cdn-asp-webapps.loyaltyoperator.com/loyaltyoperator/ImageProducer.do*' => Http::response('', 302, [
                'Location' => 'https://attacker.example/image.png',
            ]),
        ]);

        $this->expectException(AdelyaImageImportException::class);

        app(AdelyaImageImportService::class)->import(
            'https://cdn-asp-webapps.loyaltyoperator.com/loyaltyoperator/ImageProducer.do?filename=photo.png',
            13,
        );
    }

    public function test_rejects_oversized_images_before_reading_the_body(): void
    {
        $this->configureImageHost();
        Http::preventStrayRequests();
        Http::fake([
            'cdn-asp-webapps.loyaltyoperator.com/loyaltyoperator/ImageProducer.do*' => Http::response('', 200, [
                'Content-Length' => '5242881',
            ]),
        ]);

        $this->expectException(AdelyaImageImportException::class);

        app(AdelyaImageImportService::class)->import(
            'https://cdn-asp-webapps.loyaltyoperator.com/loyaltyoperator/ImageProducer.do?filename=photo.png',
            13,
        );
    }

    public function test_rejects_non_image_content_from_the_approved_host(): void
    {
        $this->configureImageHost();
        Http::preventStrayRequests();
        Http::fake([
            'cdn-asp-webapps.loyaltyoperator.com/loyaltyoperator/ImageProducer.do*' => Http::response('not an image', 200),
        ]);

        $this->expectException(AdelyaImageImportException::class);

        app(AdelyaImageImportService::class)->import(
            'https://cdn-asp-webapps.loyaltyoperator.com/loyaltyoperator/ImageProducer.do?filename=photo.png',
            13,
        );
    }

    private function configureImageHost(): void
    {
        config([
            'services.adelya.image_url' => 'https://cdn-asp-webapps.loyaltyoperator.com/loyaltyoperator/ImageProducer.do?filename=',
            'services.adelya.image_host' => 'cdn-asp-webapps.loyaltyoperator.com',
            'services.adelya.timeout' => 10,
            'services.adelya.connect_timeout' => 3,
        ]);
    }
}
