@if(count($restaurant->reviewGuestFields()))
<section class="hotel-guest-details">
<h2>About your stay <span>(optional)</span></h2>
<p>You can leave all of these details blank. If provided, they are shared privately with the hotel along with your feedback.</p>
<div class="hotel-detail-grid">
@php($guestFieldOptions = ['guest_name'=>['Guest name','text',120], 'guest_email'=>['Email address','email',254], 'room_number'=>['Room number','text',30], 'period_of_stay'=>['Period of stay','text',100], 'nationality'=>['Nationality','text',100], 'check_in_date'=>['Check-in date','date',10], 'check_out_date'=>['Check-out date','date',10]])
@foreach($restaurant->reviewGuestFields() as $key)
@continue(!isset($guestFieldOptions[$key]))
@php([$label,$inputType,$limit] = $guestFieldOptions[$key])
@if(in_array($key,$restaurant->reviewGuestFields(),true))
<label for="feedback-{{ $key }}">{{ $label }}<input id="feedback-{{ $key }}" name="{{ $key }}" type="{{ $inputType }}" maxlength="{{ $limit }}" value="{{ old($key) }}" autocomplete="{{ $key==='guest_email'?'email':($key==='guest_name'?'name':'off') }}"></label>
@endif
@endforeach
</div></section>
@endif
<div class="hotel-feedback-intro"><h2>Rate our services</h2><p>5 Excellent · 4 Good · 3 Average · 2 Fair · 1 Poor<br>Choose N/A for services you did not use. These ratings are optional.</p></div>
@foreach(\App\Support\HotelFeedback::groups($restaurant->settings['review_form_schema']??null) as $group=>$questions)
<section class="hotel-feedback-group"><h3>{{ $group }}</h3>
@foreach($questions as $key=>$label)
<fieldset class="hotel-question"><legend>{{ $label }}</legend><div class="hotel-score-options">
@foreach([1=>'Poor',2=>'Fair',3=>'Average',4=>'Good',5=>'Excellent',''=>'Not used'] as $score=>$meaning)
<label><input type="radio" name="scores[{{ $key }}]" value="{{ $score }}" @checked((string)old('scores.'.$key,'')===(string)$score)><span>{{ $score === '' ? 'N/A' : $score }}</span><small>{{ $meaning }}</small></label>
@endforeach
</div></fieldset>
@endforeach
</section>
@endforeach
