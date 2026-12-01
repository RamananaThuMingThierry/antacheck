<?php

namespace Tests\Feature;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\InternalOrganizationSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * A basic feature test example.
     */
    public function test_example(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_super_admin_can_sign_in_and_open_the_admin_page(): void
    {
        $this->seed([InternalOrganizationSeeder::class, RoleSeeder::class]);
        $admin = User::factory()->create([
            'pseudo' => 'Admin "AntaCheck"',
            'status' => UserStatus::ACTIVE,
        ]);
        $permissions = app(PermissionRegistrar::class);
        $permissions->setPermissionsTeamId(Organization::query()->where('code', 'ANTACHECK-INTERNAL')->value('id'));
        $admin->assignRole(RoleCode::SUPER_ADMIN->value);
        $permissions->setPermissionsTeamId(null);

        $this->postJson(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertOk()
            ->assertExactJson(['redirect' => '/super-admin']);

        $this->assertAuthenticatedAs($admin);
        $this->get(route('super-admin'))
            ->assertOk()
            ->assertSee('data-user="Admin &quot;AntaCheck&quot;"', escape: false);
        $this->get('/')->assertRedirectToRoute('super-admin');
    }

    public function test_a_guest_is_redirected_to_login_from_the_admin_page(): void
    {
        $this->get(route('super-admin'))->assertRedirectToRoute('login');
    }
}
