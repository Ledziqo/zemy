@extends('layouts.dashboard', ['heading' => 'Hotel Accounts'])

@section('content')
<details class="mb-6 rounded-xl border border-zem-border bg-zem-card p-4" @if($errors->any()) open @endif>
    <summary class="mb-3 cursor-pointer font-display text-lg font-bold">Add hotel account</summary>
    <form method="post" action="{{ route('admin.restaurants.store') }}" class="grid gap-3 md:grid-cols-4">
        @csrf
        <input name="name" required placeholder="Name" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
        <input name="slug" required placeholder="slug" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
        @include('admin.restaurants.menu-options', ['account' => null])
        <label class="flex items-center gap-2 rounded-md border border-zem-border px-3 py-2"><input name="kitchen_screen_enabled" type="checkbox" value="1" class="accent-zem-gold"> Kitchen screen enabled</label>
        <input name="phone" placeholder="Phone" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
        <input name="email" type="email" placeholder="Owner login email" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
        <input name="owner_password" type="password" placeholder="Owner login password" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
        <input name="location" placeholder="Location" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
        <label class="text-xs font-semibold text-zem-muted">Subscription starts
            <input name="subscription_starts_at" type="date" class="mt-1 block w-full rounded-md border border-zem-border bg-zem-bg px-3 py-2 text-sm text-zem-cream">
        </label>
        <label class="text-xs font-semibold text-zem-muted">Next payment due (1st)
            <input title="Dates are aligned forward to the 1st. Grace: 1st–7th; locked on the 8th if unpaid." name="subscription_ends_at" type="date" class="mt-1 block w-full rounded-md border border-zem-border bg-zem-bg px-3 py-2 text-sm text-zem-cream">
        </label>
        <input name="monthly_price" type="number" step="0.01" placeholder="Monthly price (ETB)" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
        <label class="flex items-center gap-2"><input name="is_active" type="checkbox" value="1" checked class="accent-zem-gold"> Public account active</label>
        <input type="hidden" name="dashboard_access_status" value="active">
        <button class="rounded-md bg-zem-gold px-4 py-2 font-bold text-white md:col-span-4">Create account</button>
    </form>
</details>

<form method="get" action="{{ route('admin.restaurants.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
    <label class="grid flex-1 gap-1 text-sm font-semibold">Find an account
        <input name="q" type="search" value="{{ $search }}" placeholder="Hotel name, location or email" class="rounded-lg border border-zem-border bg-zem-card px-3 py-2">
    </label>
    <label class="grid gap-1 text-sm font-semibold">Status
        <select name="status" class="rounded-lg border border-zem-border bg-zem-card px-3 py-2">
            @foreach(['' => 'All accounts', 'active' => 'Access active', 'payment_due' => 'Payment due', 'locked' => 'Access locked'] as $value => $label)
                <option value="{{ $value }}" @selected($filter === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <button class="rounded-lg bg-zem-gold px-4 py-2 font-bold text-white">Search</button>
    @if($search || $filter)<a href="{{ route('admin.restaurants.index') }}" class="px-2 py-2 font-semibold">Clear</a>@endif
</form>
<p class="mb-2 text-sm text-zem-muted">{{ $restaurants->total() }} {{ \Illuminate\Support\Str::plural('account', $restaurants->total()) }}</p>
<div class="overflow-x-auto rounded-xl border border-zem-border bg-zem-card">
    <table class="accounts-table w-full text-left text-sm">
        <thead class="border-b border-zem-border bg-zem-soft text-zem-muted">
            <tr><th scope="col" class="p-3">Hotel account</th><th scope="col" class="p-3">Dashboard access</th><th scope="col" class="p-3">Subscription</th><th scope="col" class="p-3">Next payment</th><th scope="col" class="p-3"><span class="sr-only">Manage</span></th></tr>
        </thead>
        <tbody>
            @forelse($restaurants as $restaurant)
                @php
                    $subscription = $restaurant->currentSubscription;
                    $owner = $restaurant->users->firstWhere('role', 'restaurant_owner') ?? $restaurant->users->first();
                    $access = $restaurant->serviceAccessAllowed($subscription);
                @endphp
                <tr class="border-b border-zem-border last:border-b-0">
                    <th scope="row" class="hotel-cell p-3 text-left">
                        @if($restaurant->logo_path)
                            <img class="hotel-thumb" loading="lazy" alt="" src="{{ \App\Support\MenuImage::url($restaurant->logo_path) }}">
                        @else
                            <span class="hotel-thumb" aria-hidden="true">{{ mb_substr($restaurant->name, 0, 1) }}</span>
                        @endif
                        <a class="font-bold hover:underline" href="{{ route('admin.restaurants.show', $restaurant) }}">{{ $restaurant->name }}</a>
                        <p class="mt-1 break-words text-xs font-normal text-zem-muted">{{ implode(' · ', array_filter([$restaurant->location, $owner?->email ?? $restaurant->email])) }}</p>
                    </th>
                    <td class="p-3"><span class="whitespace-nowrap rounded-full px-2 py-1 text-xs font-bold {{ $access ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">{{ $access ? 'Active' : 'Locked' }}</span></td>
                    <td class="p-3"><small class="mobile-plan">Subscription</small>{{ $subscription ? ucfirst(str_replace('_', ' ', $subscription->effectiveStatus())) : 'No subscription' }}</td>
                    <td class="whitespace-nowrap p-3">@if($due = $subscription?->paymentDueAt())
                        {{ $due->format('M j, Y') }}
                        @php($days = (int) today()->diffInDays($due->copy()->startOfDay(), false))
                        <small class="block text-zem-muted">{{ $days === 0 ? 'Due today' : abs($days).' '.\Illuminate\Support\Str::plural('day', abs($days)).($days < 0 ? ' past due' : ' left') }}</small>
                    @else — @endif</td>
                    <td class="p-3 text-right"><a href="{{ route('admin.restaurants.show', $restaurant) }}" aria-label="Manage {{ $restaurant->name }}" class="inline-block rounded-lg border border-zem-border px-3 py-2 font-bold hover:bg-zem-soft">Manage</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="p-6 text-zem-muted">No accounts match your search.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-5">{{ $restaurants->links() }}</div>
@endsection
