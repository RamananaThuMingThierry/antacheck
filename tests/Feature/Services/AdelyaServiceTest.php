<?php

namespace Tests\Feature\Services;

use App\Exceptions\AdelyaInvalidResponseException;
use App\Exceptions\AdelyaUnavailableException;
use App\Services\AdelyaService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdelyaServiceTest extends TestCase
{
    public function test_returns_only_normalized_customer_fields_and_preserves_leading_zeroes(): void
    {
        $this->configureAdelya();
        Http::preventStrayRequests();
        Http::fake([
            'asp.adelya.com/apiv1/webapi.do*' => Http::response([
                'FidelityMember' => [
                    'cardnumber' => '0008599899',
                    'name' => 'CLIENT',
                    'firstname' => 'Exemple',
                    'email' => '',
                    'mobile' => '+261340000000',
                    'gender' => 'F',
                    'birthday' => '1999-03-03 00:00:00',
                    'address' => ['line1' => 'Rue 1', 'line2' => 'Quartier A'],
                    'criteria' => ['cc1' => '123456789'],
                    'image' => 'customer photo.jpg',
                    'id' => 'must-not-be-returned',
                    'group' => ['id' => 'private'],
                ],
            ]),
        ]);

        $customer = app(AdelyaService::class)->findCustomerByCardNumber('0008599899');

        $this->assertSame([
            'cardNumber' => '0008599899',
            'name' => 'CLIENT',
            'firstname' => 'Exemple',
            'email' => '',
            'mobile' => '+261340000000',
            'gender' => 'Féminin',
            'birth_date' => '1999-03-03',
            'address' => 'Rue 1 Quartier A',
            'cin' => '123456789',
            'photo' => 'https://cdn-asp-webapps.loyaltyoperator.com/loyaltyoperator/ImageProducer.do?filename=customer%20photo.jpg',
        ], $customer);

        Http::assertSent(function (Request $request): bool {
            $data = $request->data();

            return $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('test-key;test-user:test-password'))
                && ($data['json_header'] ?? null) === '{action:"show"}'
                && json_decode($data['json_data'] ?? '', true) === [
                    'FidelityMember' => ['cardnumber' => '0008599899'],
                ];
        });
    }

    public function test_returns_null_when_adelya_has_no_matching_member(): void
    {
        $this->configureAdelya();
        Http::preventStrayRequests();
        Http::fake(['asp.adelya.com/apiv1/webapi.do*' => Http::response(['FidelityMember' => null])]);

        $customer = app(AdelyaService::class)->findCustomerByCardNumber('0008599899');

        $this->assertNull($customer);
    }

    public function test_extracts_the_single_member_when_adelya_returns_a_list(): void
    {
        $this->configureAdelya();
        Http::preventStrayRequests();
        Http::fake([
            'asp.adelya.com/apiv1/webapi.do*' => Http::response([
                'FidelityMember' => [[
                    'cardnumber' => '0008599899',
                    'name' => 'CLIENT',
                    'firstname' => 'Exemple',
                ]],
            ]),
        ]);

        $customer = app(AdelyaService::class)->findCustomerByCardNumber('0008599899');

        $this->assertSame('0008599899', $customer['cardNumber']);
        $this->assertSame('CLIENT', $customer['name']);
    }

    public function test_extracts_one_latest_exact_member_from_the_adelya_list_envelope(): void
    {
        $this->configureAdelya();
        Http::preventStrayRequests();
        Http::fake([
            'asp.adelya.com/apiv1/webapi.do*' => Http::response([
                'list' => [
                    ['cardnumber' => '0008598999', 'name' => 'AUTRE CARTE', 'actif' => '1'],
                    ['cardnumber' => '0008599899', 'name' => 'ANCIEN', 'actif' => '1', 'dateUpdate' => '2025-01-01 00:00:00'],
                    ['cardnumber' => '0008599899', 'name' => 'RECENT', 'actif' => '1', 'dateUpdate' => '2026-12-01 00:00:00'],
                ],
            ]),
        ]);

        $customer = app(AdelyaService::class)->findCustomerByCardNumber('0008599899');

        $this->assertSame('0008599899', $customer['cardNumber']);
        $this->assertSame('RECENT', $customer['name']);
    }

    public function test_returns_null_when_adelya_returns_a_different_card_number(): void
    {
        $this->configureAdelya();
        Http::preventStrayRequests();
        Http::fake([
            'asp.adelya.com/apiv1/webapi.do*' => Http::response([
                'FidelityMember' => ['cardnumber' => '00000001'],
            ]),
        ]);

        $customer = app(AdelyaService::class)->findCustomerByCardNumber('0008599899');

        $this->assertNull($customer);
    }

    public function test_returns_one_exact_match_when_adelya_returns_multiple_members(): void
    {
        $this->configureAdelya();
        Http::preventStrayRequests();
        Http::fake([
            'asp.adelya.com/apiv1/webapi.do*' => Http::response([
                'list' => [
                    ['cardnumber' => '0008598999', 'name' => 'ANCIEN', 'actif' => '1'],
                    ['cardnumber' => '0008599899', 'name' => 'ANCIEN', 'actif' => '1', 'dateUpdate' => '2025-01-01 00:00:00'],
                    ['cardnumber' => '0008599899', 'name' => 'INACTIF', 'actif' => '0', 'dateUpdate' => '2026-12-31 00:00:00'],
                    ['cardnumber' => '0008599899', 'name' => 'RECENT', 'actif' => '1', 'dateUpdate' => '2026-12-01 00:00:00'],
                ],
            ]),
        ]);

        $customer = app(AdelyaService::class)->findCustomerByCardNumber('0008599899');

        $this->assertSame('0008599899', $customer['cardNumber']);
        $this->assertSame('RECENT', $customer['name']);
    }

    public function test_throws_when_adelya_returns_an_invalid_member_record(): void
    {
        $this->configureAdelya();
        Http::preventStrayRequests();
        Http::fake([
            'asp.adelya.com/apiv1/webapi.do*' => Http::response([
                'FidelityMember' => ['name' => 'CLIENT'],
            ]),
        ]);

        $this->expectException(AdelyaInvalidResponseException::class);

        app(AdelyaService::class)->findCustomerByCardNumber('0008599899');
    }

    public function test_throws_when_adelya_is_unavailable(): void
    {
        $this->configureAdelya();
        Http::preventStrayRequests();
        Http::fake(['asp.adelya.com/apiv1/webapi.do*' => Http::response([], 503)]);

        $this->expectException(AdelyaUnavailableException::class);

        app(AdelyaService::class)->findCustomerByCardNumber('0008599899');
    }

    public function test_does_not_return_an_image_from_an_unapproved_host(): void
    {
        $this->configureAdelya();
        Http::preventStrayRequests();
        Http::fake([
            'asp.adelya.com/apiv1/webapi.do*' => Http::response([
                'FidelityMember' => [
                    'cardnumber' => '0008599899',
                    'image' => 'https://attacker.example/pixel.jpg',
                ],
            ]),
        ]);

        $customer = app(AdelyaService::class)->findCustomerByCardNumber('0008599899');

        $this->assertNull($customer['photo']);
    }

    private function configureAdelya(): void
    {
        config([
            'services.adelya.api_url' => 'https://asp.adelya.com/apiv1/webapi.do',
            'services.adelya.api_key' => 'test-key',
            'services.adelya.username' => 'test-user',
            'services.adelya.password' => 'test-password',
            'services.adelya.image_url' => 'https://cdn-asp-webapps.loyaltyoperator.com/loyaltyoperator/ImageProducer.do?filename=',
            'services.adelya.image_host' => 'cdn-asp-webapps.loyaltyoperator.com',
            'services.adelya.timeout' => 10,
            'services.adelya.connect_timeout' => 3,
        ]);
    }
}
