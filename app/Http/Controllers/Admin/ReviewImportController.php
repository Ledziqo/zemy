<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class ReviewImportController extends Controller
{
 public function store(Request $request) {
  $data=$request->validate(['restaurant_id'=>['required','integer',Rule::exists('restaurants','id')], 'review_package'=>['required','file','max:512','extensions:json']]);
  try {$form=json_decode(file_get_contents($request->file('review_package')->getRealPath()),true,32,JSON_THROW_ON_ERROR);}
  catch(\JsonException $e){throw ValidationException::withMessages(['review_package'=>'Upload a valid review-form JSON file.']);}
  if(!is_array($form))throw ValidationException::withMessages(['review_package'=>'Invalid review form.']);
  $validator=Validator::make($form,[
   'format'=>['required',Rule::in(['zemtab-review'])], 'version'=>['required','integer',Rule::in([1])],
   'title'=>['required','string','max:120'],
   'hide_venue_name_with_logo'=>['sometimes','boolean'],
   'tagline'=>['sometimes','string','max:120'], 'introduction'=>['sometimes','string','max:1500'],
   'guest_fields'=>['present','array','max:7'], 'guest_fields.*'=>['string','distinct',Rule::in(['guest_name','guest_email','room_number','period_of_stay','nationality','check_in_date','check_out_date'])],
   'sections'=>['required','array','min:1','max:20'], 'sections.*'=>['array:title,questions'],
   'sections.*.title'=>['required','string','max:80','distinct'],
   'sections.*.questions'=>['required','array','min:1','max:30'], 'sections.*.questions.*'=>['array:id,label'],
   'sections.*.questions.*.id'=>['required','string','regex:/^[a-z][a-z0-9_]{0,49}$/'],
   'sections.*.questions.*.label'=>['required','string','max:150'],
  ]);
  if($validator->fails())throw ValidationException::withMessages(['review_package'=>$validator->errors()->first()]);
  $form=$validator->validated();$ids=[];
  foreach($form['sections'] as $section)foreach($section['questions'] as $question)$ids[]=$question['id'];
  if(count($ids)>100 || count($ids)!==count(array_unique($ids)))throw ValidationException::withMessages(['review_package'=>'Use at most 100 questions, each with a unique ID.']);
  DB::transaction(function()use($data,$form){
   $restaurant=Restaurant::whereKey($data['restaurant_id'])->lockForUpdate()->firstOrFail();
   $settings=$restaurant->settings??[];$settings['review_form_schema']=$form;unset($settings['review_form']);
   $restaurant->update(['settings'=>$settings]);
  });
  return back()->with('review_import_output','Review form replaced. Existing responses and QR links are preserved. Review cards must be enabled for guests to open it.');
 }
}
