<?php

namespace App\Services;

use App\Contracts\OrganizationInterface;
use App\Enums\OrganizationType;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class OrganizationService
{
    private const LOGO_DIRECTORY = 'organization-logos';

    public function __construct(private readonly OrganizationInterface $organizations) {}

    /** @return Collection<int, Organization> */
    public function getAll(): Collection
    {
        return $this->organizations->getAll('type', OrganizationType::CUSTOMER->value, orderBy: ['name' => 'asc', 'id' => 'asc'], withTrashed: true);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, int $createdBy): Organization
    {
        $file = $data['logo'] ?? null;
        $path = $file === null ? null : $this->storeLogo($file);

        try {
            return $this->organizations->create([...$data, 'created_by' => $createdBy, 'logo' => $path]);
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }
    }

    /** @param array<string, mixed> $data */
    public function update(Organization $organization, array $data): Organization
    {
        $file = $data['logo'] ?? null;
        unset($data['logo']);

        if ($file === null) {
            return $this->organizations->update($organization, $data);
        }

        $path = $this->storeLogo($file);

        try {
            [$updated, $previousLogo] = DB::transaction(function () use ($organization, $data, $path): array {
                $current = Organization::query()
                    ->where('type', OrganizationType::CUSTOMER->value)
                    ->lockForUpdate()
                    ->findOrFail($organization->getKey());
                $previousLogo = $current->logo;

                return [$this->organizations->update($current, [...$data, 'logo' => $path]), $previousLogo];
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);

            throw $exception;
        }

        if (is_string($previousLogo) && str_starts_with($previousLogo, self::LOGO_DIRECTORY.'/')) {
            Storage::disk('public')->delete($previousLogo);
        }

        return $updated;
    }

    public function delete(Organization $organization): void
    {
        DB::transaction(function () use ($organization): void {
            $current = $this->lockCustomerOrganization($organization);

            if (! $current->trashed()) {
                $this->organizations->delete($current);
            }
        });
    }

    public function restore(Organization $organization): void
    {
        DB::transaction(function () use ($organization): void {
            $current = $this->lockCustomerOrganization($organization);

            if ($current->trashed()) {
                $current->restore();
            }
        });
    }

    public function forceDelete(Organization $organization): void
    {
        try {
            DB::transaction(function () use ($organization): void {
                $current = $this->lockCustomerOrganization($organization);
                abort_unless($current->trashed(), 404);

                $current->forceDelete();
            });
        } catch (QueryException $exception) {
            if (str_contains(strtolower($exception->errorInfo[2] ?? ''), 'foreign key constraint')) {
                abort(409, 'This organization has linked records.');
            }

            throw $exception;
        }
    }

    private function lockCustomerOrganization(Organization $organization): Organization
    {
        return Organization::withTrashed()
            ->where('type', OrganizationType::CUSTOMER->value)
            ->lockForUpdate()
            ->findOrFail($organization->getKey());
    }

    private function storeLogo(UploadedFile $file): string
    {
        $path = $file->storePublicly(self::LOGO_DIRECTORY, 'public');

        if ($path === false) {
            throw new RuntimeException('Unable to store the organization logo.');
        }

        return $path;
    }
}
