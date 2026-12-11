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
        <a href="{{ route('admin.billing.index', array_filter(['status' => $status])) }}" @if($filter === $status && $search === '') aria-current="page" @endif class="rounded-xl border {{ $filter === $status && $search === '' ? 'border-zem-gold' : 'border-zem-border' }} bg-zem-card p-4 hover:border-zem-gold">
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
        @endphp
        <article class="p-4">
            <div class="grid items-start gap-3 md:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_minmax(0,1fr)_auto]">
                <div class="min-w-0">
                    <a class="break-words font-bold hover:underline" href="{{ $billingUrl }}">{{ $hotel->name }}</a>
                    @if($hotel->phone)<a class="mt-1 block text-sm text-zem-muted hover:underline" href="tel:{{ $hotel->phone }}">{{ $hotel->phone }}</a>@endif
                </div>
                <div>
                    <p class="text-sm font-semibold @if(in_array($row->status, ['expired', 'unpaid'], true)) text-red-500 @elseif(in_array($row->status, ['upcoming', 'payment_due'], true)) text-zem-gold @endif">{{ $statuses[$row->status] ?? $row->status }}</p>
                    @if($row->status === 'payment_due')<p class="text-xs text-zem-muted">Grace through {{ $subscription->graceEndsAt()->format('M j') }}</p>@endif
                    @if($subscription)<p class="text-sm text-zem-muted">{{ $subscription->plan_name }} · {{ number_format($subscription->monthly_price, 2) }} ETB/month</p>@endif
                </div>
                <div>
                    @if($subscription)
                        <p class="text-sm">Due {{ $subscription->paymentDueAt()?->format('M j, Y') ?? 'date unavailable' }}</p>
                        @if($subscription->payment_method)<p class="text-xs text-zem-muted">Last method {{ $subscription->payment_method }}</p>@endif
                    @endif
                </div>
                <a href="{{ $billingUrl }}" class="text-sm font-semibold text-zem-gold hover:underline">Hotel billing &amp; history →</a>
            </div>
            @if($subscription)
                <div class="mt-3 flex flex-wrap gap-3">
                    <details id="sub-{{ $subscription->id }}" @if(old('billing_form') === 'payment-'.$subscription->id) open @endif class="min-w-0 flex-1 rounded-md border border-zem-border p-3">
                        <summary class="cursor-pointer text-sm font-bold">Record verified payment</summary>
                        <form method="post" action="{{ route('admin.payments.mark-paid', $subscription) }}" class="mt-3 grid gap-3">
                            @csrf
                            <input type="hidden" name="billing_form" value="payment-{{ $subscription->id }}">
                            @include('admin.payments.method-select', ['selectedMethod' => old('billing_form') === 'payment-'.$subscription->id ? old('payment_method') : null])
                            <label class="grid gap-1 text-sm font-semibold">Renew for (calendar months)
                                <select name="renew_months" class="{{ $fieldClass }}">
                                    @foreach([1, 3, 6, 12] as $months)<option value="{{ $months }}">{{ $months }}</option>@endforeach
                                </select>
                            </label>
                            <label class="grid gap-1 text-sm font-semibold">Or set the next due date
                                <input name="custom_ends_at" type="date" class="{{ $fieldClass }}">
                            </label>
                            <p class="text-xs text-zem-muted">Dates move forward to the next 1st when needed. Renewal skips suspended months.</p>
                            <button class="w-fit rounded-md bg-zem-gold px-4 py-2 text-sm font-bold text-white">Verify payment &amp; renew</button>
                        </form>
                    </details>
                    <details class="min-w-0 flex-1 rounded-md border border-zem-border p-3" @if(old('billing_form') === 'subscription-'.$subscription->id) open @endif>
                        <summary class="cursor-pointer text-sm font-bold">Edit subscription</summary>
                        @include('admin.subscriptions.form', ['hotelId' => $hotel->id])
                    </details>
                </div>
                @if($hotel->subscriptions->count() > 1)
                    <details class="mt-3" @if($hotel->subscriptions->skip(1)->contains(fn ($other) => old('billing_form') === 'subscription-'.$other->id)) open @endif>
                        <summary class="cursor-pointer text-sm text-zem-muted">Other subscriptions ({{ $hotel->subscriptions->count() - 1 }})</summary>
                        @foreach($hotel->subscriptions->skip(1) as $other)
                            <details class="mt-2 rounded-md border border-zem-border p-3" @if(old('billing_form') === 'subscription-'.$other->id) open @endif>
                                <summary class="cursor-pointer text-sm">{{ $other->plan_name }} · {{ $other->starts_at?->format('M j, Y') }} · {{ ucfirst($other->status) }}</summary>
                                @include('admin.subscriptions.form', ['subscription' => $other, 'hotelId' => $hotel->id])
                            </details>
                        @endforeach
                    </details>
                @endif
            @endif
        </article>
    @empty
        <p class="p-5 text-sm text-zem-muted">No accounts match this filter.</p>
    @endforelse
</div>
@endsection
