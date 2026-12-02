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
  $data=$request->validate(['rating'=>['required','integer','between:1,5'],'comment'=>['nullable','string','max:2000'],'website'=>['nullable','string','max:0']]);
  GuestReview::create(['restaurant_id'=>$restaurant->id,'rating'=>$data['rating'],'comment'=>$data['comment']??null]);
  return redirect()->route('reviews.show',[$restaurant->slug],303)->with('review_sent',true);
 }
 public function index(Request $request) {
  $restaurant=$request->user()->restaurant; abort_unless($restaurant->reviewsEnabled(),404);
  $query=GuestReview::where('restaurant_id',$restaurant->id);
  return view('restaurant.reviews.index',['restaurant'=>$restaurant,'average'=>(clone $query)->avg('rating'),'total'=>(clone $query)->count(),'reviews'=>$query->latest()->latest('id')->paginate(20)]);
 }
}
