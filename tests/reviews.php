<?php
$app = require __DIR__.'/e2e-bootstrap.php';
config(['database.connections.sqlite.database'=>':memory:','session.driver'=>'array']);
Illuminate\Support\Facades\DB::purge('sqlite');
if (Illuminate\Support\Facades\DB::connection()->getDatabaseName()!==':memory:') throw new RuntimeException('Not isolated');
foreach (['0001_01_01_000000_create_users_table','2026_06_01_000000_create_zemtab_tables','2026_06_03_000000_add_dashboard_access_to_restaurants','2026_12_02_000000_create_guest_reviews_table','2026_12_02_010000_add_hotel_feedback_to_guest_reviews'] as $f) (require __DIR__.'/../database/migrations/'.$f.'.php')->up();
use App\Models\Restaurant;
use App\Models\GuestReview;
use Illuminate\Http\Request;
$checks=0;
function reviewCheck($ok,$message) { global $checks; if (!$ok) throw new RuntimeException($message);$checks++; }
$session=app('session')->driver();$session->start();
view()->share('errors',new Illuminate\Support\ViewErrorBag());
$r=Restaurant::create(['name'=>'Review Test','slug'=>'review-test','is_active'=>true,'settings'=>['reviews_enabled'=>true,'service_mode'=>'menu_only']]);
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
$q=reviewRequest();$html=$tableController->index($q)->render();reviewCheck(str_contains($html,'SCAN TO REVIEW'),'studio review headline');reviewCheck(str_contains($html,'How was your experience?'),'review prompt');reviewCheck(!str_contains($html,'Room 204</p>'),'no room label');
foreach(['portrait','landscape'] as $orientation) {$q=reviewRequest();$q->query->set('print','review-card');$q->query->set('orientation',$orientation);$q->query->set('size','small');$html=$tableController->index($q)->render();reviewCheck(str_contains($html,'SCAN TO REVIEW'),'print '.$orientation);}
$q=reviewRequest();$data=$tableController->index($q)->getData();$sticker=$data['sticker'];$sticker['design_type']='review';$sticker['scan_text']='PLEASE REVIEW';$sticker['hint_text']='Tell us about your stay';$q=reviewRequest($sticker,'PATCH');$tableController->saveDesign($q);$r->refresh();reviewCheck(($r->settings['qr_sticker']['designs']['review']['orientations']['portrait']['review_scan_text']??null)==='PLEASE REVIEW','review design persists separately');
reviewCheck(($r->settings['qr_sticker']['designs']['review']['orientations']['portrait']['hint_text']??null)==='Tell us about your stay','supporting text persists');
$r->update(['settings'=>array_merge($r->settings??[],['information_board_enabled'=>true])]);
foreach ([['review'],['menu','review'],['menu','information','review']] as $purposes) {
 $q=reviewRequest();$q->query->set('print','shared-cards');$q->query->set('print_cards',$purposes);$q->query->set('review_orientation','landscape');$q->query->set('review_size','small');
 $html=$tableController->index($q)->render();
 reviewCheck(substr_count($html,'<div class="print-card">')===count($purposes),'shared print includes selected cards');
 reviewCheck(str_contains($html,'SCAN TO REVIEW'),'shared print uses requested landscape review design');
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
$r->update(['settings'=>['reviews_enabled'=>false]]);
foreach(['show','store'] as $method){try{if($method==='show')$controller->show($r->slug);else $controller->store(reviewRequest(['rating'=>5],'POST'),$r->slug);throw new RuntimeException('Disabled reviews accessible');}catch(Symfony\Component\HttpKernel\Exception\HttpException $e){reviewCheck($e->getStatusCode()===404,'disabled '.$method);}}
try{$tableController->index(reviewRequest());throw new RuntimeException('disabled studio accessible');}catch(Symfony\Component\HttpKernel\Exception\HttpException $e){reviewCheck($e->getStatusCode()===403,'disabled studio');}
echo "Passed {$checks} review checks.\n";
