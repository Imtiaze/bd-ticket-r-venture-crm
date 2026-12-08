<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureMenuAccess
{
    public function handle(Request $request, Closure $next, ?string $menuKey = null): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            if ($user) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Account is inactive.'], 403);
            }

            return redirect()->route('login')->withErrors([
                'email' => 'Your account is deactivated. Please contact System Admin.',
            ]);
        }

        // Keep last_seen_at fresh on activity
        if (! $user->last_seen_at || $user->last_seen_at->lt(now()->subMinute())) {
            $user->forceFill(['last_seen_at' => now()])->saveQuietly();
        }

        if ($menuKey !== null && ! $user->hasMenuAccess($menuKey)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Forbidden: no access to this module.'], 403);
            }

            $firstMenu = $user->allowedMenus()[0] ?? null;
            if ($firstMenu && $firstMenu !== $menuKey && \Route::has("crm.{$firstMenu}")) {
                return redirect()->route("crm.{$firstMenu}")
                    ->with('error', 'You do not have access to that module.');
            }

            abort(403, 'You do not have access to this module.');
        }

        return $next($request);
    }
}
