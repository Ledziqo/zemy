@extends('layouts.app', ['title' => $restaurant->name.' | Share your experience', 'robots'=>'noindex, nofollow', 'accentColor'=>$restaurant->primary_color])
@section('content')
@php($venueLogo = \App\Support\ImageOptimizer::qrLogoUrl($restaurant->logo_path))
<main class="review-page"><section class="review-panel">
<header class="review-venue">
@if($venueLogo)<img class="review-venue-logo" src="{{ $venueLogo }}" alt="{{ $restaurant->name }} logo" width="160" height="96">@else<div class="review-venue-initial" aria-hidden="true">{{ mb_substr($restaurant->name,0,1) }}</div>@endif
<p class="review-venue-name">{{ $restaurant->name }}</p>
@if($restaurant->location)<p class="review-venue-location">{{ $restaurant->location }}</p>@endif
</header>
<h1 class="review-heading">How was your experience?</h1>
@if(session('review_sent'))
<div role="status" class="mt-6"><h2 class="text-xl font-bold">Thank you for your feedback!</h2><p class="mt-2 text-neutral-600">Your review has been sent to {{ $restaurant->name }}.</p></div>
@else
<p class="review-intro">We’d love to hear from you. Your feedback is shared privately with the venue. No name or email required.</p>
@if($errors->any())<p role="alert" class="mt-4 text-red-700">{{ $errors->first() }}</p>@endif
<form method="post" action="{{ route('reviews.store',$restaurant->slug) }}" class="review-form">@csrf
<fieldset class="review-rating"><legend>Your rating</legend><div class="review-stars">
@foreach([5,4,3,2,1] as $rating)<input class="sr-only" type="radio" required id="rating-{{ $rating }}" name="rating" value="{{ $rating }}" @checked(old('rating') == $rating)><label for="rating-{{ $rating }}" class="review-star" title="{{ $rating }} stars"><span aria-hidden="true">★</span><span class="sr-only">{{ $rating }} {{ $rating === 1 ? 'star' : 'stars' }}</span></label>@endforeach
</div></fieldset>
<label for="review-comment" class="review-comment-label">Your review <span>(optional)</span></label>
<textarea id="review-comment" name="comment" rows="4" maxlength="2000" class="review-comment" placeholder="Tell us what went well or what we could improve. Please avoid personal or sensitive information.">{{ old('comment') }}</textarea>
<div style="display:none" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
<button class="review-submit">Send review</button>
</form>
@endif
<p class="review-credit">Powered by <a href="{{ url('/') }}"><img src="{{ asset('logo/zemtab-pantone-1795-c-icon-text-transparent.png') }}" alt="ZemTab"></a></p>
</section></main>
<style>
.review-page{min-height:100vh;padding:40px 20px;background:linear-gradient(180deg,#faf8f4,#f3f4f6);color:#20252d;font-family:Arial,Helvetica,sans-serif}
.review-panel{box-sizing:border-box;max-width:480px;margin:0 auto;background:#fff;border:1px solid #e7e5e1;border-radius:24px;padding:32px;box-shadow:0 16px 50px #25231b08}
.review-venue{text-align:center;padding-bottom:24px;margin-bottom:24px;border-bottom:1px solid #eeece8}
.review-venue-logo{display:block;width:160px;height:96px;object-fit:contain;margin:0 auto 16px}
.review-venue-initial{display:grid;place-items:center;margin:0 auto 16px;width:64px;height:64px;border-radius:18px;background:#f3eee5;color:#6b5330;font-size:28px;font-weight:700}
.review-venue-name{font-size:18px;font-weight:700;line-height:1.4;margin:0}.review-venue-location{margin:5px 0 0;font-size:13px;color:#767b83}
.review-heading{margin:0;text-align:center;font-size:28px;line-height:1.2;font-weight:750;letter-spacing:-.7px}.review-intro{margin:12px auto 0;text-align:center;color:#6a7079;font-size:14px;line-height:1.65;max-width:340px}
.review-form{margin-top:26px}.review-rating{margin:0;padding:18px 12px;border:1px solid #eee9df;border-radius:16px;background:#fcfbf8;text-align:center}.review-rating legend{padding:0 8px;font-size:13px;font-weight:600;color:#6e6250}
.review-stars{display:flex;flex-direction:row-reverse;justify-content:center;gap:6px}.review-stars label{display:grid;place-items:center;min-width:44px;min-height:48px;font-size:40px;line-height:1;color:#d9d7d0;cursor:pointer;transition:color .15s,transform .15s}.review-stars input:checked~label,.review-stars label:hover,.review-stars label:hover~label{color:#bb852b}.review-stars label:hover{transform:translateY(-2px)}.review-stars input:focus-visible+label{outline:2px solid #242a33;outline-offset:2px;border-radius:6px}
.review-comment-label{display:block;margin-top:24px;font-size:14px;font-weight:700}.review-comment-label span{font-weight:400;color:#838892}.review-comment{box-sizing:border-box;display:block;width:100%;margin-top:9px;padding:14px;border:1px solid #dce0e4;border-radius:12px;background:#fff;color:#20252d;font-size:14px;line-height:1.6;resize:vertical}.review-comment::placeholder{color:#8b9098}.review-comment:focus{outline:2px solid #c9b68e;outline-offset:2px;border-color:#a58b5d}
.review-submit{display:block;width:100%;min-height:48px;margin-top:20px;padding:13px 20px;border:0;border-radius:12px;background:#20252d;color:#fff;font-size:15px;font-weight:700;cursor:pointer}.review-submit:hover{background:#343c48}.review-submit:focus-visible{outline:2px solid #a58b5d;outline-offset:3px}
.review-credit{display:flex;align-items:center;justify-content:center;gap:6px;margin:24px 0 0;font-size:10px;color:#90949b}.review-credit a{display:inline-flex}.review-credit img{display:block;height:17px;width:auto;max-width:78px;object-fit:contain}
@media(max-width:420px){.review-page{padding:24px 14px}.review-panel{padding:26px 20px;border-radius:20px}.review-heading{font-size:26px}}
</style>
@endsection
