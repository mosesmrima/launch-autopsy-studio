<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureLocalOperator
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('testing')) {
            return $next($request);
        }

        if ($this->isLoopback($request->ip())) {
            return $next($request);
        }

        if (! app()->environment('local') && config('launch_sentinel.allow_public_writes')) {
            return $next($request);
        }

        abort(403, 'Launch Sentinel write actions are restricted to the local operator by default.');
    }

    private function isLoopback(?string $ip): bool
    {
        return $ip === '::1' || ($ip !== null && str_starts_with($ip, '127.'));
    }
}
