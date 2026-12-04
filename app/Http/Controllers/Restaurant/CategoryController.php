<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Menu;
use App\Support\PublicMenuCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CategoryController extends Controller
{
    private function restaurant(Request $request) { return $request->user()->restaurant; }

    public function index(Request $request)
    {
        $restaurant = $this->restaurant($request);
        $selectedMenu = \App\Models\Menu::selected($request, $restaurant);
        return view('restaurant.categories.index', ['restaurant' => $restaurant, 'selectedMenu'=>$selectedMenu, 'categories' => $selectedMenu->categories()->orderBy('id')->paginate(50)->withQueryString()]);
    }

    public function store(Request $request)
    {
        $restaurant = $this->restaurant($request);
        $menu = \App\Models\Menu::selected($request, $restaurant);
        $data = $this->validated($request);
        DB::transaction(function () use ($restaurant, $menu, $data) {
            Menu::whereKey($menu->id)->lockForUpdate()->firstOrFail();
            $position = $data['sort_order'] ?? null;
            unset($data['sort_order']);
            $category = $restaurant->categories()->create($data + ['menu_id' => $menu->id]);
            $this->placeCategory($menu, $category, $position);
        });
        PublicMenuCache::bump($restaurant);
        return back()->with('success', 'Category added.');
    }

    public function update(Request $request, Category $category)
    {
        abort_unless($category->restaurant_id === $this->restaurant($request)->id, 403);
        $data = $this->validated($request);
        DB::transaction(function () use ($category, $data) {
            $menu = $category->menu()->lockForUpdate()->firstOrFail();
            $position = $data['sort_order'] ?? null;
            unset($data['sort_order']);
            $category->update($data);
            if ($position !== null) {
                $this->placeCategory($menu, $category, $position);
            }
        });
        PublicMenuCache::bump($this->restaurant($request));
        return back()->with('success', 'Category updated.');
    }

    public function destroy(Request $request, Category $category)
    {
        abort_unless($category->restaurant_id === $this->restaurant($request)->id, 403);
        $category->delete();
        PublicMenuCache::bump($this->restaurant($request));
        return back()->with('success', 'Category deleted.');
    }

    private function placeCategory(Menu $menu, Category $category, ?int $position): void
    {
        $categories = $menu->categories()->whereKeyNot($category->id)->orderBy('id')->get();
        $index = $position === null ? $categories->count() : min($position - 1, $categories->count());
        $categories->splice($index, 0, [$category]);
        foreach ($categories as $index => $item) {
            if ((int) $item->sort_order !== $index + 1) {
                $item->update(['sort_order' => $index + 1]);
            }
        }
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
