<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->session()->get('auth_user');

        if (!$user) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        if ($roles !== [] && !in_array($user['role'] ?? null, $roles, true)) {
            abort(403, 'Anda tidak memiliki izin untuk membuka halaman ini.');
        }

        return $next($request);
    }
}
