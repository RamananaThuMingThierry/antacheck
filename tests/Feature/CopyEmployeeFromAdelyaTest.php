<?php

namespace Tests\Feature;

use App\Enums\EmployeeStatus;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\Position;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CopyEmployeeFromAdelyaTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_returns_exact_adelya_fields_and_does_not_create_an_employee(): void
    {
        [$organization] = $this->signInAsOrganizationAdmin();
        $this->configureAdelya();
        Http::preventStrayRequests();
        Http::fake([
            'asp.adelya.com/apiv1/webapi.do*' => Http::response([
                'FidelityMember' => [
                    'cardnumber' => '0008599899',
                    'name' => 'CLIENT',
                    'firstname' => 'Exemple',
                    'email' => '',
                    'tel2' => '+261340000000',
                    'image' => 'photo.png',
                    'id' => 'private-id',
                    'group' => ['id' => 'private-group'],
                ],
            ]),
        ]);

        $response = $this->postJson(route('organization-admin.employees.copy-from-adelya'), [
            'cardNumber' => '0008599899',
        ]);

        $response->assertOk()->assertExactJson([
            'success' => true,
            'message' => 'Informations du client récupérées avec succès.',
            'data' => [
                'cardNumber' => '0008599899',
                'name' => 'CLIENT',
                'firstname' => 'Exemple',
                'email' => '',
                'tel2' => '+261340000000',
                'image' => 'https://cdn-asp-webapps.loyaltyoperator.com/loyaltyoperator/ImageProducer.do?filename=photo.png',
            ],
        ]);
        $this->assertDatabaseCount('employees', 0);
        $this->assertDatabaseHas('organizations', ['id' => $organization->id]);
    }

    public function test_returns_404_when_adelya_does_not_find_the_card(): void
    {
        $this->signInAsOrganizationAdmin();
        $this->configureAdelya();
        Http::preventStrayRequests();
        Http::fake(['asp.adelya.com/apiv1/webapi.do*' => Http::response(['FidelityMember' => null])]);

        $this->postJson(route('organization-admin.employees.copy-from-adelya'), [
            'cardNumber' => '0008599899',
        ])->assertNotFound()->assertJsonPath('code', 'member_not_found');

        $this->assertDatabaseCount('employees', 0);
    }

    public function test_returns_409_when_the_card_already_belongs_to_an_employee_in_the_current_organization(): void
    {
        [$organization] = $this->signInAsOrganizationAdmin();
        $this->createEmployee($organization, '0008599899');
        $this->configureAdelya();
        Http::preventStrayRequests();
        Http::fake(['asp.adelya.com/apiv1/webapi.do*' => Http::response([])]);

        $this->postJson(route('organization-admin.employees.copy-from-adelya'), [
            'cardNumber' => '0008599899',
        ])->assertConflict()->assertJsonPath('code', 'employee_already_exists');

        Http::assertNothingSent();
        $this->assertDatabaseCount('employees', 1);
    }

    public function test_checks_employee_duplicates_only_inside_the_current_organization(): void
    {
        [$organization] = $this->signInAsOrganizationAdmin();
        $otherOrganization = Organization::query()->create([
            'code' => 'OTHER_ORG',
            'name' => 'Other organization',
            'slug' => 'other-organization',
            'status' => 'ACTIVE',
        ]);
        $this->createEmployee($otherOrganization, '0008599899');
        $this->configureAdelya();
        Http::preventStrayRequests();
        Http::fake([
            'asp.adelya.com/apiv1/webapi.do*' => Http::response([
                'FidelityMember' => ['cardnumber' => '0008599899', 'name' => 'CLIENT', 'firstname' => 'Exemple'],
            ]),
        ]);

        $this->postJson(route('organization-admin.employees.copy-from-adelya'), [
            'cardNumber' => '0008599899',
        ])->assertOk()->assertJsonPath('data.cardNumber', '0008599899');

        $this->assertSame(0, $organization->employees()->count());
        $this->assertDatabaseCount('employees', 1);
    }

    public function test_returns_422_when_the_card_number_is_missing(): void
    {
        $this->signInAsOrganizationAdmin();
        Http::preventStrayRequests();

        $this->postJson(route('organization-admin.employees.copy-from-adelya'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cardNumber']);

        Http::assertNothingSent();
    }

    public function test_returns_401_when_the_user_is_not_authenticated(): void
    {
        $this->postJson(route('organization-admin.employees.copy-from-adelya'), [
            'cardNumber' => '0008599899',
        ])->assertUnauthorized();
    }

    public function test_returns_503_when_adelya_is_unavailable(): void
    {
        $this->signInAsOrganizationAdmin();
        $this->configureAdelya();
        Http::preventStrayRequests();
        Http::fake(['asp.adelya.com/apiv1/webapi.do*' => Http::response([], 503)]);

        $this->postJson(route('organization-admin.employees.copy-from-adelya'), [
            'cardNumber' => '0008599899',
        ])->assertServiceUnavailable()->assertJsonPath('code', 'adelya_unavailable');

        $this->assertDatabaseCount('employees', 0);
    }

    public function test_returns_one_member_when_adelya_returns_multiple_exact_matches(): void
    {
        $this->signInAsOrganizationAdmin();
        $this->configureAdelya();
        Http::preventStrayRequests();
        Http::fake([
            'asp.adelya.com/apiv1/webapi.do*' => Http::response([
                'list' => [
                    ['cardnumber' => '0008599899', 'name' => 'ANCIEN', 'actif' => '1', 'dateUpdate' => '2025-01-01 00:00:00'],
                    ['cardnumber' => '0008599899', 'name' => 'RECENT', 'actif' => '1', 'dateUpdate' => '2026-12-01 00:00:00'],
                ],
            ]),
        ]);

        $this->postJson(route('organization-admin.employees.copy-from-adelya'), [
            'cardNumber' => '0008599899',
        ])->assertOk()->assertJsonPath('data.name', 'RECENT');

        $this->assertDatabaseCount('employees', 0);
    }

    /** @return array{Organization, User} */
    private function signInAsOrganizationAdmin(): array
    {
        $organization = Organization::query()->create([
            'code' => 'ORG_'.fake()->unique()->numerify('#####'),
            'name' => 'Test organization',
            'slug' => 'test-organization-'.fake()->unique()->numerify('#####'),
            'status' => 'ACTIVE',
        ]);
        $user = User::factory()->create(['status' => UserStatus::ACTIVE]);

        DB::table('organization_users')->insert([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'is_default' => true,
            'status' => 'ACTIVE',
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $permissions = app(PermissionRegistrar::class);
        $permissions->setPermissionsTeamId($organization->id);
        Role::findOrCreate(RoleCode::ADMIN->value, 'web');
        $user->assignRole(RoleCode::ADMIN->value);
        $permissions->setPermissionsTeamId(null);
        $this->actingAs($user);

        return [$organization, $user];
    }

    private function createEmployee(Organization $organization, string $cardNumber): Employee
    {
        $site = Site::query()->create([
            'organization_id' => $organization->id,
            'code' => 'HQ',
            'name' => 'Head office',
            'status' => 'active',
        ]);
        $department = Department::query()->create([
            'organization_id' => $organization->id,
            'site_id' => $site->id,
            'code' => 'HR',
            'name' => 'Human resources',
            'status' => 'active',
        ]);
        $position = Position::query()->create([
            'organization_id' => $organization->id,
            'site_id' => $site->id,
            'department_id' => $department->id,
            'code' => 'HR-1',
            'name' => 'HR manager',
            'status' => 'active',
        ]);

        return Employee::query()->create([
            'organization_id' => $organization->id,
            'site_id' => $site->id,
            'department_id' => $department->id,
            'position_id' => $position->id,
            'cardnumber' => $cardNumber,
            'first_name' => 'Test',
            'last_name' => 'Employee',
            'country' => 'MG',
            'hired_at' => now()->toDateString(),
            'status' => EmployeeStatus::ACTIVE->value,
        ]);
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
