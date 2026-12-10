@extends('layouts.dashboard', ['heading' => 'Hotel Accounts'])

@section('content')
@php($hasDashboardAccessStatus = \Illuminate\Support\Facades\Schema::hasColumn('restaurants', 'dashboard_access_status'))
@php($hasBusinessType = \Illuminate\Support\Facades\Schema::hasColumn('restaurants', 'business_type'))
<details class="mb-6 rounded-xl border border-zem-border bg-zem-card p-4" @if($errors->any()) open @endif>
    <summary class="mb-3 cursor-pointer font-display text-lg font-bold">Add hotel account</summary>
    <form method="post" action="{{ route('admin.restaurants.store') }}" class="grid gap-3 md:grid-cols-4">
        @csrf
        <input name="name" required placeholder="Name" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
        <input name="slug" required placeholder="slug" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
        <select name="business_type" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2" @disabled(! $hasBusinessType)>
            <option value="restaurant">Restaurant</option>
            <option value="hotel" selected>Hotel</option>
            <option value="both">Restaurant + Hotel</option>
        </select>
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
        @unless($hasBusinessType)
            <p class="text-sm text-red-200 md:col-span-4">Run migrations to enable hotel accounts.</p>
        @endunless
        <button class="rounded-md bg-zem-gold px-4 py-2 font-bold text-white md:col-span-4">Create account</button>
    </form>
</details>

<div class="mb-4 flex flex-wrap items-end gap-3">
    <label class="grid gap-1 text-sm font-semibold">Find an account
        <input id="hotel-account-search" type="search" placeholder="Hotel name, location or email" class="rounded-lg border border-zem-border bg-zem-card px-3 py-2">
    </label>
    <label class="grid gap-1 text-sm font-semibold">Account type
        <select id="hotel-account-type" class="rounded-lg border border-zem-border bg-zem-card px-3 py-2">
            <option value="">All accounts</option><option value="hotel">Hotels</option><option value="restaurant">Restaurants</option>
        </select>
    </label>
</div>
<p id="hotel-account-empty" class="py-4 text-zem-muted" role="status" hidden>No accounts match your filters.</p>
<div id="restaurant-list" class="grid gap-3">
    @foreach($restaurants as $restaurant)
        @php($subscription = $restaurant->subscriptions->sortBy([['starts_at', 'desc'], ['id', 'desc']])->first())
        @php($owner = $restaurant->users->firstWhere('role', 'restaurant_owner') ?? $restaurant->users->first())
        @php($subStatusColors = ['active' => 'bg-green-100 text-green-700 border-green-300', 'unpaid' => 'bg-red-100 text-red-700 border-red-300', 'trial' => 'bg-zem-gold/20 text-zem-gold border-zem-gold/40', 'cancelled' => 'bg-gray-100 text-gray-600 border-gray-300', 'payment_due' => 'bg-zem-gold/20 text-zem-gold border-zem-gold/40', 'expired' => 'bg-red-100 text-red-700 border-red-300'])
        @php($accessStatusColors = ['active' => 'bg-green-100 text-green-700 border-green-300', 'payment_required' => 'bg-zem-gold/20 text-zem-gold border-zem-gold/40', 'revoked' => 'bg-red-100 text-red-700 border-red-300'])
        @php($daysRemaining = $subscription?->daysRemaining())
        @php($dashboardStatus = $restaurant->dashboard_access_status ?? 'active')
        @php($effectiveDashboardStatus = $restaurant->serviceAccessAllowed($subscription) ? 'active' : ($dashboardStatus === 'revoked' ? 'revoked' : (!$restaurant->is_active ? 'inactive' : 'payment_required')))
        <article data-account-type="{{ $restaurant->isHotel() || $restaurant->isBoth() ? 'hotel' : 'restaurant' }}" data-account-search="{{ $restaurant->name }} {{ $restaurant->location }} {{ $owner?->email }}" class="rounded-xl border border-zem-border bg-zem-card p-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="font-display text-lg font-bold">{{ $restaurant->name }}</h3>
                        <span class="rounded-full border border-zem-border bg-zem-soft px-3 py-1 text-xs font-bold text-zem-cream">{{ $restaurant->businessTypeLabel() }}</span>
                        <span class="rounded-full border border-zem-border bg-zem-soft px-3 py-1 text-xs font-bold">{{ $restaurant->isMenuOnly() ? 'Digital menu only' : 'Full ordering system' }} · {{ $restaurant->menuPhotosEnabled() ? 'Photos' : 'Text only' }}</span>
                        <span class="rounded-full border border-zem-border bg-zem-soft px-3 py-1 text-xs font-bold text-zem-cream">{{ $restaurant->kitchenScreenEnabled() ? 'Kitchen screen' : 'Worker-only' }}</span>
                        <span class="rounded-full border px-3 py-1 text-xs font-bold {{ $subStatusColors[$subscription?->effectiveStatus() ?? 'trial'] ?? 'border-zem-border text-zem-muted' }}">Subscription: {{ str_replace('_', ' ', $subscription?->effectiveStatus() ?? 'trial') }}</span>
                        <span class="rounded-full border px-3 py-1 text-xs font-bold {{ $accessStatusColors[$effectiveDashboardStatus] ?? 'border-zem-border text-zem-muted' }}">Access: {{ $effectiveDashboardStatus === 'payment_required' ? 'Payment required' : $effectiveDashboardStatus }}</span>
                        <span class="rounded-full border px-3 py-1 text-xs font-bold {{ $daysRemaining === null ? 'border-zem-border text-zem-muted' : ($daysRemaining < 0 ? 'border-red-300 bg-red-100 text-red-700' : ($daysRemaining <= 3 ? 'border-zem-gold/40 bg-zem-gold/20 text-zem-gold' : 'border-green-300 bg-green-100 text-green-700')) }}">
                            @if($subscription?->isInPaymentGrace()) Payment due — grace through {{ $subscription->graceEndsAt()->format('M j') }}
                            @elseif($subscription?->isExpired()) Suspended
                            @elseif($daysRemaining === null) No payment date set
                            @else {{ $daysRemaining }} {{ $daysRemaining === 1 ? 'day' : 'days' }} until payment @endif
                        </span>
                    </div>
                    <p class="mt-2 text-sm text-zem-muted">{{ $restaurant->location ?: 'No location' }} - {{ number_format($restaurant->orders_count) }} orders - Login: {{ $owner?->email ?? 'No login account yet' }}</p>
                </div>
                <a href="{{ \App\Support\PublicMenuCache::catalogUrl($restaurant) }}" target="_blank" rel="noopener" class="rounded-md border border-zem-border px-4 py-2 text-sm font-bold">View menu</a>
            </div>
            <details class="mt-3 rounded-md border border-zem-border bg-zem-bg p-3">
                <summary class="cursor-pointer text-sm font-bold text-zem-cream">Edit account</summary>
                <form method="post" action="{{ route('admin.restaurants.update', $restaurant) }}" class="mt-3 grid gap-3 md:grid-cols-6">
                    @csrf @method('PATCH')
                    <input name="name" value="{{ $restaurant->name }}" class="rounded-md border border-zem-border bg-zem-card px-3 py-2">
                    <input name="slug" value="{{ $restaurant->slug }}" class="rounded-md border border-zem-border bg-zem-card px-3 py-2">
                    <select name="business_type" class="rounded-md border border-zem-border bg-zem-card px-3 py-2" @disabled(! $hasBusinessType)>
                        @foreach(['restaurant' => 'Restaurant', 'hotel' => 'Hotel', 'both' => 'Restaurant + Hotel'] as $value => $label)
                            <option value="{{ $value }}" @selected(($restaurant->business_type ?? 'restaurant') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @include('admin.restaurants.menu-options', ['account' => $restaurant])
                    <label class="flex items-center gap-2 rounded-md border border-zem-border px-3 py-2"><input name="kitchen_screen_enabled" type="checkbox" value="1" @checked($restaurant->kitchenScreenEnabled()) class="accent-zem-gold"> Kitchen screen enabled</label>
                    <input name="phone" value="{{ $restaurant->phone }}" class="rounded-md border border-zem-border bg-zem-card px-3 py-2">
                    <input name="email" type="email" value="{{ $restaurant->email }}" class="rounded-md border border-zem-border bg-zem-card px-3 py-2">
                    <input name="owner_password" type="password" minlength="8" placeholder="New main login password (optional)" class="rounded-md border border-zem-border bg-zem-card px-3 py-2">
                    <input name="location" value="{{ $restaurant->location }}" class="rounded-md border border-zem-border bg-zem-card px-3 py-2">
                    <label class="flex items-center gap-2"><input name="is_active" type="checkbox" value="1" @checked($restaurant->is_active) class="accent-zem-gold"> Public account active</label>
                    <label class="text-xs font-semibold text-zem-muted">Subscription starts
                        <input name="subscription_starts_at" type="date" value="{{ optional($subscription?->starts_at)->format('Y-m-d') }}" class="mt-1 block w-full rounded-md border border-zem-border bg-zem-card px-3 py-2 text-sm text-zem-cream">
                    </label>
                    <label class="text-xs font-semibold text-zem-muted">Next payment due (1st)
                        <input title="Dates are aligned forward to the 1st. Grace: 1st–7th; locked on the 8th if unpaid." name="subscription_ends_at" type="date" value="{{ $subscription?->paymentDueAt()?->format('Y-m-d') }}" class="mt-1 block w-full rounded-md border border-zem-border bg-zem-card px-3 py-2 text-sm text-zem-cream">
                    </label>
                    <label class="text-xs font-semibold text-zem-muted">Monthly price (ETB)
                        <input name="monthly_price" type="number" min="0" step="0.01" value="{{ $subscription?->monthly_price }}" class="mt-1 block w-full rounded-md border border-zem-border bg-zem-card px-3 py-2 text-sm text-zem-cream">
                    </label>
                    <select name="subscription_status" class="rounded-md border border-zem-border bg-zem-card px-3 py-2">
                        @foreach(['active' => 'Paid / active', 'unpaid' => 'Unpaid', 'trial' => 'Trial', 'cancelled' => 'Cancelled'] as $value => $label)
                            <option value="{{ $value }}" @selected(($subscription?->status ?? 'trial') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="dashboard_access_status" class="rounded-md border border-zem-border bg-zem-card px-3 py-2">
                        <option value="active" @selected(($restaurant->dashboard_access_status ?? 'active') === 'active')>Dashboard active</option>
                        <option value="payment_required" @selected(($restaurant->dashboard_access_status ?? 'active') === 'payment_required')>Payment required</option>
                        <option value="revoked" @selected(($restaurant->dashboard_access_status ?? 'active') === 'revoked')>Revoked</option>
                    </select>
                    @unless($hasDashboardAccessStatus)
                        <p class="text-sm text-red-200 md:col-span-6">Run migrations to enable dashboard access controls.</p>
                    @endunless
                    <button class="rounded-md bg-zem-gold px-4 py-2 font-bold text-white md:col-span-6">Save changes</button>
                </form>
                <form method="post" action="{{ route('admin.restaurants.destroy', $restaurant) }}" class="mt-3" onsubmit="return confirm('Delete {{ $restaurant->name }}? This will permanently delete all menu items, orders, tables, users, and subscriptions. This CANNOT be undone.');">
                    @csrf @method('DELETE')
                    <button class="w-full rounded-md border border-red-300 bg-red-50 px-4 py-2 text-sm font-bold text-red-700 transition hover:border-red-500 hover:bg-red-100">Delete {{ $restaurant->businessTypeLabel() }} permanently</button>
                </form>

                <form method="post" action="{{ route('admin.restaurants.password.update', $restaurant) }}" class="mt-3 border-t border-zem-border pt-3" data-password-form>
                    @csrf @method('PATCH')
                    <button type="button" class="rounded-md border border-zem-gold px-4 py-2 text-sm font-bold text-zem-gold transition hover:bg-zem-gold hover:text-white" data-password-toggle>Change password</button>
                    <div class="mt-3 hidden grid gap-3 md:grid-cols-[1fr_auto]" data-password-fields>
                        <input name="password" type="password" required minlength="8" placeholder="New login password" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2" disabled data-password-input>
                        <button class="rounded-md bg-zem-gold px-4 py-2 font-bold text-white">Save password</button>
                    </div>
                </form>

                <div class="mt-3 border-t border-zem-border pt-3">
                    <h4 class="text-sm font-bold text-zem-cream">Staff profiles</h4>
                    <form method="post" action="{{ route('admin.restaurants.staff-profiles.store', $restaurant) }}" class="mt-3 grid gap-3 md:grid-cols-5">
                        @csrf
                        <input name="name" required placeholder="Staff name" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
                        <select name="role" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
                            <option value="owner_manager">Owner/Manager</option>
                            <option value="cashier">Cashier</option>
                            <option value="kitchen">Kitchen</option>
                        </select>
                        <input name="password" type="password" required minlength="4" placeholder="Profile password" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
                        <label class="flex items-center gap-2"><input name="is_active" type="checkbox" value="1" checked> Active</label>
                        <button class="rounded-md bg-zem-gold px-4 py-2 font-bold text-white">Add staff</button>
                    </form>

                    <div class="mt-3 grid gap-2">
                        @forelse($restaurant->staffProfiles->sortBy('name') as $profile)
                            <form method="post" action="{{ route('admin.restaurants.staff-profiles.update', [$restaurant, $profile]) }}" class="grid gap-2 rounded-md border border-zem-border bg-zem-soft p-3 md:grid-cols-6">
                                @csrf @method('PATCH')
                                <input name="name" value="{{ $profile->name }}" class="rounded-md border border-zem-border bg-zem-card px-3 py-2">
                                @if($profile->role === 'owner_manager')
                                    <input type="hidden" name="role" value="owner_manager">
                                    <div class="rounded-md border border-zem-border bg-zem-card px-3 py-2 text-sm font-bold text-zem-muted">{{ $profile->roleLabel() }}</div>
                                @else
                                    <select name="role" class="rounded-md border border-zem-border bg-zem-card px-3 py-2">
                                        <option value="cashier" @selected($profile->role === 'cashier')>Cashier</option>
                                        <option value="kitchen" @selected($profile->role === 'kitchen')>Kitchen</option>
                                    </select>
                                @endif
                                <input name="password" type="password" minlength="4" placeholder="New profile password optional" class="rounded-md border border-zem-border bg-zem-card px-3 py-2">
                                <label class="flex items-center gap-2"><input name="is_active" type="checkbox" value="1" @checked($profile->is_active)> Active</label>
                                <button class="rounded-md bg-zem-gold px-4 py-2 text-sm font-bold text-white">Save</button>
                                <button form="delete-staff-profile-{{ $profile->id }}" class="rounded-md border border-red-400 px-4 py-2 text-sm font-bold text-red-600" onclick="return confirm('Delete {{ $profile->name }}? Owner/Manager profiles can only be deleted when another Owner/Manager remains.')">Delete</button>
                            </form>
                            <form id="delete-staff-profile-{{ $profile->id }}" method="post" action="{{ route('admin.restaurants.staff-profiles.destroy', [$restaurant, $profile]) }}" class="hidden">
                                @csrf @method('DELETE')
                            </form>
                        @empty
                            <p class="rounded-md border border-zem-border bg-zem-soft px-3 py-2 text-sm text-zem-muted">No staff profiles yet.</p>
                        @endforelse
                    </div>
                </div>
            </details>
            @if($restaurant->isHotel() || $restaurant->isBoth())
                <details class="mt-4 rounded-lg border border-zem-border p-3">
                    <summary class="cursor-pointer font-bold">Guest Services · {{ $restaurant->guestServicesEnabled() ? 'Enabled' : 'Off' }}</summary>
                    <form method="post" action="{{ route('admin.restaurants.guest-services', $restaurant) }}" class="mt-3 grid gap-2">
                        @csrf @method('PATCH')
                        <input type="hidden" name="enabled" value="0">
                        <label><input type="checkbox" name="enabled" value="1" @checked($restaurant->guestServicesEnabled())> Enable room QR Guest Services</label>
                        <input type="hidden" name="menu" value="0">
                        <label><input type="checkbox" name="menu" value="1" @checked($restaurant->settings['guest_services_menu'] ?? true)> Show room service menu</label>
                        <label><input type="checkbox" name="dnd" value="1" @checked($restaurant->settings['guest_services_dnd'] ?? false)> Do Not Disturb</label>
                        @foreach(\App\Http\Controllers\HotelGuestServiceController::SERVICES as $key => [$label, $team])
                            <div class="flex flex-wrap items-center gap-3">
                            <label><input type="checkbox" name="services[]" value="{{ $key }}" @checked(in_array($key, $restaurant->settings['guest_services'] ?? [], true))> {{ $label }}</label>
                                <select name="routing[{{ $key }}]" aria-label="{{ $label }} department" class="rounded-lg border border-zem-border bg-zem-bg p-2">
                                    @foreach(\App\Http\Controllers\HotelGuestServiceController::DEPARTMENTS as $department)
                                        <option value="{{ $department }}" @selected(($restaurant->settings['guest_services_routing'][$key] ?? $team) === $department)>{{ ucfirst($department) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                        <button class="w-fit rounded-lg bg-zem-red px-4 py-2 font-bold text-white">Save Guest Services</button>
                    </form>
                </details>
            @endif
        </article>
    @endforeach
</div>
<div class="mt-5">{{ $restaurants->links() }}</div>
<script>
    document.addEventListener('click', function(event) {
        const toggle = event.target.closest('[data-password-toggle]');
        if (! toggle) return;
        const form = toggle.closest('[data-password-form]');
        const fields = form.querySelector('[data-password-fields]');
        const input = form.querySelector('[data-password-input]');
        fields.classList.toggle('hidden');
        input.disabled = fields.classList.contains('hidden');
        if (! input.disabled) input.focus();
    });
    const accountSearch = document.getElementById('hotel-account-search');
    const accountType = document.getElementById('hotel-account-type');
    function filterAccounts() {
        const query = accountSearch.value.trim().toLowerCase();
        let matches = 0;
        document.querySelectorAll('#restaurant-list > article').forEach(card => {
            const visible = (!accountType.value || card.dataset.accountType === accountType.value)
                && card.dataset.accountSearch.toLowerCase().includes(query);
            card.hidden = !visible;
            if (visible) matches++;
        });
        document.getElementById('hotel-account-empty').hidden = matches > 0;
    }
    accountSearch.addEventListener('input', filterAccounts);
    accountType.addEventListener('change', filterAccounts);
    filterAccounts();
</script>
@endsection
