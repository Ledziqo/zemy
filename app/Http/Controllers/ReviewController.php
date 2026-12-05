<?php
namespace App\Http\Controllers;
use App\Models\Restaurant;
use App\Models\GuestReview;
use Illuminate\Http\Request;
class ReviewController extends Controller {
 private function venue(string $slug): Restaurant {
  $restaurant=Restaurant::where('slug',$slug)->where('is_active',true)->firstOrFail();
  abort_unless($restaurant->reviewsEnabled(),404);
  abort_unless($restaurant->serviceAccessAllowed($restaurant->latestSubscription()),403);
  return $restaurant;
 }
 public function show(string $restaurant_slug) {
  return response()->view('menu.review',['restaurant'=>$this->venue($restaurant_slug)])->header('Cache-Control','no-store');
 }
 public function store(Request $request,string $restaurant_slug) {
  $restaurant=$this->venue($restaurant_slug);
  $rules=['rating'=>['required','integer','between:1,5'],'comment'=>['nullable','string','max:2000'],'website'=>['nullable','string','max:0']];
  if ($restaurant->hotelFeedbackEnabled()) {
   $rules['scores']=['nullable','array:'.implode(',',\App\Support\HotelFeedback::keysFor($restaurant->settings['review_form_schema']??null))];
   foreach (\App\Support\HotelFeedback::keysFor($restaurant->settings['review_form_schema']??null) as $key) $rules['scores.'.$key]=['nullable','integer','between:1,5'];
   $rules['guest_name']=['nullable','string','max:120'];
   $rules['guest_email']=['nullable','email:rfc','max:254'];
   $rules['room_number']=['nullable','string','max:30'];
   $rules['period_of_stay']=['nullable','string','max:100'];
   $rules['nationality']=['nullable','string','max:100'];
   $rules['check_in_date']=['nullable','date_format:Y-m-d'];
   $rules['check_out_date']=['nullable','date_format:Y-m-d'];
  }
  foreach(['guest_name','guest_email','room_number','period_of_stay','nationality','check_in_date','check_out_date'] as $key) if(!$restaurant->hotelFeedbackEnabled() || !in_array($key,$restaurant->reviewGuestFields(),true))unset($rules[$key]);
  $data=$request->validate($rules);
  $details=array_filter(array_intersect_key($data,array_flip(['guest_name','guest_email','room_number','period_of_stay','nationality','check_in_date','check_out_date'])),fn($value)=>$value!==null && $value!=='');
  $scores=array_filter($data['scores']??[],fn($value)=>$value!==null && $value!=='');
  GuestReview::create(['restaurant_id'=>$restaurant->id,'rating'=>$data['rating'],'comment'=>$data['comment']??null,
   'form_schema'=>$restaurant->hotelFeedbackEnabled()?($restaurant->settings['review_form_schema']??null):null,
   'scores'=>$restaurant->hotelFeedbackEnabled()?array_map('intval',$scores):null,
   'guest_details'=>$restaurant->hotelFeedbackEnabled()&&$details!==[]?$details:null]);
  return redirect()->route('reviews.show',[$restaurant->slug],303)->with('review_sent',true);
 }
 public function index(Request $request) {
  $restaurant=$request->user()->restaurant; abort_unless($restaurant->reviewsEnabled(),404);
  $query=GuestReview::where('restaurant_id',$restaurant->id);
  $departments=[];
  (clone $query)->whereNotNull('scores')->select(['id','scores','form_schema'])->chunkById(200,function($rows) use (&$departments) {
   foreach($rows as $row) foreach(\App\Support\HotelFeedback::groups($row->form_schema) as $group=>$questions) foreach($questions as $key=>$label) {
    $score=$row->scores[$key]??null;
    if($score>=1 && $score<=5) { $departments[$group]['sum']=($departments[$group]['sum']??0)+$score; $departments[$group]['count']=($departments[$group]['count']??0)+1; }
   }
  });
  return view('restaurant.reviews.index',['departments'=>$departments,'restaurant'=>$restaurant,'average'=>(clone $query)->avg('rating'),'total'=>(clone $query)->count(),'reviews'=>$query->latest()->latest('id')->paginate(20)]);
 }
}
