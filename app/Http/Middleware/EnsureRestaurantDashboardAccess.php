<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRestaurantDashboardAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $restaurant = $request->user()?->restaurant;
        if (! $restaurant) {
            return redirect()->route('login');
        }

        // Access changes take effect on the next request, including an existing staff session.
        // Do not mutate billing state during reads or retain an obsolete permission in cache.
        $subscription = $restaurant->subscriptions()->latest('starts_at')->latest('id')->first();
        $allowed = $restaurant->serviceAccessAllowed($subscription);

        if (! $allowed) {
            if ($request->expectsJson()) {
                abort(403, 'Dashboard access is unavailable. Contact your manager or ZemTab support.');
            }
            return redirect()->route('restaurant.access-required');
        }

        $request->session()->put('billing_access_until', $subscription?->graceEndsAt()?->getTimestamp());

        if ($restaurant->isMenuOnly()) {
            if ($request->routeIs('restaurant.dashboard')) {
                return redirect()->route('restaurant.menu-items.index');
            }
            abort_unless($request->routeIs(
                'restaurant.menus.*', 'restaurant.menu-items.*', 'restaurant.categories.*',
                'restaurant.reviews.index', 'restaurant.tables.index', 'restaurant.tables.menu-qr', 'restaurant.tables.design', 'restaurant.settings.*'
            ), 403, 'This account has digital menu access only.');
        }

        return $next($request);
    }
}
