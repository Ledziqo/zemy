<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\PublicMenuCache;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    private function restaurant(Request $request) { return $request->user()->restaurant; }

    public function index(Request $request)
    {
        $restaurant = $this->restaurant($request);
        $selectedMenu = \App\Models\Menu::selected($request, $restaurant);
        return view('restaurant.categories.index', ['restaurant' => $restaurant, 'selectedMenu'=>$selectedMenu, 'categories' => $selectedMenu->categories()->paginate(50)->withQueryString()]);
    }

    public function store(Request $request)
    {
        $restaurant = $this->restaurant($request);
        $menu = \App\Models\Menu::selected($request, $restaurant);
        $restaurant->categories()->create($this->validated($request) + ['menu_id'=>$menu->id]);
        PublicMenuCache::bump($restaurant);
        return back()->with('success', 'Category added.');
    }

    public function update(Request $request, Category $category)
    {
        abort_unless($category->restaurant_id === $this->restaurant($request)->id, 403);
        $category->update($this->validated($request));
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

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
