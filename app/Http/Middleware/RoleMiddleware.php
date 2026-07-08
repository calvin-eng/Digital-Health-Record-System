<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user || !in_array($user->role, $roles)) {
            if ($request->expectsJson()) {
                abort(403, 'Unauthorized.');
            }
            abort(403, 'Unauthorized');
        }

        if (!$user->is_active) {
            if ($request->expectsJson()) {
                abort(403, 'Account deactivated.');
            }
            auth()->logout();
            $request->session()?->invalidate();
            $request->session()?->regenerateToken();
            return redirect()->route('login')->withErrors(['email' => 'Your account has been deactivated.']);
        }

        return $next($request);
    }
}