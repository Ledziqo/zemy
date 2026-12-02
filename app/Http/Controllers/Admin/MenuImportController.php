<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Support\MenuPackageImporter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class MenuImportController extends Controller
{
    public function store(Request $request, MenuPackageImporter $importer)
    {
        // Existing route remains usable while a deployment has its old route cache.
        if ($request->input('import_type') === 'information') {
            return app(InformationImportController::class)->store($request);
        }
        $data = $request->validate([
            'restaurant_id' => ['required', 'integer', Rule::exists('restaurants', 'id')],
            'menu_id' => ['required', 'integer', Rule::exists('menus', 'id')->where('restaurant_id', $request->input('restaurant_id'))],
            'menu_package' => ['required', 'file', 'max:524288', 'extensions:zip'],
        ]);

        $restaurant = Restaurant::findOrFail($data['restaurant_id']);
        $menu = $restaurant->menus()->findOrFail($data['menu_id']);

        try {
            $result = $importer->import($restaurant, $request->file('menu_package'), $menu);

            return back()->with('menu_import_output', "Imported {$result['items']} menu items in {$result['categories']} categories into {$menu->name} for {$restaurant->name}. Other menus were preserved.");
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('menu_import_output', 'Menu import failed: '.$exception->getMessage());
        }
    }
}
