@extends('layouts.dashboard', ['heading' => $restaurant->name, 'eyebrow' => 'Hotel account'])

@section('content')
@php
    $access = $restaurant->serviceAccessAllowed($subscription);
    $fieldClass = 'w-full rounded-lg border border-zem-border bg-zem-bg px-3 py-2';
@endphp
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('admin.restaurants.index') }}" class="font-semibold text-zem-gold">&larr; Hotel Accounts</a>
    <a href="{{ \App\Support\PublicMenuCache::catalogUrl($restaurant) }}" target="_blank" rel="noopener" class="rounded-lg border border-zem-border px-3 py-2 text-sm font-bold">View public menu</a>
</div>
<div class="mb-5 grid gap-3 sm:grid-cols-3">
    <div class="rounded-xl border border-zem-border bg-zem-card p-4"><p class="text-sm text-zem-muted">Dashboard access</p><p class="mt-1 font-bold">{{ $access ? 'Active' : 'Locked' }}</p></div>
    <div class="rounded-xl border border-zem-border bg-zem-card p-4"><p class="text-sm text-zem-muted">Subscription</p><p class="mt-1 font-bold">{{ $subscription ? ucfirst(str_replace('_', ' ', $subscription->effectiveStatus())) : 'No subscription' }}</p></div>
    <div class="rounded-xl border border-zem-border bg-zem-card p-4"><p class="text-sm text-zem-muted">Next payment</p><p class="mt-1 font-bold">{{ $subscription?->paymentDueAt()?->format('M j, Y') ?? 'No date set' }}</p></div>
</div>
<nav aria-label="Hotel account sections" class="mb-5 flex flex-wrap gap-2">
    @foreach($tabs as $key => $label)
        <a href="{{ route('admin.restaurants.show', [$restaurant, 'tab' => $key]) }}"
           @if($tab === $key) aria-current="page" @endif
           class="rounded-lg border border-zem-border px-4 py-2 text-sm font-bold {{ $tab === $key ? 'bg-zem-gold text-white' : 'bg-zem-card' }}">{{ $label }}</a>
    @endforeach
</nav>
<section class="rounded-xl border border-zem-border bg-zem-card p-4 sm:p-6">
    <h2 class="mb-4 text-xl font-bold">{{ $tabs[$tab] }}</h2>
    @if($tab === 'staff')
        @include('admin.restaurants.staff')
    @else
        <form method="post" action="{{ route('admin.restaurants.update', $restaurant) }}" class="grid gap-4 sm:grid-cols-2">
            @csrf @method('PATCH')
            <input type="hidden" name="workspace_section" value="{{ $tab }}">
            @if($tab === 'account')
                @foreach(['name' => 'Hotel name', 'slug' => 'Public link name', 'email' => 'Login email', 'phone' => 'Phone', 'location' => 'Location'] as $key => $label)
                    <label class="grid gap-1 text-sm font-semibold">{{ $label }}
                        <input name="{{ $key }}" value="{{ old($key, $restaurant->{$key}) }}" type="{{ $key === 'email' ? 'email' : 'text' }}" @required(in_array($key, ['name', 'slug'], true)) class="{{ $fieldClass }}">
                    </label>
                @endforeach
                <label class="grid gap-1 text-sm font-semibold">Account type
                    <select name="business_type" class="{{ $fieldClass }}">
                        @foreach(['hotel' => 'Hotel', 'restaurant' => 'Restaurant (legacy)', 'both' => 'Hotel and restaurant (legacy)'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('business_type', $restaurant->business_type) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex items-center gap-2"><input name="is_active" type="checkbox" value="1" @checked($restaurant->is_active)> Public account active</label>
            @elseif($tab === 'features')
                @include('admin.restaurants.menu-options', ['account' => $restaurant])
                <label class="flex items-center gap-2"><input name="kitchen_screen_enabled" type="checkbox" value="1" @checked($restaurant->kitchenScreenEnabled())> Kitchen workflow</label>
            @else
                <label class="grid gap-1 text-sm font-semibold">Subscription starts
                    <input name="subscription_starts_at" type="date" value="{{ old('subscription_starts_at', $subscription?->starts_at?->format('Y-m-d')) }}" class="{{ $fieldClass }}">
                </label>
                <label class="grid gap-1 text-sm font-semibold">Next payment due
                    <input name="subscription_ends_at" type="date" value="{{ old('subscription_ends_at', $subscription?->paymentDueAt()?->format('Y-m-d')) }}" class="{{ $fieldClass }}">
                </label>
                <label class="grid gap-1 text-sm font-semibold">Monthly price (ETB)
                    <input name="monthly_price" type="number" min="0" step="0.01" value="{{ old('monthly_price', $subscription?->monthly_price) }}" class="{{ $fieldClass }}">
                </label>
                <label class="grid gap-1 text-sm font-semibold">Subscription status
                    <select name="subscription_status" class="{{ $fieldClass }}">
                        @foreach(['active' => 'Paid / active', 'unpaid' => 'Unpaid', 'trial' => 'Trial', 'cancelled' => 'Cancelled'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('subscription_status', $subscription?->status ?? 'trial') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="grid gap-1 text-sm font-semibold">Dashboard access rule
                    <select name="dashboard_access_status" class="{{ $fieldClass }}">
                        @foreach(['active' => 'Allow when subscription permits', 'payment_required' => 'Payment required', 'revoked' => 'Revoke access'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('dashboard_access_status', $restaurant->dashboard_access_status ?? 'active') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <p class="text-sm text-zem-muted sm:col-span-2">Payments are due on the 1st. If the subscription allows a grace period, access continues through the 7th.</p>
            @endif
            <button class="w-fit rounded-lg bg-zem-gold px-4 py-2 font-bold text-white sm:col-span-2">Save {{ strtolower($tabs[$tab]) }}</button>
        </form>
    @endif
    @if($tab === 'features')
        @include('admin.restaurants.guest-service-controls')
    @elseif($tab === 'billing' && $subscription)
        <details class="mt-5 rounded-lg border border-zem-border p-4" @if($errors->hasAny(['payment_method','renew_months'])) open @endif>
            <summary class="cursor-pointer font-bold">Record verified payment</summary>
            <form method="post" action="{{ route('admin.payments.mark-paid', $subscription) }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                @csrf
                @include('admin.payments.method-select', ['selectedMethod' => old('payment_method')])
                <label class="grid gap-1 text-sm font-semibold">Renew for (months)<input name="renew_months" type="number" min="1" max="120" value="{{ old('renew_months', 1) }}" required class="{{ $fieldClass }}"></label>
                <button class="w-fit rounded-lg bg-zem-green px-4 py-2 font-bold text-white sm:col-span-2">Record payment</button>
            </form>
        </details>
    @elseif($tab === 'account')
        <details class="mt-8 rounded-lg border border-red-400 p-4">
            <summary class="cursor-pointer font-bold">Delete account</summary>
            <form method="post" action="{{ route('admin.restaurants.destroy', $restaurant) }}" class="mt-3" onsubmit="return confirm('Permanently delete this account and its data?');">
                @csrf @method('DELETE')
                <button class="rounded-lg border border-red-400 px-4 py-2 font-bold">Delete permanently</button>
            </form>
        </details>
    @endif
    @if($tab === 'billing')
        <section class="mt-6 rounded-lg border border-zem-border p-4">
            <h3 class="font-bold">Billing history</h3>
            @if($paymentHistory->isEmpty())
                <p class="mt-2 text-sm text-zem-muted">Verified payments will appear here as they are recorded.</p>
            @else
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-zem-border text-zem-muted">
                            <tr><th scope="col" class="p-2">Verified on</th><th scope="col" class="p-2">Payment method</th><th scope="col" class="p-2">Next due date after payment</th></tr>
                        </thead>
                        <tbody class="divide-y divide-zem-border">
                            @foreach($paymentHistory as $payment)
                                <tr>
                                    <td class="p-2">{{ \Illuminate\Support\Carbon::parse($payment->verified_at)->format('M j, Y') }}</td>
                                    <td class="p-2">{{ $payment->payment_method ?? 'Unspecified' }}</td>
                                    <td class="p-2">{{ \Illuminate\Support\Carbon::parse($payment->next_payment_due)->format('M j, Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($paymentHistory->hasPages())
                    <div class="mt-3">{{ $paymentHistory->links() }}</div>
                @endif
            @endif
        </section>
    @endif
</section>
@endsection
