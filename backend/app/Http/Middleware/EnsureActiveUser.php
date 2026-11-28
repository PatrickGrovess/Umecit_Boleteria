<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user || !$user->is_active) {
            $token = $user?->currentAccessToken();
            if ($token && method_exists($token, 'delete')) $token->delete();
            throw new AuthenticationException('La cuenta está inactiva.');
        }

        return $next($request);
    }
}
