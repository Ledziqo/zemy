<?php
$app = require __DIR__.'/e2e-bootstrap.php';
config(['database.connections.sqlite.database'=>':memory:','session.driver'=>'array']);
Illuminate\Support\Facades\DB::purge('sqlite');
if (Illuminate\Support\Facades\DB::connection()->getDatabaseName()!==':memory:') throw new RuntimeException('Not isolated');
foreach (['0001_01_01_000000_create_users_table','2026_06_01_000000_create_zemtab_tables','2026_06_03_000000_add_dashboard_access_to_restaurants','2026_12_02_000000_create_guest_reviews_table','2026_12_02_010000_add_hotel_feedback_to_guest_reviews','2026_12_02_020000_add_review_form_snapshot','2026_12_02_030000_create_menus'] as $f) (require __DIR__.'/../database/migrations/'.$f.'.php')->up();
use App\Models\Restaurant;
use App\Models\GuestReview;
use Illuminate\Http\Request;
$checks=0;
function reviewCheck($ok,$message) { global $checks; if (!$ok) throw new RuntimeException($message);$checks++; }
$session=app('session')->driver();$session->start();
view()->share('errors',new Illuminate\Support\ViewErrorBag());
$r=Restaurant::create(['name'=>'Review Test','slug'=>'review-test','is_active'=>true,'settings'=>['reviews_enabled'=>true,'qr_background_required'=>false,'service_mode'=>'menu_only']]);
$other=Restaurant::create(['name'=>'Other','slug'=>'other','is_active'=>true]);
$user=new App\Models\User(['role'=>'restaurant_owner','name'=>'Owner']);$user->setRelation('restaurant',$r);
Illuminate\Support\Facades\Auth::setUser($user);$session->put('staff_profile_role','owner_manager');
function reviewRequest($data=[], $method='GET') { global $session,$user; $q=Request::create('/restaurant/tables?card=review',$method,$data);$q->setLaravelSession($session);$q->setUserResolver(fn()=>$user);app()->instance('request',$q);return $q; }
$controller=new App\Http\Controllers\ReviewController;
reviewRequest();$html=$controller->show($r->slug)->getContent();reviewCheck(str_contains($html,'How was your experience?'),'guest form renders');
foreach([0,6,'bad'] as $rating) { try {$controller->store(reviewRequest(['rating'=>$rating],'POST'),$r->slug);throw new RuntimeException('Invalid rating accepted');} catch(Illuminate\Validation\ValidationException $e){$checks++;} }
$controller->store(reviewRequest(['rating'=>4,'comment'=>'<script>alert(1)</script>'],'POST'),$r->slug);
reviewCheck(GuestReview::count()===1,'valid review stored once');
GuestReview::create(['restaurant_id'=>$other->id,'rating'=>1,'comment'=>'OTHER VENUE SECRET']);
$html=$controller->index(reviewRequest())->render();reviewCheck(!str_contains($html,'OTHER VENUE SECRET'),'tenant isolation');reviewCheck(str_contains($html,'&lt;script&gt;'),'review escaped');
$tableController=new App\Http\Controllers\Restaurant\TableController;
$q=reviewRequest();$html=$tableController->index($q)->render();reviewCheck(str_contains($html,'Share Your Experience'),'studio review headline');reviewCheck(str_contains($html,'Scan to leave a review'),'review prompt');reviewCheck(!str_contains($html,'Room 204</p>'),'no room label');
foreach(['portrait','landscape'] as $orientation) {$q=reviewRequest();$q->query->set('print','review-card');$q->query->set('orientation',$orientation);$q->query->set('size','small');$html=$tableController->index($q)->render();reviewCheck(str_contains($html,'Share Your Experience'),'print '.$orientation);}
$q=reviewRequest();$data=$tableController->index($q)->getData();$sticker=$data['sticker'];$sticker['design_type']='review';$sticker['scan_text']='PLEASE REVIEW';$sticker['hint_text']='Tell us about your stay';$q=reviewRequest($sticker,'PATCH');$tableController->saveDesign($q);$r->refresh();reviewCheck(($r->settings['qr_sticker']['designs']['review']['orientations']['portrait']['review_scan_text']??null)==='PLEASE REVIEW','review design persists separately');
reviewCheck(($r->settings['qr_sticker']['designs']['review']['orientations']['portrait']['hint_text']??null)==='Tell us about your stay','supporting text persists');
$r->update(['settings'=>array_merge($r->settings??[],['information_board_enabled'=>true])]);
foreach ([['review'],['menu','review'],['menu','information','review']] as $purposes) {
 $q=reviewRequest();$q->query->set('print','shared-cards');$q->query->set('print_cards',$purposes);$q->query->set('review_orientation','landscape');$q->query->set('review_size','small');
 $html=$tableController->index($q)->render();
 reviewCheck(substr_count($html,'<div class="print-card">')===count($purposes),'shared print includes selected cards');
 reviewCheck(str_contains($html,'Share Your Experience'),'shared print uses requested landscape review design');
}
$r->update(['settings'=>array_merge($r->settings??[],['review_form'=>'hotel'])]);
$session->forget('review_sent');reviewRequest();$html=$controller->show($r->slug)->getContent();
reviewCheck(str_contains($html,'Rate our services') && str_contains($html,'Laundry service'),'hotel questions rendered');
reviewCheck(str_contains($html,'About your stay') && !preg_match('/name="guest_name"[^>]*required/',$html),'identity optional');
$controller->store(reviewRequest(['rating'=>5,'scores'=>['food'=>4,'laundry'=>null]],'POST'),$r->slug);
$feedback=GuestReview::latest('id')->first();reviewCheck($feedback->guest_details===null,'anonymous feedback accepted');reviewCheck($feedback->scores===['food'=>4],'N/A excluded from scores');
$controller->store(reviewRequest(['rating'=>4,'guest_name'=>'<script>guest</script>','guest_email'=>'guest@example.com','room_number'=>'204','period_of_stay'=>'December 1-3','scores'=>['internet'=>3]],'POST'),$r->slug);
$feedback=GuestReview::latest('id')->first();reviewCheck($feedback->guest_details['room_number']==='204','optional stay details stored');
$html=$controller->index(reviewRequest())->render();reviewCheck(str_contains($html,'&lt;script&gt;guest&lt;/script&gt;'),'guest details escaped');reviewCheck(str_contains($html,'Other services') && str_contains($html,'service ratings'),'department summaries render');
foreach([['rating'=>5,'scores'=>['food'=>6]],['rating'=>5,'scores'=>['unknown'=>3]],['rating'=>5,'guest_email'=>'invalid']] as $invalid) {try {$controller->store(reviewRequest($invalid,'POST'),$r->slug);throw new RuntimeException('Invalid hotel feedback accepted');}catch(Illuminate\Validation\ValidationException $e){$checks++;}}
$importer=new App\Http\Controllers\Admin\ReviewImportController;
function reviewImportRequest($venue,$form){
 global $session,$user;
 $file=tempnam(sys_get_temp_dir(),'review-import-');file_put_contents($file,json_encode($form));
 $q=Request::create('/admin/review-import','POST',['restaurant_id'=>$venue->id],[],['review_package'=>new Illuminate\Http\UploadedFile($file,'review.json','application/json',null,true)]);
 $q->setLaravelSession($session);$q->setUserResolver(fn()=>$user);app()->instance('request',$q);
 return [$q,$file];
}
$form=json_decode(file_get_contents(__DIR__.'/../resources/review-forms/nazra-review-form.json'),true);
[$q,$file]=reviewImportRequest($r,$form);try{$importer->store($q);}finally{unlink($file);}$r->refresh();
reviewCheck(($r->settings['review_form_schema']['title']??null)==='How was your stay?','import stores venue form');
reviewCheck(empty($other->fresh()->settings['review_form_schema']),'import isolated to chosen venue');
$session->forget('review_sent');reviewRequest();$html=$controller->show($r->slug)->getContent();reviewCheck(str_contains($html,'How was your stay?') && str_contains($html,'Cleanliness of the room'),'imported form renders');
$count=GuestReview::count();$controller->store(reviewRequest(['rating'=>5,'scores'=>['reservation'=>4]],'POST'),$r->slug);$originalReview=GuestReview::latest('id')->first();reviewCheck($originalReview->form_schema['title']==='How was your stay?','response retains form snapshot');
$newForm=['format'=>'zemtab-review','version'=>1,'title'=>'Cafe feedback','guest_fields'=>[], 'sections'=>[['title'=>'Cafe','questions'=>[['id'=>'coffee_quality','label'=>'Coffee quality']]]]];
[$q,$file]=reviewImportRequest($r,$newForm);try{$importer->store($q);}finally{unlink($file);}$r->refresh();
reviewCheck(GuestReview::count()===$count+1,'reimport preserves responses');reviewCheck($originalReview->fresh()->form_schema['title']==='How was your stay?','old labels survive replacement');
$session->forget('review_sent');reviewRequest();$html=$controller->show($r->slug)->getContent();reviewCheck(str_contains($html,'Coffee quality')&&!str_contains($html,'name="guest_email"'),'custom questions and optional fields apply');
try{$controller->store(reviewRequest(['rating'=>5,'scores'=>['reservation'=>3]],'POST'),$r->slug);throw new RuntimeException('Old form scores accepted');}catch(Illuminate\Validation\ValidationException $e){$checks++;}
$controller->store(reviewRequest(['rating'=>5,'guest_name'=>'ignore me','scores'=>['coffee_quality'=>5]],'POST'),$r->slug);reviewCheck(GuestReview::latest('id')->first()->guest_details===null,'unconfigured identity fields ignored');
$bad=$newForm;$bad['sections'][0]['questions'][]=['id'=>'coffee_quality','label'=>'Duplicate'];
[$q,$file]=reviewImportRequest($r,$bad);try{try{$importer->store($q);throw new RuntimeException('Duplicate question accepted');}catch(Illuminate\Validation\ValidationException $e){$checks++;}}finally{unlink($file);}
reviewCheck($r->fresh()->settings['review_form_schema']===$newForm,'invalid import leaves previous form intact');
$r->update(['settings'=>['reviews_enabled'=>false]]);
foreach(['show','store'] as $method){try{if($method==='show')$controller->show($r->slug);else $controller->store(reviewRequest(['rating'=>5],'POST'),$r->slug);throw new RuntimeException('Disabled reviews accessible');}catch(Symfony\Component\HttpKernel\Exception\HttpException $e){reviewCheck($e->getStatusCode()===404,'disabled '.$method);}}
try{$tableController->index(reviewRequest());throw new RuntimeException('disabled studio accessible');}catch(Symfony\Component\HttpKernel\Exception\HttpException $e){reviewCheck($e->getStatusCode()===403,'disabled studio');}
echo "Passed {$checks} review checks.\n";
