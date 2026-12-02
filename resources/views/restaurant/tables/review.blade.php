@extends('layouts.dashboard', ['heading'=>__('Review QR')])
@section('content')
<p class="mb-5 text-zem-muted">Use this same review QR anywhere in your venue. Guests choose a star rating and can leave written feedback.</p>
<div class="mb-6 flex flex-wrap gap-3"><a class="rounded-lg border border-zem-border px-4 py-2" href="{{ route('reviews.show',$restaurant->slug) }}" target="_blank" rel="noopener">Open guest review page</a><a class="rounded-lg border border-zem-border px-4 py-2" href="{{ route('restaurant.reviews.index') }}">View received reviews</a></div>
<form action="{{ route('restaurant.tables.index') }}" method="get" target="_blank" class="mb-6 flex flex-wrap items-end gap-4 rounded-xl border border-zem-border bg-zem-card p-5">
<input type="hidden" name="card" value="review"><input type="hidden" name="print" value="review-card">
<label>Orientation<select name="orientation" class="block rounded-lg border border-zem-border bg-zem-card p-2"><option value="portrait" @selected($designOrientation==='portrait')>Portrait</option><option value="landscape" @selected($designOrientation==='landscape')>Landscape</option></select></label>
<label>Size<select name="size" class="block rounded-lg border border-zem-border bg-zem-card p-2">@foreach(['small','medium','large'] as $size)<option value="{{ $size }}" @selected($sticker['card_size']===$size)>{{ ucfirst($size) }}</option>@endforeach</select></label>
<button class="rounded-lg bg-zem-gold px-5 py-3 font-bold text-white">Print / Save PDF</button></form>
@include('restaurant.tables.design-settings')
@endsection
