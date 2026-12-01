<?php

namespace App\Services;

use App\Contracts\AuditLogInterface;
use App\Models\AuditLog;

class AuditLogService
{
    public function __construct(private readonly AuditLogInterface $auditLog) {}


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
