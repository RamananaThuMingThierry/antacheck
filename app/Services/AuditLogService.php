<?php

namespace App\Services;

use App\Contracts\AuditLogInterface;

class AuditLogService
{
    public function __construct(private readonly AuditLogInterface $auditLogs) {}
}
