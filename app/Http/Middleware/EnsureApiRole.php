<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware role untuk REST API. Contoh: role.api:kasir atau role.api:admin,manager
 */
class EnsureApiRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->session()->get('auth_user');

        if (!$user || empty($user['id_user'])) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Silakan login terlebih dahulu.',
            ], 401);
        }

        $role = strtolower((string) ($user['role'] ?? ''));
        $allowed = array_map('strtolower', $roles);

        if ($allowed !== [] && !in_array($role, $allowed, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Endpoint ini hanya untuk role: '.implode(', ', $allowed).'.',
            ], 403);
        }

        return $next($request);
    }
}
