<?php

namespace App\Services;

use App\Contracts\AuditLogInterface;
use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\User;
use BackedEnum;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use JsonSerializable;
use Stringable;
use UnitEnum;
use DateTimeInterface;
use Spatie\Permission\PermissionRegistrar;

class AuditLogService
{
    public function __construct(private readonly AuditLogInterface $auditLog) {}

    public function canView(User $user): bool
    {
        return $user->canAccessSuperAdmin();
    }

    /** @param array<string, mixed> $oldValues
     *  @param array<string, mixed> $newValues
     *  @param array<string, mixed> $metadata
     */
    public function recordEvent(
        string $action,
        ?Model $subject = null,
        array $oldValues = [],
        array $newValues = [],
        array $metadata = [],
    ): void {
        $actor = (app()->bound('request') ? request()->user() : null) ?? Auth::guard('web')->user();
        $isSuperAdmin = $actor instanceof User && $actor->canAccessSuperAdmin();
        $organizationId = $isSuperAdmin ? null : $subject?->getAttribute('organization_id');

        if (! $isSuperAdmin && ! is_numeric($organizationId)) {
            $organizationId = app(PermissionRegistrar::class)->getPermissionsTeamId();
        }

        if (! $isSuperAdmin && ! is_numeric($organizationId) && $actor instanceof User) {
            $organizationId = DB::table('organization_users')
                ->where('user_id', $actor->getKey())
                ->where('is_default', true)
                ->value('organization_id');
        }

        if (! $isSuperAdmin && ! is_numeric($organizationId) && $subject instanceof Organization) {
            $organizationId = $subject->getKey();
        }

        $entityUuid = $subject?->getAttribute('uuid');

        $this->createAuditLog([
            'organization_id' => is_numeric($organizationId) ? (int) $organizationId : null,
            'user_id' => $actor?->getAuthIdentifier(),
            'action' => Str::limit(Str::upper($action), 100, ''),
            'entity_type' => $subject === null ? null : Str::limit($subject->getMorphClass(), 150, ''),
            'entity_uuid' => is_string($entityUuid) && Str::isUuid($entityUuid) ? $entityUuid : null,
            'old_values' => $this->sanitizeValues($oldValues),
            'new_values' => $this->sanitizeValues($newValues),
            'metadata' => $this->sanitizeValues($metadata),
            'ip_address' => app()->bound('request') ? request()->ip() : null,
            'user_agent' => app()->bound('request') ? request()->userAgent() : null,
            'performed_at' => now(),
        ]);
    }

    /** @param array<string, mixed> $values
     *  @return array<string, mixed>
     */
    private function sanitizeValues(array $values): array
    {
        $sanitized = [];

        foreach ($values as $key => $value) {
            if (is_string($key) && preg_match('/password|token|secret|credential|private.?key|api.?key|otp|verification.?code|recovery.?code/i', $key)) {
                continue;
            }

            if ($value instanceof DateTimeInterface) {
                $value = $value->format(DATE_ATOM);
            } elseif ($value instanceof BackedEnum) {
                $value = $value->value;
            } elseif ($value instanceof UnitEnum) {
                $value = $value->name;
            } elseif ($value instanceof JsonSerializable) {
                $value = $value->jsonSerialize();
            } elseif ($value instanceof Stringable) {
                $value = (string) $value;
            }

            if (is_array($value)) {
                $value = $this->sanitizeValues($value);
            } elseif (! is_scalar($value) && $value !== null) {
                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }

    /** @param array<string, mixed> $filters */
    public function search(array $filters): LengthAwarePaginator
    {
        $query = AuditLog::query()->with([
            'user:id,pseudo,email',
            'organization:id,name',
        ]);

        if (! empty($filters['search'])) {
            $term = '%'.$filters['search'].'%';

            $query->where(function ($query) use ($term): void {
                $query->where('action', 'like', $term)
                    ->orWhere('entity_type', 'like', $term)
                    ->orWhere('entity_uuid', 'like', $term)
                    ->orWhere('ip_address', 'like', $term)
                    ->orWhereHas('user', fn ($userQuery) => $userQuery
                        ->where('pseudo', 'like', $term)
                        ->orWhere('email', 'like', $term))
                    ->orWhereHas('organization', fn ($organizationQuery) => $organizationQuery
                        ->where('name', 'like', $term));
            });
        }

        if (! empty($filters['from'])) {
            $query->whereDate('performed_at', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('performed_at', '<=', $filters['to']);
        }

        if (! empty($filters['action']) || ! empty($filters['event'])) {
            $query->where('action', $filters['action'] ?? $filters['event']);
        }

        foreach (['user_id', 'organization_id', 'entity_uuid'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        $entityType = $filters['entity_type'] ?? $filters['subject_type'] ?? null;
        if (! empty($entityType)) {
            $query->where('entity_type', $entityType);
        }

        return $query->orderByDesc('performed_at')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();
    }

    public function getAllAuditLogs(string|array|null $keys, mixed $values, array $fields = ['*'], array $relations = [], ?int $paginate = null, array $orderBy = ['id' => 'desc'])
    {
        return $this->auditLog->getAll($keys, $values, $fields, $relations, $paginate, $orderBy);
    }

    public function getByIdAuditLog(int|string|null $id, array $fields = ['*'], array $relations = [])
    {
        return $this->auditLog->getById($id, $fields, $relations);
    }

    public function getByKeysAuditLog(string|array|null $keys, mixed $values, array $fields = ['*'], array $relations = [])
    {
        return $this->auditLog->getByKeys($keys, $values, $fields, $relations);
    }

    public function createAuditLog(array $data)
    {
        return $this->auditLog->create($data);
    }

    public function deleteAuditLog(AuditLog $auditLog)
    {
        $this->auditLog->delete($auditLog);
    }
}
