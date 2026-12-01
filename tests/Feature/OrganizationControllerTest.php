<?php

namespace Tests\Feature;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\InternalOrganizationSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SubscriptionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class OrganizationControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_company_routes_require_super_admin_access(): void
    {
        $index = route('super-admin.organizations.index');
        $store = route('super-admin.organizations.store');

        $this->getJson($index)->assertUnauthorized();
        $this->postJson($store)->assertUnauthorized();
        $this->deleteJson(route('super-admin.organizations.destroy', 1))->assertUnauthorized();
        $this->patchJson(route('super-admin.organizations.restore', 1))->assertUnauthorized();
        $this->deleteJson(route('super-admin.organizations.force-delete', 1))->assertUnauthorized();
        $this->get(route('super-admin.organizations.create'))->assertRedirectToRoute('login');

        $this->seed(InternalOrganizationSeeder::class);
        $internal = Organization::query()->where('code', 'ANTACHECK-INTERNAL')->firstOrFail();
        $this->actingAs(User::factory()->create(['status' => UserStatus::ACTIVE]));

        $this->getJson($index)->assertForbidden();
        $this->postJson($store)->assertForbidden();
        $this->get(route('super-admin.organizations.edit', $internal))->assertForbidden();
        $this->patchJson(route('super-admin.organizations.update', $internal))->assertForbidden();
        $this->deleteJson(route('super-admin.organizations.destroy', $internal))->assertForbidden();
        $this->patchJson(route('super-admin.organizations.restore', $internal))->assertForbidden();
        $this->deleteJson(route('super-admin.organizations.force-delete', $internal))->assertForbidden();
    }

    public function test_super_admin_can_create_and_list_a_customer_company(): void
    {
        $admin = $this->signInAsSuperAdmin();

        $created = $this->postJson(route('super-admin.organizations.store'), [
            'code' => 'ACME_MG',
            'name' => 'Acme',
            'legal_name' => 'Acme SARL',
            'nif' => '1234567890',
            'email' => 'contact@acme.example',
            'type' => 'INTERNAL',
            'created_by' => 9999,
        ])->assertCreated();

        $id = $created->json('data.id');
        $created->assertJsonPath('data.type', 'CUSTOMER')
            ->assertJsonPath('data.slug', 'acme-mg')
            ->assertJsonPath('data.status', 'PENDING')
            ->assertJsonPath('data.country', 'MG')
            ->assertJsonPath('data.timezone', 'Indian/Antananarivo')
            ->assertJsonPath('data.currency', 'MGA');

        $this->assertDatabaseHas('organizations', [
            'id' => $id,
            'name' => 'Acme',
            'legal_name' => 'Acme SARL',
            'nif' => '1234567890',
            'email' => 'contact@acme.example',
            'created_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'CREATE',
            'entity_type' => Organization::class,
            'user_id' => $admin->id,
        ]);

        $this->getJson(route('super-admin.organizations.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $id)
            ->assertJsonPath('statuses', ['PENDING', 'ACTIVE', 'INACTIVE', 'SUSPENDED', 'ARCHIVED']);
    }

    public function test_super_admin_can_archive_and_reactivate_an_existing_company_with_a_subscription(): void
    {
        $admin = $this->signInAsSuperAdmin();
        $this->seed(SubscriptionSeeder::class);
        $organization = Organization::query()->where('code', 'ANTACHECK-DEMO')->firstOrFail();
        $url = route('super-admin.organizations.update', $organization);

        $this->patchJson($url, [
            'name' => 'Acme',
            'code' => $organization->code,
            'slug' => $organization->slug,
            'status' => 'ARCHIVED',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Acme')
            ->assertJsonPath('data.status', 'ARCHIVED')
            ->assertJsonPath('data.type', 'CUSTOMER');

        $this->assertDatabaseHas('organizations', ['id' => $organization->id, 'status' => 'ARCHIVED', 'deleted_at' => null]);
        $this->assertDatabaseHas('subscriptions', [
            'organization_id' => $organization->id,
            'reference' => SubscriptionSeeder::DEMO_REFERENCE,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'UPDATE',
            'entity_type' => Organization::class,
            'user_id' => $admin->id,
        ]);

        $this->patchJson($url, ['status' => 'ACTIVE'])
            ->assertOk()
            ->assertJsonPath('data.status', 'ACTIVE')
            ->assertJsonPath('data.name', 'Acme');

        $this->assertDatabaseHas('organizations', ['id' => $organization->id, 'name' => 'Acme', 'status' => 'ACTIVE']);
    }

    public function test_updating_an_internal_organization_returns_404(): void
    {
        $this->signInAsSuperAdmin();
        $internal = Organization::query()->where('code', 'ANTACHECK-INTERNAL')->firstOrFail();

        $this->patchJson(route('super-admin.organizations.update', $internal), ['status' => 'ARCHIVED'])
            ->assertNotFound();
        $this->getJson(route('super-admin.organizations.edit', $internal))->assertNotFound();

        $this->assertDatabaseHas('organizations', ['id' => $internal->id, 'status' => 'ACTIVE']);
    }

    public function test_soft_deleting_a_customer_company_keeps_it_visible_as_archived(): void
    {
        $admin = $this->signInAsSuperAdmin();
        $this->seed(SubscriptionSeeder::class);
        $organization = Organization::query()->where('code', 'ANTACHECK-DEMO')->firstOrFail();
        $url = route('super-admin.organizations.destroy', $organization);

        $this->deleteJson($url)->assertNoContent();

        $this->assertDatabaseHas('organizations', [
            'id' => $organization->id,
            'name' => $organization->name,
            'status' => $organization->status,
        ]);
        $this->assertSoftDeleted($organization);
        $this->getJson(route('super-admin.organizations.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $organization->id)
            ->assertJsonPath('data.0.status', 'ARCHIVED')
            ->assertJsonPath('data.0.deleted_at', $organization->fresh()->deleted_at->toJSON());
        $this->assertDatabaseHas('subscriptions', [
            'organization_id' => $organization->id,
            'reference' => SubscriptionSeeder::DEMO_REFERENCE,
            'deleted_at' => null,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'DELETE',
            'entity_type' => Organization::class,
            'user_id' => $admin->id,
        ]);
        $this->deleteJson($url)->assertNoContent();
    }

    public function test_deleting_an_internal_organization_returns_404(): void
    {
        $this->signInAsSuperAdmin();
        $internal = Organization::query()->where('code', 'ANTACHECK-INTERNAL')->firstOrFail();

        $this->deleteJson(route('super-admin.organizations.destroy', $internal))->assertNotFound();
        $this->patchJson(route('super-admin.organizations.restore', $internal))->assertNotFound();
        $this->deleteJson(route('super-admin.organizations.force-delete', $internal))->assertNotFound();

        $this->assertDatabaseHas('organizations', ['id' => $internal->id, 'status' => $internal->status, 'deleted_at' => null]);
    }

    public function test_restoring_a_soft_deleted_customer_company_recovers_its_previous_status(): void
    {
        $admin = $this->signInAsSuperAdmin();
        $this->seed(SubscriptionSeeder::class);
        $organization = Organization::query()->where('code', 'ANTACHECK-DEMO')->firstOrFail();
        $organization->delete();

        $this->patchJson(route('super-admin.organizations.restore', $organization))->assertNoContent();

        $this->getJson(route('super-admin.organizations.index'))
            ->assertOk()
            ->assertJsonPath('data.0.id', $organization->id)
            ->assertJsonPath('data.0.status', $organization->status)
            ->assertJsonPath('data.0.deleted_at', null);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'RESTORE',
            'entity_type' => Organization::class,
            'user_id' => $admin->id,
        ]);
    }

    public function test_force_delete_only_permanently_removes_a_soft_deleted_company(): void
    {
        $this->signInAsSuperAdmin();
        $organization = Organization::query()->create([
            'code' => 'ACME',
            'name' => 'Acme',
            'slug' => 'acme',
        ]);
        $url = route('super-admin.organizations.force-delete', $organization);

        $this->deleteJson($url)->assertNotFound();
        $this->assertNotSoftDeleted($organization);

        $organization->delete();
        $this->deleteJson($url)->assertNoContent();

        $this->assertModelMissing($organization);
        $this->getJson(route('super-admin.organizations.index'))->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_force_delete_rejects_a_company_with_linked_records(): void
    {
        $this->signInAsSuperAdmin();
        $this->seed(SubscriptionSeeder::class);
        $organization = Organization::query()->where('code', 'ANTACHECK-DEMO')->firstOrFail();
        $organization->delete();

        $this->deleteJson(route('super-admin.organizations.force-delete', $organization))->assertConflict();

        $this->assertSoftDeleted($organization);
        $this->assertDatabaseHas('subscriptions', [
            'organization_id' => $organization->id,
            'reference' => SubscriptionSeeder::DEMO_REFERENCE,
        ]);
    }

    public function test_company_pages_open_directly_and_provide_form_data(): void
    {
        $admin = $this->signInAsSuperAdmin();
        $this->seed(SubscriptionSeeder::class);
        $organization = Organization::query()->where('code', 'ANTACHECK-DEMO')->firstOrFail();
        $create = route('super-admin.organizations.create');
        $edit = route('super-admin.organizations.edit', $organization);

        foreach ([route('super-admin.organizations.page'), $create, $edit] as $url) {
            $this->get($url)->assertOk()->assertViewIs('app')->assertViewHas('userName', $admin->pseudo);
        }

        $this->getJson($create)->assertOk()->assertJsonPath('data', null)->assertJsonPath('statuses.0', 'PENDING');
        $this->getJson($edit)->assertOk()->assertJsonPath('data.id', $organization->id)->assertJsonPath('data.code', 'ANTACHECK-DEMO');
    }

    public function test_super_admin_can_upload_replace_and_keep_a_company_logo(): void
    {
        $this->signInAsSuperAdmin();
        $disk = Storage::fake('public');
        $headers = ['Accept' => 'application/json'];
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aY1sAAAAASUVORK5CYII=', true);
        $created = $this->post(route('super-admin.organizations.store'), [
            'code' => 'ACME',
            'name' => 'Acme',
            'logo' => UploadedFile::fake()->createWithContent('logo.png', $png),
        ], $headers)->assertCreated();

        $id = $created->json('data.id');
        $originalPath = $created->json('data.logo');
        $created->assertJsonPath('data.logo_url', '/storage/'.$originalPath);
        $disk->assertExists($originalPath);

        $update = route('super-admin.organizations.update', $id);
        $updated = $this->post($update, [
            '_method' => 'PATCH',
            'logo' => UploadedFile::fake()->createWithContent('replacement.png', $png),
        ], $headers)->assertOk();

        $replacementPath = $updated->json('data.logo');
        $updated->assertJsonPath('data.logo_url', '/storage/'.$replacementPath);
        $disk->assertMissing($originalPath);
        $disk->assertExists($replacementPath);

        $this->post($update, ['_method' => 'PATCH', 'name' => 'Acme Groupe'], $headers)
            ->assertOk()
            ->assertJsonPath('data.logo', $replacementPath);

        $this->assertDatabaseHas('organizations', ['id' => $id, 'logo' => $replacementPath, 'name' => 'Acme Groupe']);
        $disk->assertExists($replacementPath);
    }

    public function test_an_invalid_logo_upload_returns_422(): void
    {
        $this->signInAsSuperAdmin();
        $disk = Storage::fake('public');

        $this->post(route('super-admin.organizations.store'), [
            'code' => 'ACME',
            'name' => 'Acme',
            'logo' => UploadedFile::fake()->create('logo.svg', 1, 'image/svg+xml'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('logo');

        $this->assertDatabaseMissing('organizations', ['code' => 'ACME']);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_invalid_company_details_and_duplicate_identifiers_return_422(): void
    {
        $this->signInAsSuperAdmin();
        $store = route('super-admin.organizations.store');

        $this->postJson($store, [
            'code' => 'ANTACHECK-INTERNAL',
            'slug' => 'antacheck-interne',
            'status' => 'UNKNOWN',
            'email' => 'invalid',
            'website' => 'file:///somewhere',
            'country' => 'MDG',
            'timezone' => 'Antananarivo',
            'currency' => 'mg',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['code', 'name', 'slug', 'status', 'email', 'website', 'country', 'timezone', 'currency']);

        $this->assertDatabaseCount('organizations', 1);
    }

    private function signInAsSuperAdmin(): User
    {
        $this->seed([InternalOrganizationSeeder::class, RoleSeeder::class]);
        $admin = User::factory()->create(['status' => UserStatus::ACTIVE]);
        $permissions = app(PermissionRegistrar::class);
        $permissions->setPermissionsTeamId(Organization::query()->where('code', 'ANTACHECK-INTERNAL')->value('id'));
        $admin->assignRole(RoleCode::SUPER_ADMIN->value);
        $permissions->setPermissionsTeamId(null);
        $this->actingAs($admin);

        return $admin;
    }
}
