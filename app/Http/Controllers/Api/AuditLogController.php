<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AuditLogIndexRequest;
use App\Http\Requests\Api\AuditLogShowRequest;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;

class AuditLogController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLogs) {}

    public function index(AuditLogIndexRequest $request): JsonResponse
    {
        return response()->json(
            $this->auditLogs->paginateVisibleTo($request->user(), $request->validated()),
        );
    }

    public function show(AuditLogShowRequest $request, int $auditLog): JsonResponse
    {
        $log = $this->auditLogs->findVisibleTo($request->user(), $auditLog);

        abort_if($log === null, 404);

        return response()->json($log);
    }
}
