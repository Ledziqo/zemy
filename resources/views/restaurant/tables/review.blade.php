@extends('layouts.dashboard', ['heading'=>__('Review QR')])
@section('content')
<p class="mb-5 text-zem-muted">Use this same review QR anywhere in your venue. Guests choose a star rating and can leave written feedback.</p>
<div class="mb-6 flex flex-wrap gap-3"><a class="rounded-lg border border-zem-border px-4 py-2" href="{{ route('reviews.show',$restaurant->slug) }}" target="_blank" rel="noopener">Open guest review page</a><a class="rounded-lg border border-zem-border px-4 py-2" href="{{ route('restaurant.reviews.index') }}">View received reviews</a></div>
@include('restaurant.tables.shared-print-options')
@include('restaurant.tables.design-settings')
@endsection
