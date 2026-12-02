@extends('layouts.app', ['title' => $restaurant->name.' | Share your experience', 'robots'=>'noindex, nofollow', 'accentColor'=>$restaurant->primary_color])
@section('content')
<main class="min-h-screen bg-neutral-100 px-5 py-12 text-black"><section class="mx-auto max-w-lg rounded-3xl border border-black/10 bg-white p-7 shadow-sm">
<p class="text-sm font-bold text-neutral-500">{{ $restaurant->name }}</p>
<h1 class="mt-2 text-3xl font-extrabold">How was your experience?</h1>
@if(session('review_sent'))
<div role="status" class="mt-6"><h2 class="text-xl font-bold">Thank you for your feedback!</h2><p class="mt-2 text-neutral-600">Your review has been sent to {{ $restaurant->name }}.</p></div>
@else
<p class="mt-3 text-neutral-600">Share your feedback privately with the venue. No name or email required.</p>
@if($errors->any())<p role="alert" class="mt-4 text-red-700">{{ $errors->first() }}</p>@endif
<form method="post" action="{{ route('reviews.store',$restaurant->slug) }}" class="mt-6">@csrf
<fieldset><legend class="font-bold">Your rating</legend><div class="review-stars mt-3 flex flex-row-reverse justify-end gap-2">
@foreach([5,4,3,2,1] as $rating)<input class="sr-only" type="radio" required id="rating-{{ $rating }}" name="rating" value="{{ $rating }}" @checked(old('rating') == $rating)><label for="rating-{{ $rating }}" class="cursor-pointer text-4xl" title="{{ $rating }} stars"><span aria-hidden="true">★</span><span class="sr-only">{{ $rating }} {{ $rating === 1 ? 'star' : 'stars' }}</span></label>@endforeach
</div></fieldset>
<label for="review-comment" class="mt-6 block font-bold">Your review <span class="font-normal text-neutral-500">(optional)</span></label>
<textarea id="review-comment" name="comment" rows="5" maxlength="2000" class="mt-2 w-full rounded-xl border border-black/20 p-3" placeholder="Tell us what went well or what we could improve. Please avoid personal or sensitive information.">{{ old('comment') }}</textarea>
<div style="display:none" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
<button class="mt-5 w-full rounded-xl bg-black px-5 py-3 font-bold text-white">Send review</button>
</form>
@endif
<p class="mt-8 text-center text-sm text-neutral-500">Powered by <a href="{{ url('/') }}"><img class="inline-block h-7" src="{{ asset('logo/zemtab-pantone-1795-c-icon-text-transparent.png') }}" alt="ZemTab"></a></p>
</section></main>
<style>.review-stars label{color:#d1d5db}.review-stars input:checked~label,.review-stars label:hover,.review-stars label:hover~label{color:#d49a17}.review-stars input:focus-visible+label{outline:2px solid #111;outline-offset:4px}</style>
@endsection
