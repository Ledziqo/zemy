<?php
$app = require __DIR__.'/e2e-bootstrap.php';
config(['database.connections.sqlite.database'=>':memory:', 'session.driver'=>'array']);
Illuminate\Support\Facades\DB::purge('sqlite');
foreach (['0001_01_01_000000_create_users_table','2026_06_01_000000_create_zemtab_tables','2026_06_03_000000_add_dashboard_access_to_restaurants'] as $f) (require __DIR__.'/../database/migrations/'.$f.'.php')->up();
use App\Models\Restaurant;
use App\Models\Menu;
use App\Models\Category;
use Illuminate\Http\Request;
$checks=0;
function checkMenus($condition,$message) { global $checks; if (!$condition) throw new RuntimeException($message); $checks++; }
$r=Restaurant::create(['name'=>'Local Hotel','slug'=>'local-hotel','is_active'=>true,'settings'=>['qr_background_required'=>false,'service_mode'=>'menu_only','information_board_enabled'=>true,'reviews_enabled'=>true]]);
$legacy=$r->categories()->create(['name'=>'Original dishes','is_active'=>true]);
(require __DIR__.'/../database/migrations/2026_12_02_030000_create_menus.php')->up();
$main=Menu::defaultFor($r);$main->update(['name'=>'All Day']);
checkMenus($legacy->fresh()->menu_id===$main->id,'legacy content adopted');
checkMenus($main->publicUrl()===route('menu.catalog',$r->slug),'original QR preserved');
$other=Restaurant::create(['name'=>'Other','slug'=>'other','is_active'=>true]);$foreign=Menu::defaultFor($other);
$user=new App\Models\User(['role'=>'restaurant_owner','name'=>'Owner']);$user->setRelation('restaurant',$r);
$session=app('session')->driver();$session->start();$session->put('staff_profile_role','owner_manager');
Illuminate\Support\Facades\Auth::setUser($user);view()->share('errors',new Illuminate\Support\ViewErrorBag());
function menuRequest($data=[], $method='GET') { global $user,$session; $q=Request::create('/restaurant/menus',$method,$data);$q->setUserResolver(fn()=>$user);$q->setLaravelSession($session);app()->instance('request',$q);return $q; }
$menus=new App\Http\Controllers\Restaurant\MenuController;
$menus->store(menuRequest(['name'=>'Room Service'],'POST'));
$room=$r->menus()->where('name','Room Service')->firstOrFail();$url=$room->publicUrl();
checkMenus($url!==$main->publicUrl(),'each menu has separate URL');
$menus->update(menuRequest(['name'=>'In-room Dining','is_active'=>1],'PATCH'),$room);
checkMenus($room->fresh()->publicUrl()===$url,'rename keeps QR');
$categoryController=new App\Http\Controllers\Restaurant\CategoryController;
$categoryController->store(menuRequest(['menu_id'=>$room->id,'name'=>'Pasta','is_active'=>1],'POST'));
$category=$room->categories()->firstOrFail();
$r->menuItems()->create(['category_id'=>$category->id,'name'=>'Room-only Pasta','price'=>500,'is_available'=>true]);
$r->menuItems()->create(['category_id'=>$legacy->id,'name'=>'All-day Sandwich','price'=>200,'is_available'=>true]);
$items=new App\Http\Controllers\Restaurant\MenuItemController;
$html=$items->index(menuRequest(['menu_id'=>$room->id]))->render();
checkMenus(str_contains($html,'Room-only Pasta')&&!str_contains($html,'All-day Sandwich'),'items scoped to selected menu');
$public=new App\Http\Controllers\MenuController;
$html=$public->catalog(menuRequest(['menu'=>$room->public_id]),$r->slug)->getContent();
checkMenus(str_contains($html,'Room-only Pasta')&&!str_contains($html,'All-day Sandwich'),'guest QR opens only its menu');
$html=$public->catalog(menuRequest(),$r->slug)->getContent();
checkMenus(str_contains($html,'All-day Sandwich')&&!str_contains($html,'Room-only Pasta'),'old QR shows original menu');
foreach ([fn()=> $items->index(menuRequest(['menu_id'=>$foreign->id])), fn()=> $menus->update(menuRequest(['name'=>'Hack','is_active'=>1],'PATCH'),$foreign), fn()=> $public->catalog(menuRequest(['menu'=>$foreign->public_id]),$r->slug)] as $attempt) {
    try {$attempt();throw new RuntimeException('cross-tenant access allowed');} catch (Illuminate\Database\Eloquent\ModelNotFoundException|Symfony\Component\HttpKernel\Exception\HttpException $e) {$checks++;}
}
$qr=new App\Http\Controllers\Restaurant\TableController;
$data=$qr->index(menuRequest(['menu_id'=>$room->id]))->getData();$sticker=$data['sticker'];
checkMenus($sticker['menu_name']==='In-room Dining' && $sticker['menu_url']===$url,'QR studio uses selected menu identity');
$oldDesign=$r->settings['qr_sticker']??null;
$qr->saveDesign(menuRequest($sticker+['menu_id'=>$room->id,'design_type'=>'table'],'PATCH'));
checkMenus($room->fresh()->qr_design!==null,'menu-specific design saved');
checkMenus(($r->fresh()->settings['qr_sticker']['designs']['table']??null)===null,'other menu design unchanged');
$sticker['scan_text']='SCAN TO ORDER';
$qr->saveDesign(menuRequest($sticker+['menu_id'=>$room->id,'design_type'=>'table'],'PATCH'));
$r->refresh();$user->setRelation('restaurant',$r);
$data=$qr->index(menuRequest(['menu_id'=>$room->id]))->getData();
checkMenus($data['sticker']['scan_text']==='SCAN TO ORDER','explicit headline survives reopening without automatic replacement');
$html=$qr->index(menuRequest(['menu_id'=>$room->id]))->render();
checkMenus(str_contains($html,'All Day</option>')&&str_contains($html,'In-room Dining</option>'),'picker lists individual menus');
checkMenus(str_contains($html,'Card headline')&&substr_count($html,'name="scan_text"')===1,'one visible headline editor');
$html=$qr->index(menuRequest(['print'=>'shared-cards','print_cards'=>['menu_'.$room->id]]))->render();
checkMenus(str_contains($html,'SCAN TO ORDER'),'printed card preserves customized headline');
$sticker['kicker_text']=null;
$qr->saveDesign(menuRequest($sticker+['menu_id'=>$room->id,'design_type'=>'table'],'PATCH'));
$data=$qr->index(menuRequest(['menu_id'=>$room->id]))->getData();
checkMenus($data['sticker']['kicker_text']==='','blank small text survives reopening without falling back to menu name');
$html=$qr->index(menuRequest(['print'=>'shared-cards','print_cards'=>['menu_'.$room->id]]))->render();
checkMenus(!str_contains($html,'>In-room Dining</span>'),'blank small text stays hidden on printed card');
$r->refresh();$user->setRelation('restaurant',$r);
$html=$qr->index(menuRequest(['print'=>'shared-cards','print_cards'=>['menu_'.$main->id,'menu_'.$room->id,'information','review'],'print_options'=>['menu_'.$room->id=>['orientation'=>$sticker['orientation'],'size'=>'small','copies'=>2]]]))->render();
checkMenus(substr_count($html,'<div class="print-card">')===5,'mixed setup pack respects copies');
checkMenus(str_contains($html,'SCAN TO ORDER')&&str_contains($html,'Share Your Experience'),'printed menus and review included');
try {$qr->index(menuRequest(['print'=>'shared-cards','print_cards'=>['menu_'.$foreign->id]]));throw new RuntimeException('foreign print allowed');} catch (Illuminate\Database\Eloquent\ModelNotFoundException $e) {$checks++;}
$room->update(['is_active'=>false]);
try {$public->catalog(menuRequest(['menu'=>$room->public_id]),$r->slug);throw new RuntimeException('hidden menu public');} catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {checkMenus($e->getStatusCode()===404,'unavailable menu returns 404');}
$packagePath=storage_path('app/multiple-menu-test.zip');
$zip=new ZipArchive();$zip->open($packagePath,ZipArchive::CREATE|ZipArchive::OVERWRITE);
$zip->addFromString('menu.json',json_encode(['format'=>'zemtab-menu','version'=>1,'photo_mode'=>'text_only','price_note'=>'Room prices','categories'=>[['name'=>'New room dishes','items'=>[['name'=>'Imported room item','price'=>900]]]]]));$zip->close();
$importer=new App\Support\MenuPackageImporter;
$importer->import($r,new Illuminate\Http\UploadedFile($packagePath,'menu.zip','application/zip',null,true),$room);
checkMenus($main->categories()->whereKey($legacy->id)->exists(),'import preserves other menu categories');
checkMenus($r->menuItems()->where('name','All-day Sandwich')->exists(),'import preserves other menu items');
checkMenus(!$r->menuItems()->where('name','Room-only Pasta')->exists()&&$r->menuItems()->where('name','Imported room item')->exists(),'import replaces chosen menu only');
checkMenus(($room->fresh()->content_settings['menu_price_note']??null)==='Room prices'&&empty($r->fresh()->settings['menu_price_note']),'import settings scoped to target menu');
$adminImport=new App\Http\Controllers\Admin\MenuImportController;
foreach ([null,$foreign->id] as $invalidMenu) {
    $q=menuRequest(['restaurant_id'=>$r->id,'menu_id'=>$invalidMenu],'POST');
    $q->files->set('menu_package',new Illuminate\Http\UploadedFile($packagePath,'menu.zip','application/zip',null,true));
    try {$adminImport->store($q,$importer);throw new RuntimeException('Missing or foreign target menu accepted');}
    catch (Illuminate\Validation\ValidationException $e) {checkMenus(isset($e->errors()['menu_id']),'admin requires a menu belonging to selected venue');}
}
$q=menuRequest(['restaurant_id'=>$r->id,'menu_id'=>$room->id],'POST');
$q->files->set('menu_package',new Illuminate\Http\UploadedFile($packagePath,'menu.zip','application/zip',null,true));
$adminImport->store($q,$importer);
checkMenus(str_contains($session->get('menu_import_output',''),'into In-room Dining for Local Hotel'),'admin confirms destination menu and hotel');
checkMenus($r->menuItems()->where('name','All-day Sandwich')->exists(),'admin import preserves other menus');
unlink($packagePath);
$user->setRelation('restaurant',$other);
$fullQr=new App\Http\Controllers\Restaurant\TableController;
$data=$fullQr->index(menuRequest())->getData();
checkMenus(empty($data['sticker']['menu_name'])&&$data['sticker']['scan_text']==='Restaurant Menu','existing ordering cards retain purpose');
$sticker=$data['sticker'];$sticker['accent_color']='#123456';
$response=$fullQr->saveDesign(menuRequest($sticker+['design_type'=>'table'],'PATCH'));
checkMenus(($other->fresh()->settings['qr_sticker']['designs']['table']['orientations']['portrait']['accent_color']??null)==='#123456','existing table editor still saves table design');
checkMenus(!str_contains($response->getTargetUrl(),'menu_id'),'table editor stays on tables page');
$other->refresh();$user->setRelation('restaurant',$other);
$fullQr->saveDesign(menuRequest(['create_named_card'=>1,'card_name'=>'Breakfast','linked_menu'=>$foreign->id],'PATCH'));
$other->refresh();
$key=array_key_first($other->namedQrCards());
$data=$fullQr->index(menuRequest(['card'=>$key]))->getData();
$sticker=$data['sticker'];$sticker['accent_color']='#654321';
$fullQr->saveDesign(menuRequest(['design_type'=>$key]+$sticker,'PATCH'));
$designs=$other->fresh()->settings['qr_sticker']['designs'];
checkMenus($designs['table']['orientations']['portrait']['accent_color']==='#123456','named menu card preserves ordering card design');
checkMenus($designs[$key]['orientations'][$sticker['orientation']]['accent_color']==='#654321','full-service venue has independent named menu card design');
$user->setRelation('restaurant',$r->fresh());
try {$menus->destroy(menuRequest([],'DELETE'),$foreign);throw new RuntimeException('Foreign menu deletion allowed');}
catch(Symfony\Component\HttpKernel\Exception\HttpException $e){checkMenus($e->getStatusCode()===403,'cannot delete another venue menu');}
$deletedUrl=$room->public_id;$deletedCategoryIds=$room->categories()->pluck('id');
$menus->destroy(menuRequest([],'DELETE'),$room);
checkMenus(!Menu::find($room->id)&&!Category::whereIn('id',$deletedCategoryIds)->exists(),'deleting menu removes its categories');
checkMenus(!$r->menuItems()->where('name','Imported room item')->exists()&&$r->menuItems()->where('name','All-day Sandwich')->exists(),'deleting menu removes only its own items');
try {$public->catalog(menuRequest(['menu'=>$deletedUrl]),$r->slug);throw new RuntimeException('Deleted menu still public');}
catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {checkMenus($e->getStatusCode()===404,'unavailable menu returns 404');}
try {$menus->destroy(menuRequest([],'DELETE'),$main);throw new RuntimeException('Last menu deletion allowed');}
catch(Illuminate\Validation\ValidationException $e){checkMenus(isset($e->errors()['menu']),'last menu deletion rejected');}
$replacement=$r->menus()->create(['name'=>'Replacement','is_active'=>true,'content_settings'=>['menu_price_note'=>'New menu prices','menu_sections'=>[]],'qr_design'=>['preferred_orientation'=>'portrait','orientations'=>['portrait'=>['accent_color'=>'#123456']]]]);
$oldReplacementUuid=$replacement->public_id;
$orderId=Illuminate\Support\Facades\DB::table('orders')->insertGetId(['restaurant_id'=>$r->id,'table_number'=>'1']);
$orderItemId=Illuminate\Support\Facades\DB::table('order_items')->insertGetId(['order_id'=>$orderId,'menu_item_id'=>$r->menuItems()->where('name','All-day Sandwich')->value('id'),'item_name'=>'All-day Sandwich','quantity'=>1,'unit_price'=>200,'total_price'=>200]);
$menus->destroy(menuRequest([],'DELETE'),$main);
checkMenus($replacement->fresh()->is_default&&Menu::defaultFor($r)->id===$replacement->id,'deleting main promotes a remaining menu');
checkMenus(($r->fresh()->settings['menu_price_note']??null)==='New menu prices'&&$replacement->fresh()->content_settings===null,'promoted menu content settings retained');
checkMenus(($r->fresh()->settings['qr_sticker']['designs']['table']['orientations']['portrait']['accent_color']??null)==='#123456'&&$replacement->fresh()->qr_design===null,'promoted main design retained and remains editable');
$pastItem=Illuminate\Support\Facades\DB::table('order_items')->find($orderItemId);
checkMenus($pastItem&&$pastItem->menu_item_id===null&&$pastItem->item_name==='All-day Sandwich'&&Illuminate\Support\Facades\DB::table('orders')->where('id',$orderId)->exists(),'past order and item snapshot survive menu deletion');
$html=$public->catalog(menuRequest(['menu'=>$oldReplacementUuid]),$r->slug)->getContent();
checkMenus(str_contains($html,'Replacement'),'promoted menu existing QR still resolves');
echo "Passed {$checks} multiple-menu checks.\n";
