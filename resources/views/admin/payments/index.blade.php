@extends('layouts.dashboard', ['heading' => 'Billing / Subscriptions'])

@section('content')
@php
    $fieldClass = 'rounded-md border border-zem-border bg-zem-bg px-3 py-2 text-sm';
    $overview = [
        ['All accounts', '', $restaurants->count()],
        ['Needs attention', 'attention', $attentionCount],
        ['Due within 7 days', 'upcoming', $counts->get('upcoming', 0)],
        ['No subscription', 'no_plan', $counts->get('no_plan', 0)],
    ];
@endphp
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-zem-muted">Payments are due on the 1st. Unpaid access stays open through the 7th and locks on the 8th.</p>
    <a href="{{ route('admin.payment-settings.index') }}" class="rounded-md border border-zem-border px-3 py-2 text-sm font-semibold">Payment settings</a>
</div>
<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    @foreach($overview as [$label, $status, $count])
        <a href="{{ route('admin.billing.index', array_filter(['status' => $status, 'q' => $search], fn ($value) => $value !== '')) }}" @if($filter === $status) aria-current="page" @endif class="rounded-xl border {{ $filter === $status ? 'border-zem-gold' : 'border-zem-border' }} bg-zem-card p-4 hover:border-zem-gold">
            <span class="block text-sm text-zem-muted">{{ $label }}</span>
            <span class="mt-1 block text-2xl font-bold">{{ $count }}</span>
        </a>
    @endforeach
</div>
<div class="mt-5 flex flex-wrap items-end justify-between gap-3">
    <form method="get" action="{{ route('admin.billing.index') }}" class="flex flex-wrap items-end gap-2">
        <label class="grid gap-1 text-sm font-semibold">Hotel
            <input name="q" value="{{ $search }}" placeholder="Search hotel name" class="{{ $fieldClass }}">
        </label>
        <label class="grid gap-1 text-sm font-semibold">Billing status
            <select name="status" class="{{ $fieldClass }}">
                <option value="">All statuses</option>
                @foreach(['attention' => 'Needs attention'] + $statuses as $key => $label)
                    <option value="{{ $key }}" @selected($filter === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button class="{{ $fieldClass }} font-bold">Filter</button>
        @if($filter || $search)<a class="px-2 py-2 text-sm" href="{{ route('admin.billing.index') }}">Clear</a>@endif
    </form>
    <p class="text-sm text-zem-muted">{{ $rows->count() }} {{ $rows->count() === 1 ? 'account' : 'accounts' }}</p>
</div>

<details class="mt-4 rounded-xl border border-zem-border bg-zem-card p-4" @if(old('billing_form') === 'subscription-new') open @endif>
    <summary class="cursor-pointer text-sm font-bold">Add subscription</summary>
    @include('admin.subscriptions.form', ['subscription' => null, 'hotelId' => old('restaurant_id')])
</details>

<div class="mt-4 divide-y divide-zem-border rounded-xl border border-zem-border bg-zem-card">
    @forelse($rows as $row)
        @php
            $hotel = $row->restaurant;
            $subscription = $row->subscription;
            $billingUrl = route('admin.restaurants.show', [$hotel, 'tab' => 'billing']);
            $otherSubscriptions = $hotel->subscriptions->skip(1);
            $editingOther = $otherSubscriptions->contains(fn ($other) => old('billing_form') === 'subscription-'.$other->id);
            $editing = $subscription && old('billing_form') === 'subscription-'.$subscription->id;
            $recording = $subscription && old('billing_form') === 'payment-'.$subscription->id;
        @endphp
        <article class="grid gap-3 p-4 md:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_minmax(0,1fr)_auto] md:items-start">
            <div class="min-w-0">
                <a class="break-words font-bold hover:underline" href="{{ $billingUrl }}">{{ $hotel->name }}</a>
                @if($subscription)<p class="text-sm text-zem-muted">{{ $subscription->plan_name }} &middot; {{ number_format($subscription->monthly_price, 2) }} ETB/month</p>@endif
            </div>
            <div>
                <span class="inline-block rounded-full px-2.5 py-1 text-xs font-bold {{ in_array($row->status, ['expired', 'unpaid'], true) ? 'bg-red-500/10 text-red-500' : (in_array($row->status, ['upcoming', 'payment_due'], true) ? 'bg-zem-gold/10 text-zem-gold' : 'bg-zem-soft text-zem-muted') }}">{{ $statuses[$row->status] ?? $row->status }}</span>
                @if($row->status === 'payment_due')<p class="mt-1 text-xs text-zem-muted">Grace through {{ $subscription->graceEndsAt()->format('M j') }}</p>@endif
            </div>
            <div>
                @if($subscription)
                    <p class="text-sm font-semibold">{{ $subscription->paymentDueAt()?->format('M j, Y') ?? 'Date unavailable' }}</p>
                    @if($due = $subscription->paymentDueAt())
                        @php($remaining = (int) today()->diffInDays($due->copy()->startOfDay(), false))
                        <p class="text-xs text-zem-muted">{{ $remaining === 0 ? 'Due today' : abs($remaining).' '.\Illuminate\Support\Str::plural('day', abs($remaining)).($remaining < 0 ? ' past due' : ' until payment') }}</p>
                    @endif
                @endif
            </div>
            @if($subscription)
                <details id="sub-{{ $subscription->id }}" class="md:col-span-4" @if($recording || $editing || $editingOther) open @endif>
                    <summary class="w-fit cursor-pointer rounded-md border border-zem-border px-3 py-2 text-sm font-semibold">Manage billing</summary>
                    <div class="mt-3 grid gap-4 rounded-lg border border-zem-border bg-zem-bg p-4 lg:grid-cols-2">
                        <div>
                            <h3 class="text-sm font-bold">Record verified payment</h3>
                            @include('admin.payments.record-form')
                        </div>
                        <div class="grid content-start gap-3">
                            <a href="{{ $billingUrl }}" class="text-sm font-semibold text-zem-gold hover:underline">Payment history &amp; account access</a>
                            @if($hotel->phone)<a class="text-sm text-zem-muted hover:underline" href="tel:{{ $hotel->phone }}">{{ $hotel->phone }}</a>@endif
                            @if($subscription->payment_method)<p class="text-xs text-zem-muted">Last payment method {{ $subscription->payment_method }}</p>@endif
                            <details class="rounded-md border border-zem-border p-3" @if($editing) open @endif>
                                <summary class="cursor-pointer text-sm font-bold">Edit subscription</summary>
                                @include('admin.subscriptions.form', ['hotelId' => $hotel->id])
                            </details>
                            @if($otherSubscriptions->isNotEmpty())
                                <details @if($editingOther) open @endif>
                                    <summary class="cursor-pointer text-sm text-zem-muted">Other subscriptions ({{ $otherSubscriptions->count() }})</summary>
                                    @foreach($otherSubscriptions as $other)
                                        <details class="mt-2 rounded-md border border-zem-border p-3" @if(old('billing_form') === 'subscription-'.$other->id) open @endif>
                                            <summary class="cursor-pointer text-sm">{{ $other->plan_name }} · {{ $other->starts_at?->format('M j, Y') }} · {{ ucfirst($other->status) }}</summary>
                                            @include('admin.subscriptions.form', ['subscription' => $other, 'hotelId' => $hotel->id])
                                        </details>
                                    @endforeach
                                </details>
                            @endif
                        </div>
                    </div>
                </details>
            @else
                <a href="{{ $billingUrl }}" class="text-sm font-semibold text-zem-gold hover:underline">Set up billing &rarr;</a>
            @endif
        </article>
    @empty
        <p class="p-5 text-sm text-zem-muted">No accounts match this filter.</p>
    @endforelse
</div>
@endsection
