<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use App\Models\Order;
use App\Support\PublicMenuCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class MenuController extends Controller
{
    private const PUBLIC_MENU_CACHE_SECONDS = 43200;

    public function show(Request $request, string $restaurant_slug, string $table_number)
    {
        // Compatibility for shared menu QRs while a deployment still has its previous route cache.
        if ($table_number === '__zemtab_menu__') return $this->catalog($request, $restaurant_slug);
        [$restaurant, $restaurantTable] = $this->publicMenuPayload($restaurant_slug, $table_number);

        $defaultMenu = \App\Models\Menu::defaultFor($restaurant);
        abort_unless($defaultMenu->is_active, 404);
        return response()->view($restaurant->isMenuOnly() ? 'menu.catalog' : 'menu.show', [
            'restaurant' => $restaurant,
            'table' => $restaurantTable,
            'categories' => $restaurant->categories->where('is_active', true)->filter(fn ($category) => $category->menu_id === null || $category->menu_id === $defaultMenu->id),
        ])->header('Cache-Control', 'private, no-cache, must-revalidate')
            ->header('Vary', 'Cookie, Accept-Encoding');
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
        $restaurant = Restaurant::where('slug', $restaurant_slug)->where('is_active', true)
            ->with(['categories' => fn ($query) => $query->where('is_active', true),
                'categories.menuItems' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')])
            ->firstOrFail();
        if ($request->boolean('information')) {
            abort_unless($restaurant->informationBoardEnabled(), 404);
            return response()->view('menu.information', ['restaurant' => $restaurant])->header('Cache-Control', 'no-store');
        }
        $menu = $request->filled('menu')
            ? $restaurant->menus()->where('public_id', $request->query('menu'))->where('is_active', true)->firstOrFail()
            : \App\Models\Menu::defaultFor($restaurant);
        abort_unless($menu->is_active, 404);
        if ($menu->content_settings !== null) $restaurant->settings = array_merge($restaurant->settings ?? [], $menu->content_settings);
        return response()->view('menu.catalog', [
            'restaurant' => $restaurant, 'menu'=>$menu, 'table' => null, 'categories' => $restaurant->categories->where('menu_id', $menu->id),
        ])->header('Cache-Control', 'private, no-cache, must-revalidate')
            ->header('Vary', 'Cookie, Accept-Encoding');
    }

    private function publicMenuPayload(string $restaurantSlug, string $tableNumber): array
    {
        $restaurant = Cache::store('file')->remember(
            PublicMenuCache::payloadKey($restaurantSlug),
            now()->addSeconds(self::PUBLIC_MENU_CACHE_SECONDS),
            fn () => Restaurant::where('slug', $restaurantSlug)->where('is_active', true)
                ->with([
                    'categories' => fn ($query) => $query->where('is_active', true),
                    'categories.menuItems' => fn ($query) => $query
                        ->orderBy('sort_order')
                        ->orderBy('id'),
                    'tables' => fn ($query) => $query->where('is_active', true),
                ])
                ->firstOrFail()
        );

        $restaurantTable = $restaurant->tables->firstWhere('table_number', $tableNumber);
        abort_unless($restaurantTable, 404);
        $restaurantTable->setRelation('restaurant', $restaurant);

        return [$restaurant, $restaurantTable];
    }
}
