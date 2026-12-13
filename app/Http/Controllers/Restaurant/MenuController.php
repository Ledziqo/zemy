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

    private function linkQr(Request $request, $restaurant, Menu $menu): void
    {
        if (!$request->filled('link_qr')) return;
        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $restaurant, $menu) {
            $account = $restaurant->newQuery()->lockForUpdate()->findOrFail($restaurant->id);
            $request->validate(['link_qr' => ['string', \Illuminate\Validation\Rule::in(array_keys($account->menuQrChoices()))]]);
            $account->menus()->findOrFail($menu->id);
            $settings = $account->settings ?? [];
            $settings['qr_menu_links'][$request->input('link_qr')] = $menu->id;
            $account->update(['settings' => $settings]);
        });
    }

    public function store(Request $request)
    {
        $restaurant = $request->user()->restaurant;
        $request->validate(['link_qr' => ['nullable','string',\Illuminate\Validation\Rule::in(array_keys($restaurant->menuQrChoices()))]]);
        $data = $request->validate(['name'=>['required','string','max:100']]);
        $default = Menu::defaultFor($restaurant);
        $menu = $restaurant->menus()->create($data + [
            'is_active'=>true,
            'qr_design'=>(new TableController)->menuDesignTemplate($restaurant,$default),
            'content_settings'=>['menu_sections'=>[], 'menu_price_note'=>''],
        ]);
        $this->linkQr($request, $restaurant, $menu);
        PublicMenuCache::bump($restaurant);
        return redirect()->route('restaurant.menu-items.index', ['menu_id'=>$menu->id])->with('success', 'Menu created. Add categories and items.');
    }

    public function update(Request $request, Menu $menu)
    {
        abort_unless($menu->restaurant_id === $request->user()->restaurant->id, 403);
        if ($request->boolean('link_only')) {
            $request->validate(['link_qr' => ['required','string']]);
            abort_unless($menu->is_active, 422);
            $this->linkQr($request, $menu->restaurant, $menu);
            PublicMenuCache::bump($menu->restaurant);
            return back()->with('success', 'QR linked to '.$menu->name.'. Existing printed codes still work.');
        }
        $data = $request->validate(['name'=>['required','string','max:100'], 'is_active'=>['required','boolean']]);
        $menu->update($data);
        PublicMenuCache::bump($menu->restaurant);
        return back()->with('success', 'Menu updated. Its QR link stays the same.');
    }

    public function destroy(Request $request, Menu $menu)
    {
        $restaurant = $request->user()->restaurant;
        abort_unless($menu->restaurant_id === $restaurant->id, 403);

        \Illuminate\Support\Facades\DB::transaction(function () use ($restaurant, $menu) {
            // Serialize deletion/default changes so concurrent requests cannot remove the last menu.
            \App\Models\Restaurant::whereKey($restaurant->id)->lockForUpdate()->firstOrFail();
            $target = $restaurant->menus()->lockForUpdate()->findOrFail($menu->id);
            $replacement = $restaurant->menus()->whereKeyNot($target->id)
                ->reorder()->orderByDesc('is_active')->orderBy('id')->lockForUpdate()->first();
            if (!$replacement) throw \Illuminate\Validation\ValidationException::withMessages([
                'menu'=>'Keep at least one menu. You can rename or hide your last menu.',
            ]);

            if (in_array($target->id, $restaurant->fresh()->settings['qr_menu_links'] ?? [])) {
                throw \Illuminate\Validation\ValidationException::withMessages(['menu'=>'Link this menu’s QR cards to another menu before deleting it.']);
            }
            if ($target->is_default) {
                $settings = $restaurant->fresh()->settings ?? [];
                $settings = array_merge($settings, ['menu_sections'=>[], 'menu_price_note'=>''], $replacement->content_settings ?? []);
                $sharedDesign = $replacement->qr_design;
                if ($restaurant->isMenuOnly() && $sharedDesign !== null) {
                    $settings['qr_sticker']['designs']['table'] = $sharedDesign;
                    $sharedDesign = null;
                }
                $restaurant->update(['settings'=>$settings]);
                $replacement->update(['is_default'=>true, 'content_settings'=>null, 'qr_design'=>$sharedDesign]);
            }
            // Category deletion cascades to its menu items. Historical order items remain intact.
            $target->categories()->delete();
            $target->delete();
        });

        PublicMenuCache::bump($restaurant->fresh());
        \App\Support\QrSetupPackStore::invalidate((int) $restaurant->id);
        return redirect()->route('restaurant.menus.index')->with('success', 'Menu deleted with its categories and items. Other menus and past orders were kept.');
    }
}
