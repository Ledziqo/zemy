@extends('layouts.dashboard',['heading'=>__('Guest reviews')])
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-4"><p class="text-lg"><strong>{{ number_format($average ?? 0,1) }} / 5</strong> · {{ $total }} reviews</p><a class="rounded-lg bg-zem-gold px-5 py-3 font-bold text-white" href="{{ route('restaurant.tables.index',['card'=>'review']) }}">Review card studio</a></div>
<p class="mb-5 text-zem-muted">Feedback submitted through your review QR. Reviews are private to your venue.</p>
@forelse($reviews as $review)<article class="mb-4 rounded-xl border border-zem-border bg-zem-card p-5"><p class="font-bold">{{ str_repeat('★',$review->rating) }} <span class="text-sm text-zem-muted">{{ $review->rating }}/5 · {{ $review->created_at->format('M j, Y H:i') }}</span></p>@if($review->comment)<p class="mt-3 whitespace-pre-wrap break-words">{{ $review->comment }}</p>@endif</article>@empty<p class="rounded-xl border border-zem-border p-6">No reviews yet. Print your review cards to start collecting feedback.</p>@endforelse
{{ $reviews->links() }}
@endsection
