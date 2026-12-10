<?php
// Isolated SQLite memory database and dedicated cache; never uses production data.
$app = require __DIR__.'/e2e-bootstrap.php';
use App\Models\Restaurant;
use App\Models\Menu;
use App\Support\PublicMenuCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Schema\Blueprint;
config(['database.connections.sqlite.database'=>':memory:', 'cache.stores.file.path'=>sys_get_temp_dir().'/zemtab-menu-cache-'.getmypid()]);
DB::purge('sqlite');
foreach (['restaurants','menus','categories','menu_items','restaurant_tables'] as $table) {
    Schema::create($table, function (Blueprint $t) use ($table) {
        $t->id(); $t->timestamps();
        if ($table === 'restaurants') { $t->string('name'); $t->string('slug'); $t->boolean('is_active'); $t->text('settings')->nullable(); }
        else { $t->integer('restaurant_id'); $t->string('name')->nullable(); $t->boolean('is_active')->default(true); $t->integer('sort_order')->default(0); }
        if ($table === 'menus') { $t->string('public_id'); $t->boolean('is_default'); $t->text('content_settings')->nullable(); }
        if ($table === 'categories') $t->integer('menu_id')->nullable();
        if ($table === 'menu_items') { $t->integer('category_id'); $t->decimal('price'); $t->boolean('is_available')->default(true); }
        if ($table === 'restaurant_tables') $t->string('table_number');
    });
}
$restaurant = Restaurant::forceCreate(['name'=>'Cache test','slug'=>'cache-test','is_active'=>true,'settings'=>[]]);
$menu = $restaurant->menus()->create(['name'=>'Main','is_default'=>true,'is_active'=>true]);
$category = $restaurant->categories()->create(['name'=>'Food','menu_id'=>$menu->id,'is_active'=>true]);
$item = $category->menuItems()->create(['restaurant_id'=>$restaurant->id,'name'=>'Dish','price'=>100,'is_available'=>true]);
$controller = new App\Http\Controllers\MenuController;
$method = new ReflectionMethod($controller, 'cachedRestaurant');
try {
    $first = $method->invoke($controller, 'cache-test');
    DB::enableQueryLog(); DB::flushQueryLog();
    $hit = $method->invoke($controller, 'cache-test');
    Menu::defaultFor($hit);
    if (count(DB::getQueryLog()) !== 0) throw new RuntimeException('Cache hit queried database');
    $item->update(['price'=>250,'is_available'=>false]);
    PublicMenuCache::bump($restaurant);
    $fresh = $method->invoke($controller, 'cache-test');
    $freshItem = $fresh->categories->first()->menuItems->first();
    if ((float)$freshItem->price !== 250.0 || $freshItem->is_available) throw new RuntimeException('Invalidation returned stale item');
    try { $method->invoke($controller, 'another-tenant'); throw new RuntimeException('Tenant leaked'); }
    catch (Illuminate\Database\Eloquent\ModelNotFoundException $expected) {}
    $restaurant->update(['is_active'=>false]); PublicMenuCache::bump($restaurant);
    try { $method->invoke($controller, 'cache-test'); throw new RuntimeException('Inactive venue accessible'); }
    catch (Illuminate\Database\Eloquent\ModelNotFoundException $expected) {}
    echo "PASS: zero-query warm payload, menu lookup, edit invalidation, tenant separation and inactive venue checks.\n";
} finally { Cache::store('file')->flush(); }
