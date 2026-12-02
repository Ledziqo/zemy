<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Support\PublicMenuCache;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $restaurant = $request->user()->restaurant;
        Menu::defaultFor($restaurant);
        return view('restaurant.menus.index', ['restaurant'=>$restaurant, 'menus'=>$restaurant->menus()->withCount('categories')->get()]);
    }

    public function store(Request $request)
    {
        $restaurant = $request->user()->restaurant;
        $data = $request->validate(['name'=>['required','string','max:100']]);
        $default = Menu::defaultFor($restaurant);
        $menu = $restaurant->menus()->create($data + [
            'is_active'=>true,
            'qr_design'=>(new TableController)->menuDesignTemplate($restaurant,$default),
            'content_settings'=>['menu_sections'=>[], 'menu_price_note'=>''],
        ]);
        return redirect()->route('restaurant.menu-items.index', ['menu_id'=>$menu->id])->with('success', 'Menu created. Add categories and items, then print its QR.');
    }

    public function update(Request $request, Menu $menu)
    {
        abort_unless($menu->restaurant_id === $request->user()->restaurant->id, 403);
        $data = $request->validate(['name'=>['required','string','max:100'], 'is_active'=>['required','boolean']]);
        $menu->update($data);
        PublicMenuCache::bump($menu->restaurant);
        return back()->with('success', 'Menu updated. Its QR link stays the same.');
    }
}
