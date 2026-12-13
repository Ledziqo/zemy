<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use App\Models\Order;
use App\Support\PublicMenuCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class MenuController extends Controller
{
    private const PUBLIC_MENU_CACHE_SECONDS = 60;

    public function show(Request $request, string $restaurant_slug, string $table_number)
    {
        // Compatibility for shared menu QRs while a deployment still has its previous route cache.
        if ($table_number === '__zemtab_menu__') return $this->catalog($request, $restaurant_slug);
        [$restaurant, $restaurantTable] = $this->publicMenuPayload($restaurant_slug, $table_number);

        $roomMenuReadOnly = false;
        if ($restaurant->guestServicesEnabled()) {
            $restaurantTable->setRelation('restaurant', $restaurant);
            if ($restaurantTable->isRoomServicePoint() && (!$request->boolean('room_menu') || !($restaurant->settings['guest_services_menu'] ?? true))) {
                return redirect()->route('hotel.guest.show', [$restaurant_slug, $table_number])
                    ->header('Cache-Control', 'private, no-store');
            }
            $roomMenuReadOnly = $restaurantTable->isRoomServicePoint() && !$restaurantTable->hasGuestServiceAccess($request);
        }

        $defaultMenu = $restaurant->linkedMenu($restaurantTable->isRoomServicePoint() ? 'room' : 'table');
        abort_unless($defaultMenu?->is_active, 404);
        if ($defaultMenu->content_settings !== null) {
            $restaurant->settings = array_merge($restaurant->settings ?? [], $defaultMenu->content_settings);
        }

        return response()->view(($restaurant->isMenuOnly() || $roomMenuReadOnly) ? 'menu.catalog' : 'menu.show', [
            'restaurant' => $restaurant,
            'table' => $restaurantTable,
            'categories' => $restaurant->categories->where('is_active', true)->filter(fn ($category) => ($defaultMenu->is_default && $category->menu_id === null) || $category->menu_id === $defaultMenu->id),
        ])->header('Cache-Control', 'private, no-cache, must-revalidate')
            ->header('Vary', 'Cookie, Accept-Encoding');
    }

    private function guestOrder(Request $request, Restaurant $restaurant, $table, $id): Order
    {
        abort_unless(is_scalar($id) && ctype_digit((string) $id), 404);
        $token = $request->cookie(app(\App\Support\GuestVisitManager::class)->cookieName($restaurant, $table));
        abort_unless(is_string($token) && $token !== '', 404);
        // Guests may still read their own receipt after checkout.
        $visit = \App\Models\GuestSession::where('restaurant_id', $restaurant->id)
            ->where('table_id', $table->id)->where('token', $token)->value('id');
        abort_unless($visit, 404);
        return $restaurant->orders()->where('table_id', $table->id)
            ->where('guest_session_id', $visit)->findOrFail($id);
    }

    public function orderStatus(Request $request, string $restaurant_slug, string $table_number, string $order)
    {
        [$restaurant, $table] = $this->publicMenuPayload($restaurant_slug, $table_number);
        abort_if($restaurant->isMenuOnly(), 404);
        $receipt = $this->guestOrder($request, $restaurant, $table, $order);
        return response()->json(['status' => $receipt->status])->header('Cache-Control', 'private, no-store');
    }

    public function confirmation(Request $request, string $restaurant_slug, string $table_number)
    {
        [$restaurant, $restaurantTable] = $this->publicMenuPayload($restaurant_slug, $table_number);
        if ($restaurant->isMenuOnly()) {
            return redirect()->route('menu.show', [$restaurant_slug, $table_number]);
        }
        $table = $table_number;
        $orderId = $request->query('order', session('order_id'));
        $order = $orderId ? $this->guestOrder($request, $restaurant, $restaurantTable, $orderId)->load('items') : null;
        return response()->view('menu.confirmation', compact('restaurant', 'table', 'order'))
            ->header('Cache-Control', 'no-store');
    }

    public function catalog(Request $request, string $restaurant_slug)
    {
        $request->validate(['menu'=>['sometimes','nullable','uuid']]);
        $restaurant = $this->cachedRestaurant($restaurant_slug);
        if ($request->boolean('information')) {
            abort_unless($restaurant->informationBoardEnabled(), 404);
            return response()->view('menu.information', ['restaurant' => $restaurant])->header('Cache-Control', 'no-store');
        }
        if ($request->filled('qr_card')) {
            $key = $request->query('qr_card');
            abort_unless(is_string($key) && isset($restaurant->namedQrCards()[$key]), 404);
            $menu = $restaurant->linkedMenu($key);
        } else $menu = $request->filled('menu')
            ? $restaurant->menus->where('public_id', $request->query('menu'))->where('is_active', true)->first()
            : \App\Models\Menu::defaultFor($restaurant);
        abort_unless($menu && $menu->is_active, 404);
        if ($menu->content_settings !== null) $restaurant->settings = array_merge($restaurant->settings ?? [], $menu->content_settings);
        return response()->view('menu.catalog', [
            'restaurant' => $restaurant, 'menu'=>$menu, 'table' => null, 'categories' => $restaurant->categories->where('menu_id', $menu->id),
        ])->header('Cache-Control', 'private, no-cache, must-revalidate')
            ->header('Vary', 'Cookie, Accept-Encoding');
    }

    private function cachedRestaurant(string $restaurantSlug): Restaurant
    {
        return Cache::store('file')->remember(
            PublicMenuCache::payloadKey($restaurantSlug),
            now()->addSeconds(self::PUBLIC_MENU_CACHE_SECONDS),
            fn () => Restaurant::where('slug', $restaurantSlug)->where('is_active', true)
                ->with([
                    'categories' => fn ($query) => $query->where('is_active', true),
                    'categories.menuItems' => fn ($query) => $query
                        ->orderBy('sort_order')
                        ->orderBy('id'),
                    'menus',
                    'tables' => fn ($query) => $query->where('is_active', true),
                ])
                ->firstOrFail()
        );

    }

    private function publicMenuPayload(string $restaurantSlug, string $tableNumber): array
    {
        $restaurant = $this->cachedRestaurant($restaurantSlug);

        $restaurantTable = $restaurant->tables->firstWhere('table_number', $tableNumber);
        abort_unless($restaurantTable, 404);
        $restaurantTable->setRelation('restaurant', $restaurant);

        return [$restaurant, $restaurantTable];
    }
}
