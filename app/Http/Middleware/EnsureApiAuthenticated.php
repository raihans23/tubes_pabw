<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

<<<<<<< HEAD
/**
 * Autentikasi untuk REST API TransiStock.
 *
 * Aplikasi ini memakai autentikasi session (session key `auth_user` diisi oleh
 * AuthController). Middleware ini memastikan request API memiliki session login
 * yang valid dan selalu menjawab dengan JSON 401 (bukan redirect ke halaman login).
 */
=======
>>>>>>> a39148c6902fc91b5ca22ecb8da50ab5f19abc0d
class EnsureApiAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->session()->get('auth_user');

        if (!$user || empty($user['id_user'])) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Silakan login terlebih dahulu.',
            ], 401);
        }

        // Simpan konteks user agar controller dapat memakainya tanpa query ulang.
        $request->attributes->set('api_user', $user);

        return $next($request);
    }
}
