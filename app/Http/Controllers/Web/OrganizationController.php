<?php

namespace App\Http\Controllers\Web;

use App\Enums\OrganizationStatus;
use App\Enums\RoleCode;
use App\Enums\SubscriptionItemType;
use App\Enums\SubscriptionStatus;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\SaveOrganizationRequest;
use App\Http\Requests\Web\StoreOrganizationAdministratorRequest;
use App\Http\Requests\Web\StoreOrganizationOfferRequest;
use App\Http\Requests\Web\StoreInvoicePaymentRequest;
use App\Http\Requests\Web\RejectInvoicePaymentRequest;
use App\Models\Module;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\User;
use App\Services\OrganizationService;
use App\Services\InvoiceService;
use App\Services\InvoicePaymentService;
use App\Services\SubscriptionService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class OrganizationController extends Controller
{
    public function form(Request $request, ?Organization $organization = null): JsonResponse|Response
    {
        abort_if($organization !== null && ! $organization->isCustomer(), 404);

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $organization,
                'statuses' => OrganizationStatus::cases(),
            ], headers: ['Vary' => 'Accept']);
        }

        return response()->view('app', ['userName' => $request->user()->pseudo], headers: ['Vary' => 'Accept']);
    }

    public function manage(Request $request, string $organizationToken): JsonResponse|Response
    {
        $organization = $this->customerOrganization($organizationToken);

        if ($request->expectsJson()) {
            return response()->json(['data' => $organization], headers: ['Vary' => 'Accept']);
        }

        return response()->view('app', ['userName' => $request->user()->pseudo], headers: ['Vary' => 'Accept']);
    }

    public function administrators(string $organizationToken): JsonResponse
    {
        $organization = $this->customerOrganization($organizationToken);
        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($organization->id);

        try {
            $users = User::query()
                ->whereIn('id', DB::table('organization_users')->select('user_id')->where('organization_id', $organization->id))
                ->whereHas('roles', fn ($query) => $query->where('name', RoleCode::ADMIN->value)->where('guard_name', 'web'))
                ->orderBy('pseudo')
                ->get(['id', 'pseudo', 'email', 'status', 'created_at']);
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
        }

        return response()->json(['data' => $users->map(fn (User $user): array => [
            'id' => $user->id,
            'name' => $user->pseudo,
            'email' => $user->email,
            'status' => $user->status instanceof UserStatus ? $user->status->value : $user->status,
            'created_at' => $user->created_at,
        ])]);
    }

    public function storeAdministrator(StoreOrganizationAdministratorRequest $request, string $organizationToken): JsonResponse
    {
        $organization = $this->customerOrganization($organizationToken);
        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            $user = DB::transaction(function () use ($request, $organization, $registrar): User {
                $registrar->setPermissionsTeamId($organization->id);

                $user = User::query()->create([
                    'pseudo' => $request->validated('pseudo'),
                    'email' => $request->validated('email'),
                    'password' => $request->validated('password'),
                ]);
                $user->forceFill(['status' => UserStatus::ACTIVE, 'email_verified_at' => now()])->save();

                DB::table('organization_users')->insert([
                    'organization_id' => $organization->id,
                    'user_id' => $user->id,
                    'is_default' => true,
                    'status' => 'ACTIVE',
                    'joined_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                Role::findOrCreate(RoleCode::ADMIN->value, 'web');
                $user->assignRole(RoleCode::ADMIN->value);

                return $user;
            });
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
        }

        return response()->json(['data' => [
            'id' => $user->id,
            'name' => $user->pseudo,
            'email' => $user->email,
            'status' => $user->status instanceof UserStatus ? $user->status->value : $user->status,
        ]], 201);
    }

    public function subscriptionHistory(string $organizationToken): JsonResponse
    {
        $organization = $this->customerOrganization($organizationToken);
        $subscriptions = Subscription::query()
            ->where('organization_id', $organization->id)
            ->with(['plan:id,name,code', 'items.module:id,name,code'])
            ->latest('id')
            ->get();

        $serviceIds = $subscriptions->flatMap(fn (Subscription $subscription) => $subscription->items->where('is_active', true)
            ->where('item_type', SubscriptionItemType::ADDON->value)
            ->flatMap(fn ($item) => $item->configuration['service_ids'] ?? []))
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();
        $services = Service::withTrashed()->whereIn('id', $serviceIds)->get(['id', 'name', 'code'])->keyBy('id');

        return response()->json(['data' => $subscriptions->map(fn (Subscription $subscription): array => [
            'id' => $subscription->id,
            'reference' => $subscription->reference,
            'plan_name' => $subscription->plan_name ?: $subscription->plan?->name,
            'plan_code' => $subscription->plan?->code,
            'billing_cycle' => $subscription->billing_cycle,
            'currency' => $subscription->currency,
            'total_amount' => $subscription->total_amount,
            'status' => $subscription->status,
            'started_at' => $subscription->started_at,
            'trial_started_at' => $subscription->trial_started_at,
            'trial_ends_at' => $subscription->trial_ends_at,
            'current_period_start' => $subscription->current_period_start,
            'current_period_end' => $subscription->current_period_end,
            'next_billing_at' => $subscription->next_billing_at,
            'cancelled_at' => $subscription->cancelled_at,
            'ended_at' => $subscription->ended_at,
            'modules' => $subscription->items
                ->where('item_type', SubscriptionItemType::ADDON->value)
                ->map(fn ($item): array => [
                    'id' => $item->module_id,
                    'name' => $item->module?->name ?: $item->name,
                    'code' => $item->module?->code ?: $item->code,
                    'unit_price' => $item->unit_price,
                    'services' => collect($item->configuration['service_ids'] ?? [])->map(fn ($id): ?array => ($service = $services->get((int) $id)) ? ['id' => $service->id, 'name' => $service->name, 'code' => $service->code] : null)->filter()->values(),
                ])->values(),
        ])]);
    }

    public function invoices(string $organizationToken): JsonResponse
    {
        $organization = $this->customerOrganization($organizationToken);
        $invoices = Invoice::query()
            ->where('organization_id', $organization->id)
            ->with(['subscription:id,reference', 'items', 'payments'])
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $invoices->map(fn (Invoice $invoice): array => [
            'id' => $invoice->id,
            'subscription_id' => $invoice->subscription_id,
            'invoice_number' => $invoice->invoice_number,
            'invoice_type' => $invoice->invoice_type,
            'billing_name' => $invoice->billing_name,
            'billing_address' => $invoice->billing_address,
            'billing_email' => $invoice->billing_email,
            'billing_phone' => $invoice->billing_phone,
            'billing_nif' => $invoice->billing_nif,
            'billing_stat' => $invoice->billing_stat,
            'billing_rcs' => $invoice->billing_rcs,
            'issuer_snapshot' => $invoice->issuer_snapshot,
            'currency' => $invoice->currency,
            'subtotal' => $invoice->subtotal,
            'discount_amount' => $invoice->discount_amount,
            'tax_amount' => $invoice->tax_amount,
            'total_amount' => $invoice->total_amount,
            'paid_amount' => $invoice->paid_amount,
            'remaining_amount' => $invoice->remaining_amount,
            'status' => $invoice->status,
            'period_start' => $invoice->period_start,
            'period_end' => $invoice->period_end,
            'issued_at' => $invoice->issued_at,
            'due_at' => $invoice->due_at,
            'paid_at' => $invoice->paid_at,
            'cancelled_at' => $invoice->cancelled_at,
            'cancellation_reason' => $invoice->cancellation_reason,
            'notes' => $invoice->notes,
            'subscription_reference' => $invoice->subscription?->reference,
            'items' => $invoice->items->map(fn ($item): array => [
                'id' => $item->id,
                'subscription_item_id' => $item->subscription_item_id,
                'module_id' => $item->module_id,
                'item_type' => $item->item_type,
                'code' => $item->code,
                'name' => $item->name,
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'subtotal' => $item->subtotal,
                'discount_amount' => $item->discount_amount,
                'tax_rate' => $item->tax_rate,
                'tax_amount' => $item->tax_amount,
                'total_amount' => $item->total_amount,
                'period_start' => $item->period_start,
                'period_end' => $item->period_end,
                'metadata' => $item->metadata,
                'sort_order' => $item->sort_order,
            ])->values(),
            'payments' => $invoice->payments->map(fn (Payment $payment): array => [
                'id' => $payment->id,
                'reference' => $payment->reference,
                'external_reference' => $payment->external_reference,
                'payment_method_name' => $payment->payment_method_name,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'status' => $payment->status,
                'payer_name' => $payment->payer_name,
                'payer_phone' => $payment->payer_phone,
                'paid_at' => $payment->paid_at,
                'verified_at' => $payment->verified_at,
                'rejection_reason' => $payment->rejection_reason,
                'notes' => $payment->notes,
                'created_at' => $payment->created_at,
                'rejected_at' => $payment->rejected_at,
                'cancelled_at' => $payment->cancelled_at,
                'proof_url' => $payment->proof_path ? route('super-admin.organizations.invoices.payments.proof', ['organizationToken' => $organizationToken, 'invoiceId' => $invoice->id, 'paymentId' => $payment->id]) : null,
            ])->values(),
        ])]);
    }

    public function storeInvoicePayment(StoreInvoicePaymentRequest $request, string $organizationToken, int $invoiceId, InvoicePaymentService $payments): JsonResponse
    {
        $organization = $this->customerOrganization($organizationToken);
        $invoice = Invoice::query()->where('organization_id', $organization->id)->findOrFail($invoiceId);
        $payment = $payments->record($organization, $invoice, $request->validated(), $request->file('proof'), (int) $request->user()->id);

        return response()->json(['data' => [
            'id' => $payment->id,
            'reference' => $payment->reference,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'status' => $payment->status,
            'payment_method_name' => $payment->payment_method_name,
        ]], 201);
    }

    public function verifyInvoicePayment(Request $request, string $organizationToken, int $invoiceId, int $paymentId, InvoicePaymentService $payments): JsonResponse
    {
        $organization = $this->customerOrganization($organizationToken);
        $invoice = Invoice::query()->where('organization_id', $organization->id)->findOrFail($invoiceId);
        $payment = Payment::query()->where('invoice_id', $invoice->id)->findOrFail($paymentId);
        $result = $payments->verify($organization, $invoice, $payment, (int) $request->user()->id);

        return response()->json(['data' => [
            'id' => $result['invoice']->id,
            'invoice_number' => $result['invoice']->invoice_number,
            'status' => $result['invoice']->status,
            'paid_amount' => $result['invoice']->paid_amount,
            'remaining_amount' => $result['invoice']->remaining_amount,
            'paid_at' => $result['invoice']->paid_at,
        ], 'became_paid' => $result['became_paid']]);
    }

    public function rejectInvoicePayment(RejectInvoicePaymentRequest $request, string $organizationToken, int $invoiceId, int $paymentId, InvoicePaymentService $payments): JsonResponse
    {
        $organization = $this->customerOrganization($organizationToken);
        $invoice = Invoice::query()->where('organization_id', $organization->id)->findOrFail($invoiceId);
        $payment = Payment::query()->where('invoice_id', $invoice->id)->findOrFail($paymentId);
        $payment = $payments->reject($invoice, $payment, $request->validated('rejection_reason'), (int) $request->user()->id);

        return response()->json(['data' => [
            'id' => $payment->id,
            'reference' => $payment->reference,
            'status' => $payment->status,
            'rejection_reason' => $payment->rejection_reason,
        ]]);
    }

    public function downloadInvoicePaymentProof(string $organizationToken, int $invoiceId, int $paymentId)
    {
        $organization = $this->customerOrganization($organizationToken);
        $invoice = Invoice::query()->where('organization_id', $organization->id)->findOrFail($invoiceId);
        $payment = Payment::query()->where('invoice_id', $invoice->id)->findOrFail($paymentId);
        abort_if(! $payment->proof_path || ! Storage::disk('local')->exists($payment->proof_path), 404);

        $extension = pathinfo($payment->proof_path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($payment->proof_path, $payment->reference.($extension ? '.'.$extension : ''));
    }

    public function generateInvoice(string $organizationToken, int $subscriptionId, InvoiceService $invoices): JsonResponse
    {
        $organization = $this->customerOrganization($organizationToken);
        $subscription = Subscription::query()
            ->where('organization_id', $organization->id)
            ->findOrFail($subscriptionId);

        abort_unless($subscription->status === 'pending', 409, 'An invoice can only be generated for a pending subscription.');

        $idempotencyKey = "subscription:{$subscription->id}:initial-invoice";
        $alreadyExists = Invoice::query()->where('idempotency_key', $idempotencyKey)->exists();
        $invoice = $invoices->generateForSubscription($organization, $subscription);

        return response()->json(['data' => $invoice->load('items')], $alreadyExists ? 200 : 201);
    }

    public function offer(string $organizationToken): JsonResponse
    {
        $organization = $this->customerOrganization($organizationToken);
        $plans = Plan::query()
            ->where('is_active', true)->where('is_public', true)
            ->with(['modules:id,code,name', 'prices' => fn ($query) => $query->where('is_active', true)->where('effective_from', '<=', now())->where(fn ($query) => $query->whereNull('effective_until')->orWhere('effective_until', '>=', now()))->orderByDesc('effective_from')])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'description', 'is_custom', 'trial_days', 'sort_order', 'max_employees', 'max_users', 'max_sites', 'max_devices', 'max_cooperatives', 'max_counters']);
        $subscription = Subscription::query()->where('organization_id', $organization->id)
            ->where('status', 'active')
            ->where(fn ($query) => $query->whereNull('current_period_end')->orWhere('current_period_end', '>=', now()))
            ->with(['items', 'planPrice'])
            ->latest('id')->first();
        if ($subscription && ! $this->subscriptionIsLocked($subscription)) {
            $paidPendingSubscription = Subscription::query()
                ->where('organization_id', $organization->id)
                ->where('status', 'pending')
                ->whereHas('invoices', fn ($query) => $query->where('status', 'paid'))
                ->with(['items', 'planPrice'])
                ->latest('id')->first();
            if ($paidPendingSubscription && $this->subscriptionIsLocked($paidPendingSubscription)) {
                $subscription = $paidPendingSubscription;
            }
        }
        $subscription ??= Subscription::query()->where('organization_id', $organization->id)
            ->whereIn('status', ['trial', 'past_due', 'pending'])
            ->with(['items', 'planPrice'])
            ->latest('id')->first();
        $moduleItems = $subscription?->items->where('is_active', true)
            ->where('item_type', SubscriptionItemType::ADDON->value)
            ->filter(fn ($item): bool => $item->module_id !== null)
            ->map(fn ($item): array => [
                'module_id' => (int) $item->module_id,
                'unit_price' => (string) $item->unit_price,
                'service_ids' => array_map('intval', $item->configuration['service_ids'] ?? []),
            ])->values() ?? collect();

        return response()->json([
            'plans' => $plans,
            'services' => Service::query()->where('is_active', true)->with('module:id,name')->orderBy('sort_order')->orderBy('name')->get(['id', 'module_id', 'code', 'name', 'description']),
            'subscription' => $subscription ? ['id' => $subscription->id, 'plan_id' => $subscription->plan_id, 'plan_price_id' => $subscription->plan_price_id, 'currency' => $subscription->currency, 'billing_cycle' => $subscription->billing_cycle, 'status' => $subscription->status, 'reference' => $subscription->reference, 'is_locked' => $this->subscriptionIsLocked($subscription)] : null,
            'modules' => Module::query()->where('is_active', true)->where('is_core', false)->orderBy('sort_order')->orderBy('name')->get(['id', 'code', 'name', 'description', 'is_core']),
            'selected_modules' => $moduleItems,
        ]);
    }

    public function updateOffer(StoreOrganizationOfferRequest $request, string $organizationToken, SubscriptionService $subscriptions, InvoiceService $invoices): JsonResponse
    {
        $organization = $this->customerOrganization($organizationToken);
        $currentSubscription = Subscription::query()->where('organization_id', $organization->id)
            ->where('status', 'active')
            ->where(fn ($query) => $query->whereNull('current_period_end')->orWhere('current_period_end', '>=', now()))
            ->with(['plan', 'items'])
            ->latest('id')->first();
        $isLocked = $currentSubscription !== null && $this->subscriptionIsLocked($currentSubscription);
        if (! $isLocked) {
            $paidPendingSubscription = Subscription::query()
                ->where('organization_id', $organization->id)
                ->where('status', 'pending')
                ->whereHas('invoices', fn ($query) => $query->where('status', 'paid'))
                ->with(['plan', 'items'])
                ->latest('id')->first();
            if ($paidPendingSubscription && $this->subscriptionIsLocked($paidPendingSubscription)) {
                $currentSubscription = $paidPendingSubscription;
                $isLocked = true;
            }
        }
        $plan = Plan::query()->with('modules:id')->findOrFail($request->validated('plan_id'));
        if ($isLocked && (int) $plan->id !== (int) $currentSubscription->plan_id && (int) $plan->sort_order <= (int) $currentSubscription->plan?->sort_order) {
            throw ValidationException::withMessages(['plan_id' => 'An active paid subscription cannot be downgraded before its current period ends.']);
        }
        $baseModuleIds = $plan->modules->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $items = $request->validated('modules');
        $addonModuleIds = collect($items)->pluck('module_id')->map(fn ($id): int => (int) $id)->unique()->values()->all();
        if (count($addonModuleIds) !== count($items)) {
            throw ValidationException::withMessages(['modules' => 'A module can only be selected once.']);
        }
        $overlappingAddonIds = array_intersect($baseModuleIds, $addonModuleIds);
        if ($overlappingAddonIds && ! $isLocked) {
            throw ValidationException::withMessages(['modules' => 'Modules included in the selected offer cannot be added again.']);
        }
        if ($overlappingAddonIds && $isLocked) {
            $existingAddonIds = $currentSubscription->items
                ->where('is_active', true)
                ->where('item_type', SubscriptionItemType::ADDON->value)
                ->pluck('module_id')->map(fn ($id): int => (int) $id)->all();
            if (array_diff($overlappingAddonIds, $existingAddonIds)) {
                throw ValidationException::withMessages(['modules' => 'Modules included in the selected offer cannot be added again.']);
            }
            $items = collect($items)->reject(fn (array $item): bool => in_array((int) $item['module_id'], $baseModuleIds, true))->values()->all();
        }
        $planPrice = null;
        if ($request->validated('plan_price_id')) {
            $planPrice = PlanPrice::query()->where('plan_id', $plan->id)->where('billing_cycle', $request->validated('billing_cycle'))->where('is_active', true)->where('effective_from', '<=', now())->where(fn ($query) => $query->whereNull('effective_until')->orWhere('effective_until', '>=', now()))->findOrFail($request->validated('plan_price_id'));
        }
        foreach ($items as $index => $item) {
            $serviceIds = array_map('intval', $item['service_ids']);
            $validServiceCount = Service::query()->whereIn('id', $serviceIds)->where('module_id', $item['module_id'])->where('is_active', true)->count();
            if ($validServiceCount !== count($serviceIds)) {
                throw ValidationException::withMessages(["modules.{$index}.service_ids" => 'Selected services must belong to their selected module.']);
            }
        }

        if ($isLocked) {
            $existingAddons = $currentSubscription->items
                ->where('is_active', true)
                ->where('item_type', SubscriptionItemType::ADDON->value)
                ->keyBy(fn ($item): int => (int) $item->module_id);
            $requestedAddons = collect($items)->keyBy(fn (array $item): int => (int) $item['module_id']);
            $removedModuleIds = $existingAddons->keys()->diff(array_values(array_unique([...$requestedAddons->keys()->all(), ...$baseModuleIds])));
            if ($removedModuleIds->isNotEmpty()) {
                throw ValidationException::withMessages(['modules' => 'An add-on cannot be removed before the paid subscription period ends.']);
            }
            foreach ($existingAddons as $moduleId => $existingItem) {
                if (in_array((int) $moduleId, $baseModuleIds, true)) {
                    continue;
                }
                $requestedItem = $requestedAddons->get($moduleId);
                $oldServiceIds = array_map('intval', $existingItem->configuration['service_ids'] ?? []);
                $newServiceIds = array_map('intval', $requestedItem['service_ids'] ?? []);
                if (array_diff($oldServiceIds, $newServiceIds)) {
                    throw ValidationException::withMessages(['modules' => 'Services already included in a paid add-on cannot be removed before the current period ends.']);
                }
                if ((float) $requestedItem['unit_price'] < (float) $existingItem->unit_price) {
                    throw ValidationException::withMessages(['modules' => 'The price of an active add-on cannot be reduced before the current period ends.']);
                }
            }
        }

        $existingAddonIds = $isLocked
            ? $currentSubscription->items->where('is_active', true)->where('item_type', SubscriptionItemType::ADDON->value)->pluck('module_id')->map(fn ($id): int => (int) $id)->all()
            : [];
        $addedAddonIds = $isLocked
            ? array_values(array_diff($addonModuleIds, $existingAddonIds))
            : [];

        $addons = collect($items)->map(fn (array $item): array => [
            'module_id' => (int) $item['module_id'],
            'unit_price' => (float) $item['unit_price'],
            'quantity' => 1,
            'service_ids' => array_map('intval', $item['service_ids']),
        ])->all();
        $pendingSubscription = null;
        $subscriptionData = [
            'organization_id' => $organization->id,
            'plan_id' => $plan->id,
            'plan_price_id' => $planPrice?->id,
            'billing_cycle' => $request->validated('billing_cycle'),
            'currency' => $planPrice?->currency ?? $organization->currency,
            'discount_amount' => 0,
            'status' => $isLocked ? $currentSubscription->status : 'pending',
            'started_at' => $isLocked ? $currentSubscription->started_at : now(),
            'current_period_start' => $isLocked ? $currentSubscription->current_period_start : now(),
            'current_period_end' => $isLocked ? $currentSubscription->current_period_end : null,
            'auto_renew' => true,
            'cancel_at_period_end' => false,
            'items' => $addons,
        ];
        if (! $isLocked) {
            $pendingSubscription = Subscription::query()->where('organization_id', $organization->id)->where('status', 'pending')->latest('id')->first();
        }
        $subscription = $pendingSubscription
            ? $subscriptions->update($pendingSubscription->id, $subscriptionData)
            : ($currentSubscription ? $subscriptions->update($currentSubscription->id, $subscriptionData) : $subscriptions->create($subscriptionData));
        $invoice = $isLocked
            ? ($addedAddonIds ? $invoices->generateAddonInvoice($organization, $subscription, $addedAddonIds) : null)
            : ($subscription->status === SubscriptionStatus::PENDING->value ? $invoices->generateForSubscription($organization, $subscription) : null);

        return response()->json(['data' => $subscription, 'invoice' => $invoice], $pendingSubscription ? 200 : 201);
    }

    private function subscriptionIsLocked(Subscription $subscription): bool
    {
        $invoice = Invoice::query()
            ->where('subscription_id', $subscription->id)
            ->where('status', 'paid')
            ->latest('paid_at')
            ->first();

        if (! $invoice) {
            return false;
        }

        $periodEnd = $subscription->current_period_end;
        if ($periodEnd === null) {
            $paidAt = $invoice->paid_at ?? $invoice->updated_at;
            $periodEnd = $paidAt->copy()->addMonthsNoOverflow($subscription->billing_cycle === 'yearly' ? 12 : 1);
        }

        return $periodEnd->isFuture();
    }

    public function index(OrganizationService $organizations): JsonResponse
    {
        return response()->json([
            'data' => $organizations->getAll()->map(static fn (Organization $organization): array => [
                ...$organization->toArray(),
                'status' => $organization->trashed() ? OrganizationStatus::ARCHIVED->value : $organization->status,
                'manage_url' => route('super-admin.organizations.manage', ['organizationToken' => self::encryptOrganizationId($organization->id)]),
            ]),
            'statuses' => OrganizationStatus::cases(),
        ]);
    }

    private static function encryptOrganizationId(int $id): string
    {
        return rtrim(strtr(base64_encode(Crypt::encryptString((string) $id)), '+/', '-_'), '=');
    }

    private function customerOrganization(string $token): Organization
    {
        $organization = Organization::query()->findOrFail($this->decryptOrganizationId($token));
        abort_if(! $organization->isCustomer(), 404);

        return $organization;
    }

    private function decryptOrganizationId(string $token): int
    {
        $encrypted = base64_decode(strtr($token, '-_', '+/'), true);
        abort_if($encrypted === false, 404);
        $encrypted = str_pad($encrypted, (int) (ceil(strlen($encrypted) / 4) * 4), '=', STR_PAD_RIGHT);

        try {
            $id = Crypt::decryptString($encrypted);
        } catch (DecryptException) {
            abort(404);
        }

        abort_unless(ctype_digit($id), 404);

        return (int) $id;
    }

    public function store(SaveOrganizationRequest $request, OrganizationService $organizations): JsonResponse
    {
        $organization = $organizations->create($request->validated(), $request->user()->id);

        return response()->json(['data' => $organization], 201);
    }

    public function update(SaveOrganizationRequest $request, Organization $organization, OrganizationService $organizations): JsonResponse
    {
        return response()->json(['data' => $organizations->update($organization, $request->validated())]);
    }

    public function destroy(Organization $organization, OrganizationService $organizations): Response
    {
        $organizations->delete($organization);

        return response()->noContent();
    }

    public function restore(Organization $organization, OrganizationService $organizations): Response
    {
        $organizations->restore($organization);

        return response()->noContent();
    }

    public function forceDelete(Organization $organization, OrganizationService $organizations): Response
    {
        $organizations->forceDelete($organization);

        return response()->noContent();
    }
}
