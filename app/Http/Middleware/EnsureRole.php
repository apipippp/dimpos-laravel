<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($roles !== [] && ! in_array($user->role, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => 'Akses ditolak.'], 403);
            }

            return redirect()
                ->route('pos.index')
                ->with('error', 'Halaman tersebut khusus untuk admin.');
        }

        return $next($request);
    }
}
