<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AuditLogIndexRequest;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;

class AuditLogController extends Controller
{
    public function index(AuditLogIndexRequest $request, AuditLogService $auditLogs): JsonResponse
    {
        return response()->json($auditLogs->search($request->validated()));
    }
}
