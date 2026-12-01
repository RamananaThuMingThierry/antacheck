<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SuperAdminSettingsController extends Controller
{
    public function platform(): JsonResponse
    {
        return response()->json([
            'data' => [
                ['key' => 'name', 'value' => config('app.name')],
                ['key' => 'environment', 'value' => app()->environment()],
                ['key' => 'timezone', 'value' => config('app.timezone')],
                ['key' => 'locale', 'value' => config('app.locale')],
            ],
        ]);
    }

    public function managements(): JsonResponse
    {
        $organizationId = Organization::query()->where('code', 'ANTACHECK-INTERNAL')->value('id');

        if ($organizationId === null) {
            return response()->json(['data' => []]);
        }

        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($organizationId);

        try {
            $users = User::query()
                ->whereIn('id', DB::table('organization_users')
                    ->select('user_id')
                    ->where('organization_id', $organizationId))
                ->with('roles:id,name')
                ->orderBy('pseudo')
                ->get(['id', 'pseudo', 'email', 'status', 'created_at']);
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
        }

        return response()->json([
            'data' => $users->map(fn (User $user): array => [
                'id' => $user->getKey(),
                'name' => $user->pseudo,
                'email' => $user->email,
                'status' => $user->status instanceof UserStatus ? $user->status->value : $user->status,
                'roles' => $user->roles->pluck('name')->values(),
                'created_at' => $user->created_at,
            ]),
        ]);
    }

    public function permissions(): JsonResponse
    {
        return response()->json([
            'data' => Permission::query()
                ->where('guard_name', 'web')
                ->orderBy('name')
                ->get(['id', 'name', 'guard_name']),
        ]);
    }

    public function roles(): JsonResponse
    {
        $organizationId = Organization::query()->where('code', 'ANTACHECK-INTERNAL')->value('id');

        if ($organizationId === null) {
            return response()->json(['data' => []]);
        }

        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($organizationId);

        try {
            $roles = Role::query()
                ->where('organization_id', $organizationId)
                ->where('guard_name', 'web')
                ->withCount('permissions')
                ->orderBy('name')
                ->get(['id', 'name', 'guard_name', 'created_at']);
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
        }

        return response()->json(['data' => $roles]);
    }

    public function storePermission(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('permissions')->where('guard_name', 'web')],
        ]);

        $permission = Permission::query()->create(['name' => $data['name'], 'guard_name' => 'web']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json(['data' => $permission], 201);
    }

    public function updatePermission(Request $request, int $permissionId): JsonResponse
    {
        $permission = Permission::query()->where('guard_name', 'web')->findOrFail($permissionId);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('permissions')->where('guard_name', 'web')->ignore($permission->getKey())],
        ]);

        $permission->update(['name' => $data['name']]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json(['data' => $permission->refresh()]);
    }

    public function destroyPermission(int $permissionId): JsonResponse
    {
        $permission = Permission::query()->where('guard_name', 'web')->findOrFail($permissionId);
        $permission->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json(['message' => 'Permission deleted.']);
    }

    public function paymentMethods(): JsonResponse
    {
        return response()->json([
            'data' => PaymentMethod::query()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function storePaymentMethod(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:payment_methods,code'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);

        return response()->json(['data' => PaymentMethod::query()->create($data)], 201);
    }

    public function updatePaymentMethod(Request $request, int $paymentMethodId): JsonResponse
    {
        $method = PaymentMethod::query()->findOrFail($paymentMethodId);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('payment_methods', 'code')->ignore($method->getKey())],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);

        $method->update($data);

        return response()->json(['data' => $method->refresh()]);
    }

    public function destroyPaymentMethod(int $paymentMethodId): JsonResponse
    {
        $method = PaymentMethod::query()->findOrFail($paymentMethodId);
        $method->delete();

        return response()->json(['message' => 'Payment method deleted.']);
    }
}
