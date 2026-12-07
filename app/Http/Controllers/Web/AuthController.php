<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\Auth\LoginRequest;
use App\Services\AuditLogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class AuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Gate::allows('access-super-admin')) {
            return to_route('super-admin');
        }

        if (Gate::allows('access-organization-admin')) {
            return to_route('organization-admin');
        }

        return view('app');
    }

    public function store(LoginRequest $request, AuditLogService $auditLogs): JsonResponse|RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();
        $auditLogs->recordEvent('AUTH_LOGIN', $request->user(), metadata: ['guard' => 'web']);

        if ($request->expectsJson()) {
            $destination = $request->user()->canAccessSuperAdmin() ? 'super-admin' : 'organization-admin';

            return response()->json(['redirect' => route($destination, absolute: false)]);
        }

        return to_route($request->user()->canAccessSuperAdmin() ? 'super-admin' : 'organization-admin');
    }

    public function destroy(Request $request, AuditLogService $auditLogs): RedirectResponse
    {
        $auditLogs->recordEvent('AUTH_LOGOUT', $request->user(), metadata: ['guard' => 'web']);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
