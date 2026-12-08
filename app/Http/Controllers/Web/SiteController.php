<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StoreSiteRequest;
use App\Http\Requests\Web\UpdateSiteRequest;
use App\Models\Organization;
use App\Models\Site;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SiteController extends Controller
{
    public function index(): JsonResponse
    {
        $organization = $this->organization();

        return response()->json([
            'data' => $organization->sites()
                ->orderByDesc('is_main')
                ->orderBy('name')
                ->orderBy('code')
                ->get(),
        ]);
    }

    public function store(StoreSiteRequest $request): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();
        $site = DB::transaction(function () use ($organization, $request, $attributes): Site {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $subscription = Subscription::query()
                ->where('organization_id', $organization->id)
                ->whereIn('status', ['trial', 'active', 'past_due'])
                ->where(fn ($query) => $query->whereNull('current_period_end')->orWhere('current_period_end', '>=', now()))
                ->latest('id')
                ->first();
            $siteLimit = data_get($subscription?->limits, 'max_sites');
            abort_if($siteLimit !== null && $organization->sites()->count() >= (int) $siteLimit, 409, 'The active plan site limit has been reached.');

            $isFirstSite = ! $organization->sites()->exists();

            if ($isFirstSite || $attributes['is_main']) {
                $organization->sites()->update(['is_main' => false]);
                $attributes['is_main'] = true;
            }

            return $organization->sites()->create([
                ...$attributes,
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);
        });

        return response()->json(['data' => $site], 201);
    }

    public function update(UpdateSiteRequest $request, int $siteId): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();

        $site = DB::transaction(function () use ($organization, $request, $siteId, $attributes): Site {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $site = $organization->sites()->lockForUpdate()->findOrFail($siteId);

            if ($attributes['is_main']) {
                $organization->sites()->where('id', '!=', $site->id)->update(['is_main' => false]);
            }

            $site->update([
                ...$attributes,
                'updated_by' => $request->user()->id,
            ]);

            return $site->refresh();
        });

        return response()->json(['data' => $site]);
    }

    public function destroy(int $siteId): JsonResponse
    {
        $organization = $this->organization();

        DB::transaction(function () use ($organization, $siteId): void {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $site = $organization->sites()->lockForUpdate()->findOrFail($siteId);
            abort_if($site->departments()->exists(), 409, 'Archive or move this site’s departments before archiving the site.');
            $replacement = $site->is_main
                ? $organization->sites()->where('id', '!=', $site->id)->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")->orderBy('name')->first()
                : null;

            $site->delete();

            if ($replacement !== null) {
                $replacement->update(['is_main' => true]);
            }
        });

        return response()->json(['message' => 'Site archived.']);
    }

    private function organization(): Organization
    {
        $organization = request()->user()?->organizationAdminOrganization();

        abort_if($organization === null, 403);

        return $organization;
    }
}
