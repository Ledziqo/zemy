@extends('layouts.dashboard',['heading'=>__('Guest reviews')])
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-4"><p class="text-lg"><strong>{{ number_format($average ?? 0,1) }} / 5</strong> · {{ $total }} reviews</p><a class="rounded-lg bg-zem-gold px-5 py-3 font-bold text-white" href="{{ route('restaurant.tables.index',['card'=>'review']) }}">Open review card in QR Studio</a></div>
<p class="mb-5 text-zem-muted">Feedback submitted through your review QR. Reviews are private to your venue.</p>
@if(!empty($departments))<div class="mb-6 grid gap-3 sm:grid-cols-2">@foreach($departments as $group=>$stats)<div class="rounded-xl border border-zem-border bg-zem-card p-4"><strong>{{ $group }}</strong><p>{{ number_format($stats['sum']/$stats['count'],1) }} / 5 <span class="text-sm text-zem-muted">· {{ $stats['count'] }} service ratings</span></p></div>@endforeach</div>@endif
@forelse($reviews as $review)<article class="mb-4 rounded-xl border border-zem-border bg-zem-card p-5"><p class="font-bold">{{ str_repeat('★',$review->rating) }} <span class="text-sm text-zem-muted">{{ $review->rating }}/5 · {{ $review->created_at->format('M j, Y H:i') }}</span></p>@if($review->comment)<p class="mt-3 whitespace-pre-wrap break-words">{{ $review->comment }}</p>@endif
@if($review->guest_details || $review->scores)<details class="mt-4"><summary class="cursor-pointer font-bold">View hotel feedback</summary>
@if($review->guest_details)<dl class="my-4 grid gap-2">@foreach(['guest_name'=>'Guest name','guest_email'=>'Email','room_number'=>'Room','period_of_stay'=>'Period of stay','nationality'=>'Nationality','check_in_date'=>'Check-in date','check_out_date'=>'Check-out date'] as $key=>$label)
@if(!empty($review->guest_details[$key]))<div><dt class="text-sm text-zem-muted">{{ $label }}</dt><dd class="break-words">{{ $review->guest_details[$key] }}</dd></div>@endif
@endforeach</dl>@endif
@foreach(\App\Support\HotelFeedback::groups($review->form_schema) as $group=>$questions)
<h3 class="mt-4 font-bold">{{ $group }}</h3><dl class="mt-2 grid gap-2">@foreach($questions as $key=>$label)<div class="flex justify-between gap-3"><dt>{{ $label }}</dt><dd class="shrink-0">{{ isset($review->scores[$key]) ? $review->scores[$key].' / 5' : 'Not used' }}</dd></div>@endforeach</dl>
@endforeach</details>@endif</article>@empty<p class="rounded-xl border border-zem-border p-6">No reviews yet. Print your review cards to start collecting feedback.</p>@endforelse
{{ $reviews->links() }}
@endsection
