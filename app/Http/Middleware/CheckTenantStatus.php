<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckTenantStatus
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('api')->user();

        if ($user && $user->tenant && $user->tenant->is_active == 0) {
            Auth::guard('api')->logout();

            return response()->json([
                'status'  => false,
                'message' => 'Akses ditolak. Akun perusahaan (Tenant) Anda sedang dinonaktifkan.',
                'code'    => 403,
                'data'    => []
            ], 403);
        }

        return $next($request);
    }
}
