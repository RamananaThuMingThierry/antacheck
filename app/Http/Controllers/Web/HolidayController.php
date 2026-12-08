<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StoreHolidayCalendarRequest;
use App\Http\Requests\Web\StoreHolidayRequest;
use App\Http\Requests\Web\UpdateHolidayCalendarRequest;
use App\Http\Requests\Web\UpdateHolidayRequest;
use App\Http\Resources\HolidayCalendarResource;
use App\Http\Resources\HolidayResource;
use App\Models\Holiday;
use App\Models\HolidayCalendar;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class HolidayController extends Controller
{
    public function index(): JsonResponse
    {
        $calendars = $this->organization()->holidayCalendars()
            ->with('holidays')
            ->orderByDesc('is_default')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => HolidayCalendarResource::collection($calendars)->resolve(),
        ]);
    }

    public function storeCalendar(StoreHolidayCalendarRequest $request): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();

        $calendar = DB::transaction(function () use ($organization, $attributes): HolidayCalendar {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $hasActiveDefault = $organization->holidayCalendars()
                ->where('is_active', true)
                ->where('is_default', true)
                ->exists();
            $becomesDefault = (bool) $attributes['is_active']
                && ((bool) $attributes['is_default'] || ! $hasActiveDefault);

            if ($becomesDefault) {
                $organization->holidayCalendars()->update(['is_default' => false]);
            }

            return $organization->holidayCalendars()->create([
                ...$attributes,
                'country_code' => strtoupper($attributes['country_code']),
                'is_default' => $becomesDefault,
            ]);
        });

        return response()->json([
            'data' => HolidayCalendarResource::make($calendar->load('holidays'))->resolve($request),
        ], 201);
    }

    public function updateCalendar(UpdateHolidayCalendarRequest $request, int $calendarId): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();

        $calendar = DB::transaction(function () use ($organization, $attributes, $calendarId): HolidayCalendar {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $calendar = $organization->holidayCalendars()->lockForUpdate()->findOrFail($calendarId);
            $others = $organization->holidayCalendars()->whereKeyNot($calendar->id)->lockForUpdate()->get();
            $becomesDefault = (bool) $attributes['is_active'] && (bool) $attributes['is_default'];
            $replacement = null;

            if ($calendar->is_default && ! $becomesDefault) {
                $replacement = $others->first(fn (HolidayCalendar $candidate): bool => $candidate->is_active);
                abort_if($replacement === null, 409, 'Un autre calendrier actif doit être défini par défaut avant de désactiver ce calendrier.');
            } elseif (! $becomesDefault && (bool) $attributes['is_active']) {
                $hasActiveDefault = $others->contains(fn (HolidayCalendar $candidate): bool => $candidate->is_active && $candidate->is_default);
                $becomesDefault = ! $hasActiveDefault;
            }

            if ($becomesDefault || $replacement !== null) {
                $organization->holidayCalendars()->whereKeyNot($calendar->id)->update(['is_default' => false]);
            }

            $calendar->update([
                ...$attributes,
                'country_code' => strtoupper($attributes['country_code']),
                'is_default' => $becomesDefault,
            ]);

            if ($replacement !== null) {
                $replacement->update(['is_default' => true]);
            }

            return $calendar->refresh()->load('holidays');
        });

        return response()->json([
            'data' => HolidayCalendarResource::make($calendar)->resolve($request),
        ]);
    }

    public function store(StoreHolidayRequest $request, int $calendarId): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();

        $holiday = DB::transaction(function () use ($organization, $attributes, $calendarId): Holiday {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $calendar = $organization->holidayCalendars()
                ->where('is_active', true)
                ->lockForUpdate()
                ->findOrFail($calendarId);

            return $calendar->holidays()->create($attributes);
        });

        return response()->json([
            'data' => HolidayResource::make($holiday)->resolve($request),
        ], 201);
    }

    public function update(UpdateHolidayRequest $request, int $holidayId): JsonResponse
    {
        $organization = $this->organization();
        $attributes = $request->validated();

        $holiday = DB::transaction(function () use ($organization, $attributes, $holidayId): Holiday {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $holiday = Holiday::query()
                ->whereHas('holidayCalendar', fn ($query) => $query->where('organization_id', $organization->id))
                ->lockForUpdate()
                ->findOrFail($holidayId);

            $calendar = $organization->holidayCalendars()
                ->where('is_active', true)
                ->lockForUpdate()
                ->findOrFail($attributes['holiday_calendar_id']);

            $holiday->update([
                ...$attributes,
                'holiday_calendar_id' => $calendar->id,
            ]);

            return $holiday->refresh();
        });

        return response()->json([
            'data' => HolidayResource::make($holiday)->resolve($request),
        ]);
    }

    public function destroy(int $holidayId): JsonResponse
    {
        $organization = $this->organization();

        DB::transaction(function () use ($organization, $holidayId): void {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $holiday = Holiday::query()
                ->whereHas('holidayCalendar', fn ($query) => $query->where('organization_id', $organization->id))
                ->lockForUpdate()
                ->findOrFail($holidayId);
            $holiday->delete();
        });

        return response()->json(['message' => 'Jour férié supprimé.']);
    }

    private function organization(): Organization
    {
        $organization = request()->user()?->organizationAdminOrganization();

        abort_if($organization === null, 403);

        return $organization;
    }
}
