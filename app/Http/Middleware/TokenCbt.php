<?php

namespace App\Http\Middleware;

use App\Models\Pengaturan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Memeriksa token API dari Panel Lentera (CBT). Token dibuat di menu Integrasi CBT. */
class TokenCbt
{
    public function handle(Request $request, Closure $next): Response
    {
        $hash = Pengaturan::ambil('cbt_token_hash');
        $token = (string) $request->bearerToken();

        if (! $hash || $token === '' || ! hash_equals($hash, hash('sha256', $token))) {
            return response()->json(['ok' => false, 'pesan' => 'Token CBT tidak valid. Buat token di SIS: Pengaturan > Integrasi CBT.'], 401);
        }

        return $next($request);
    }
}
