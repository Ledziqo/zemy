@extends('layouts.app', [
    'guestAppearance' => !empty($restaurant->settings['guest_appearance']) ? \App\Support\GuestAppearance::colors($restaurant) : null,

    'title' => $restaurant->name.' Menu - '.$table->displayLabel().' | ZemTab',
    'description' => 'View the digital QR menu for '.$restaurant->name.'. '.$table->displayLabel().'.',
    'keywords' => $restaurant->name.' menu, QR menu, '.$restaurant->locationLabel().' ordering, ZemTab',
    'canonical' => route('menu.show', [$restaurant->slug, $table->table_number]),
    'ogType' => 'website',
    'ogImage' => $restaurant->cover_image_path ? asset($restaurant->cover_image_path) : asset('logo/zemtab-pantone-1795-c-icon-text-transparent.png'),
    'robots' => 'index, follow',
    'accentColor' => $restaurant->primary_color,
    'offlineMenu' => true,
    'alpine' => true,
])

@section('content')
@if($table && $restaurant->guestServicesEnabled() && $table->isRoomServicePoint())
    <div class="mx-auto max-w-2xl px-4 py-2">
        <a class="font-bold text-zem-gold" href="{{ route('hotel.guest.show', [$restaurant->slug, $table->table_number]) }}">&larr; {{ __('Back to Guest Room') }}</a>
    </div>
@endif

@php
    $settings = $restaurant->settings ?? [];
    $enabledPaymentMethods = $settings['payment_methods'] ?? ['cash', 'telebirr', 'cbe'];
    $logoUrl = $restaurant->logo_path ? (\Illuminate\Support\Str::startsWith($restaurant->logo_path, ['http://', 'https://', 'uploads/']) ? (str_starts_with($restaurant->logo_path, 'uploads/') ? asset($restaurant->logo_path) : $restaurant->logo_path) : asset('storage/'.$restaurant->logo_path)) : null;
    $placeTitle = $restaurant->locationLabelTitle();
    $allPaymentMethods = [
        'cash' => ['label' => 'Cash', 'logo' => null, 'account_field' => null, 'qr_field' => null],
        'telebirr' => ['label' => 'Telebirr', 'logo' => asset('bank-logos/telebirr.png'), 'account_field' => 'telebirr_number', 'qr_field' => 'telebirr_qr_path'],
        'cbe' => ['label' => 'CBE', 'logo' => asset('bank-logos/cbe.png'), 'account_field' => 'cbe_account_number', 'qr_field' => 'cbe_qr_path'],
        'awash' => ['label' => 'Awash Bank', 'logo' => asset('bank-logos/awash.jpg'), 'account_field' => 'awash_account_number', 'qr_field' => 'awash_qr_path'],
        'abyssinia' => ['label' => 'Bank of Abyssinia', 'logo' => asset('bank-logos/abyssinia.jpg'), 'account_field' => 'abyssinia_account_number', 'qr_field' => 'abyssinia_qr_path'],
    ];
    $activePaymentMethods = collect($allPaymentMethods)->filter(fn ($m, $key) => in_array($key, $enabledPaymentMethods, true));
@endphp
@php
    $guestImageIndex = 0;
    $guestSearchItems = $categories->flatMap(fn ($category) => $category->menuItems->map(fn ($item) => ['category' => $category->id, 'name' => $item->name, 'description' => $item->description ?? '']))->values();
@endphp
@include('menu.browser-assets')
<main x-data="{ ...menuCart({ labels: { sendingRequest: @js(__('Sending your request…')), requestFailed: @js(__('Request could not be confirmed. Check your connection and try again, or ask staff directly.')) }, menuItems: @js($guestSearchItems), cartKey: @js('zemtab-cart:'.$restaurant->id.':'.$table->table_number), paymentDetails: {}, serviceChargePercentage: {{ (float) ($settings['service_charge_percentage'] ?? 0) }}, vatPercentage: {{ (float) ($settings['vat_percentage'] ?? 0) }} }), paymentOpen: false, selectedPayment: null, selectedItem: null, selectedQuantity: 1 }" @keydown.escape.window="selectedItem = null; open = false; paymentOpen = false" :style="count() > 0 ? '--guest-cart-space: 92px' : '--guest-cart-space: 24px'" class="guest-menu guest-ordering guest-bottom-actions min-h-screen bg-neutral-100 pb-28 text-zem-ink">
    <header class="sticky top-0 z-30 border-b border-black/10 bg-white/95 px-4 py-3 shadow-sm backdrop-blur">
        <div class="mx-auto max-w-5xl">
            <div class="flex items-center justify-between gap-3">
                <div class="guest-venue-brand flex min-w-0 items-center gap-3">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $restaurant->name }} logo" class="guest-venue-logo h-14 w-14 shrink-0 rounded-xl border border-black/10 bg-white object-contain p-1">
                    @else
                        <div class="guest-venue-logo grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-black text-xl font-extrabold text-white">{{ strtoupper(substr($restaurant->name, 0, 1)) }}</div>
                    @endif
                    <div class="guest-venue-copy min-w-0">
                        <p class="text-xs font-extrabold uppercase tracking-widest text-zem-gold">{{ $table->displayLabel() }}</p>
                        <h1 class="truncate font-display text-2xl font-extrabold">{{ $restaurant->name }}</h1>
                        <p class="truncate text-sm text-neutral-500">{{ $restaurant->location ?: __('Digital menu') }}</p>
                    </div>
                </div>
                <button type="button" @click="open = true" class="rounded-xl bg-black px-4 py-3 text-sm font-extrabold text-white">
                    {{ __('Cart') }} <span x-text="count()"></span>
                </button>
            </div>
            <label class="js-only mt-3 block">
                <span class="sr-only">{{ __('Search menu') }}</span>
                <input type="search" x-model="menuSearch" placeholder="{{ __('Search the menu...') }}" class="w-full rounded-xl border border-black/10 bg-neutral-100 px-4 py-3 text-sm font-semibold outline-none transition focus:border-zem-gold focus:bg-white">
            </label>
            <div class="js-only mt-3 flex min-w-0 items-center gap-2">
                <nav aria-label="{{ __('Menu categories') }}" class="flex min-w-0 flex-1 gap-2 overflow-x-auto pb-1">
                    <button type="button" :aria-pressed="activeCategory === 'all'" @click="activeCategory = 'all'" :class="activeCategory === 'all' ? 'bg-zem-gold text-white' : 'border border-black/10 bg-white text-neutral-700'" class="whitespace-nowrap rounded-full px-4 py-2 text-sm font-extrabold transition">{{ __('All') }}</button>
                    @foreach($categories as $category)
                        @php($categoryLabel = match (strtolower(trim($category->name))) { 'food' => __('Food'), 'drinks' => __('Drinks'), default => $category->name })
                        <button type="button" :aria-pressed="activeCategory === 'cat-{{ $category->id }}'" @click="activeCategory = 'cat-{{ $category->id }}'" :class="activeCategory === 'cat-{{ $category->id }}' ? 'bg-zem-gold text-white' : 'border border-black/10 bg-white text-neutral-700'" class="whitespace-nowrap rounded-full px-4 py-2 text-sm font-extrabold transition">{{ $categoryLabel }}</button>
                    @endforeach
                </nav>
                <form method="post" action="{{ route('locale.update') }}" class="shrink-0">@csrf
                    <label for="menu-locale" class="sr-only">{{ __('Language') }}</label>
                    <select id="menu-locale" name="locale" onchange="this.form.submit()" class="max-w-28 rounded-full border border-black/10 bg-white px-3 py-2 text-xs font-bold text-black shadow-sm outline-none">
                        @foreach(['en' => 'English', 'am' => 'አማርኛ', 'ar' => 'العربية', 'zh' => '中文'] as $localeCode => $localeLabel)
                            <option value="{{ $localeCode }}" @selected(app()->getLocale() === $localeCode)>{{ $localeLabel }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>
    </header>
    <section class="mx-auto max-w-5xl px-4 py-4">
        @if(session('success'))<div role="status" class="mb-4 rounded-xl bg-zem-green px-4 py-3 text-sm font-bold text-white">{{ session('success') }}</div>@endif
        @if($errors->any())<div role="alert" class="mb-4 rounded-xl bg-red-600 px-4 py-3 text-sm font-bold text-white">{{ $errors->first() }}</div>@endif
    </section>
    <nav class="guest-actions" aria-label="{{ __('Guest services') }}">
        <div class="guest-actions-inner" style="--guest-action-count:{{ $activePaymentMethods->isNotEmpty() ? 3 : 2 }}">
            @foreach(['call_waiter' => ['bell', $restaurant->staffRequestLabel()], 'request_bill' => ['receipt', 'Request Bill']] as $requestType => $requestButton)
            <form @submit.prevent="sendRequest($event)" method="post" action="{{ route('service-requests.store', [$restaurant->slug, $table->table_number]) }}">@csrf<input type="hidden" name="type" value="{{ $requestType }}"><button :disabled="requestBusy || requestCooling(@js($requestType))" class="guest-action-button"><x-ui-icon :name="$requestButton[0]"/><span x-text="requestCooling(@js($requestType)) ? @js(__('Request sent')) : @js(__($requestButton[1]))">{{ __($requestButton[1]) }}</span></button></form>
            @endforeach
            @if($activePaymentMethods->isNotEmpty())<button type="button" @click="paymentOpen = true; selectedPayment = null" class="guest-action-button guest-payment-action js-only"><x-ui-icon name="wallet"/><span>{{ __('Payment') }}</span></button>@endif
        </div>
    </nav>
    <div class="guest-toast" x-show="requestMessage" x-cloak><p role="status" x-text="requestMessage"></p><button type="button" @click="requestMessage = ''" aria-label="{{ __('Dismiss') }}">{{ __('Close') }}</button></div>

    {{-- Payment Methods Modal --}}
    @if($activePaymentMethods->isNotEmpty())
    <div x-show="paymentOpen" x-effect="guestDialogState($el, !!paymentOpen)" role="dialog" aria-modal="true" aria-label="Payment methods" x-cloak class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm" @click.self="paymentOpen=false">
        <div class="absolute bottom-0 max-h-[92vh] w-full overflow-y-auto rounded-t-3xl bg-white p-4 text-zem-ink shadow-2xl">
            <div class="mx-auto max-w-3xl">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-2xl font-extrabold">{{ __('Payment') }}</h2>
                    <button type="button" @click="paymentOpen=false" class="rounded-lg border border-black/10 px-3 py-2 font-bold">{{ __('Close') }}</button>
                </div>

                {{-- Step 1: Select payment method --}}
                <div x-show="selectedPayment === null" class="mt-5">
                    <p class="text-sm text-neutral-500">{{ __('Choose a payment method to see account details and QR code.') }}</p>
                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach($activePaymentMethods as $method => $meta)
                            <button type="button" @click="selectedPayment = '{{ $method }}'" class="flex items-center gap-3 rounded-2xl border border-black/10 bg-neutral-50 p-4 text-left transition hover:border-zem-gold hover:bg-zem-gold/10">
                                @if($meta['logo'])
                                    <img src="{{ $meta['logo'] }}" alt="{{ $meta['label'] }} logo" class="h-12 w-12 shrink-0 rounded-lg border border-black/10 bg-white object-contain p-1">
                                @else
                                    <div class="grid h-12 w-12 shrink-0 place-items-center rounded-lg border border-black/10 bg-white text-xl font-extrabold">$</div>
                                @endif
                                <div class="min-w-0">
                                    <p class="font-extrabold">{{ $meta['label'] }}</p>
                                    @if($method === 'cash')
                                        <p class="text-sm text-neutral-500">{{ __('Pay with cash when staff brings your order or bill.') }}</p>
                                    @else
                                        <p class="text-sm text-neutral-500">{{ __('Transfer to') }} {{ $meta['label'] }} {{ __('and show proof to staff.') }}</p>
                                    @endif
                                </div>
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Step 2: Show account details + QR for selected method --}}
                <div x-show="selectedPayment !== null" class="mt-5">
                    <button type="button" @click="selectedPayment = null" class="mb-4 inline-flex items-center gap-1 text-sm font-bold text-zem-gold">&larr; {{ __('Back to methods') }}</button>
                    @foreach($activePaymentMethods as $method => $meta)
                        <div x-show="selectedPayment === '{{ $method }}'">
                            <div class="flex items-center gap-3 rounded-2xl border border-black/10 bg-neutral-50 p-4">
                                @if($meta['logo'])
                                    <img src="{{ $meta['logo'] }}" alt="{{ $meta['label'] }} logo" class="h-16 w-16 shrink-0 rounded-lg border border-black/10 bg-white object-contain p-2">
                                @else
                                    <div class="grid h-16 w-16 shrink-0 place-items-center rounded-lg border border-black/10 bg-white text-2xl font-extrabold">$</div>
                                @endif
                                <div>
                                    <p class="text-xs font-extrabold uppercase tracking-widest text-zem-gold">{{ __('Selected method') }}</p>
                                    <p class="font-display text-xl font-extrabold">{{ $meta['label'] }}</p>
                                </div>
                            </div>

                            @if($method === 'cash')
                                <div class="mt-4 rounded-xl border border-black/10 bg-neutral-50 p-4">
                    <p class="font-extrabold">{{ __('Cash payment') }}</p>
                    <p class="mt-2 text-sm text-neutral-600">{{ __('Pay with cash when staff brings your order or bill. Request bill to call a staff member to confirm your final amount.') }}</p>
                                </div>
                            @else
                                @php($accountNumber = $settings[$meta['account_field']] ?? null)
                                @php($qrPath = $settings[$meta['qr_field']] ?? null)
                                @php($qrUrl = ! empty($qrPath) ? asset($qrPath) : null)
                                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                    <div class="rounded-xl border border-black/10 bg-neutral-50 p-4">
                                        <p class="text-xs font-extrabold uppercase tracking-widest text-zem-gold">{{ __('Account number') }}</p>
                                        <p class="mt-2 break-words text-lg font-extrabold">{{ $accountNumber ?? 'Ask staff for the account number.' }}</p>
                                        @if(filled($accountNumber))
                                            <div x-data="{ copied: false, failed: false }" class="mt-3">
                                                <button type="button" class="rounded-lg border border-black/20 bg-white px-3 py-2 text-sm font-bold" @click="failed = false; try { await navigator.clipboard.writeText(@js((string) $accountNumber)); copied = true; setTimeout(() => copied = false, 2500); } catch (error) { failed = true; }" x-text="copied ? @js(__('Copied!')) : @js(__('Copy account number'))">{{ __('Copy account number') }}</button>
                                                <p x-show="failed" x-cloak role="status" class="mt-2 text-sm text-neutral-600">{{ __('Could not copy. Press and hold the account number to copy it.') }}</p>
                                                <span class="sr-only" role="status" x-text="copied ? @js(__('Account number copied')) : ''"></span>
                                            </div>
                                        @endif
                                        <p class="mt-3 text-sm text-neutral-600">Transfer to this {{ $meta['label'] }} account, then show your payment screenshot to staff for confirmation.</p>
                                    </div>
                                    <div class="rounded-xl border border-black/10 bg-neutral-50 p-4">
                                        <p class="text-xs font-extrabold uppercase tracking-widest text-zem-gold">{{ __('Payment QR') }}</p>
                                        @if($qrUrl)
                                            <img src="{{ $qrUrl }}" alt="{{ $meta['label'] }} payment QR" class="mt-2 h-40 w-40 rounded-lg border border-black/10 bg-white object-contain p-2">
                                            <p class="mt-2 text-xs text-neutral-500">{{ __('Scan this QR code with your banking app to pay.') }}</p>
                                        @else
                                            <div class="mt-2 grid h-40 w-40 place-items-center rounded-lg border border-black/10 bg-white p-2 text-center text-xs font-bold text-neutral-500">{{ __('QR not added') }}</div>
                                        @endif
                                    </div>
                                </div>

                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    @endif

    <section id="all" class="mx-auto max-w-5xl space-y-8 px-4">
        @foreach($categories as $category)
            @php($categoryLabel = match (strtolower(trim($category->name))) { 'food' => __('Food'), 'drinks' => __('Drinks'), default => $category->name })
            <section id="cat-{{ $category->id }}" x-show="categoryVisible({{ $category->id }}) && categoryHasVisibleItems({{ $category->id }})" class="scroll-mt-28">
                <h2 class="mb-3 font-display text-2xl font-extrabold">{{ $categoryLabel }}</h2>
                <div class="{{ $restaurant->menuPhotosEnabled() ? 'guest-photo-grid grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4' : 'space-y-3' }}">
                    @foreach($category->menuItems as $item)
                        @php($imageUrl = $restaurant->menuPhotosEnabled() ? \App\Support\MenuImage::url($item->image_path) : null)
                        @php($webpImageUrl = $restaurant->menuPhotosEnabled() ? \App\Support\MenuImage::webpUrl($item->image_path) : null)
                        <article x-show="itemVisible({{ $category->id }}, @js($item->name), @js($item->description ?? ''))" class="guest-item-card overflow-hidden rounded-2xl border border-black/10 bg-white shadow-sm" itemscope itemtype="https://schema.org/MenuItem">
                            @if($restaurant->menuPhotosEnabled())
                            <button type="button" @click="selectedItem = { id: {{ $item->id }}, name: @js($item->name), description: @js($item->description ?? ''), price: {{ (float) $item->price }}, image: @js($imageUrl), available: {{ $item->is_available ? 'true' : 'false' }} }; selectedQuantity = 1" class="block aspect-square w-full bg-neutral-200 text-left" aria-label="View {{ $item->name }} details">
                                @if($imageUrl)
                                    <picture>
                                        @if($webpImageUrl)<source srcset="{{ $webpImageUrl }}" type="image/webp" sizes="(max-width: 640px) 46vw, (max-width: 1024px) 31vw, 240px">@endif
                                        <img src="{{ $imageUrl }}" alt="{{ $item->name }}" width="480" height="480" sizes="(max-width: 640px) 46vw, (max-width: 1024px) 31vw, 240px" class="h-full w-full object-cover" loading="{{ $guestImageIndex++ < 2 ? 'eager' : 'lazy' }}" decoding="async">
                                    </picture>
                                @else
                                    <div class="grid h-full place-items-center text-5xl font-extrabold text-white" style="background: linear-gradient(135deg, #111, var(--zem-accent));">{{ strtoupper(substr($item->name, 0, 1)) }}</div>
                                @endif
                            </button>
                            @endif
                            <div class="guest-item-copy p-3">
                                <div class="guest-item-summary">
                                    <button type="button" @click="selectedItem = { id: {{ $item->id }}, name: @js($item->name), description: @js($item->description ?? ''), price: {{ (float) $item->price }}, image: @js($imageUrl), available: {{ $item->is_available ? 'true' : 'false' }} }; selectedQuantity = 1" class="text-left font-extrabold leading-tight hover:text-zem-gold" itemprop="name">{{ $item->name }}</button>
                                    <p class="mt-1 line-clamp-2 text-xs text-neutral-500" itemprop="description">{{ $item->description }}</p>
                                </div>
                                <p class="mt-2 font-extrabold text-zem-gold" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
                                    <span itemprop="price" content="{{ $item->price }}">{{ number_format($item->price, (float) $item->price == floor((float) $item->price) ? 0 : 2) }}</span>
                                    <span itemprop="priceCurrency" content="ETB">ETB</span>
                                </p>
                                @if($item->is_available)
                                    <button type="button" @click="selectedItem = { id: {{ $item->id }}, name: @js($item->name), description: @js($item->description ?? ''), price: {{ (float) $item->price }}, image: @js($imageUrl), available: true }; selectedQuantity = 1" class="js-only mt-3 w-full rounded-xl bg-black px-3 py-3 text-sm font-extrabold text-white">{{ __('View & add') }}</button>
                                @else
                                    <span class="mt-3 block rounded-xl bg-red-100 px-3 py-3 text-center text-sm font-extrabold text-red-700">Unavailable</span>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
        <div x-show="!hasVisibleItems()" x-cloak class="guest-empty" role="status"><h2>{{ __('No matching dishes') }}</h2><p>{{ __('Try another name or browse all categories.') }}</p><button type="button" @click="resetSearch()">{{ __('Show all items') }}</button></div>
    </section>

    <div x-show="selectedItem" x-effect="guestDialogState($el, !!selectedItem)" x-cloak class="fixed inset-0 z-50 grid place-items-end bg-black/70 p-0 backdrop-blur-sm sm:place-items-center sm:p-4" @click.self="selectedItem = null" role="dialog" aria-modal="true" aria-label="Menu item details">
        <section class="max-h-[94vh] w-full max-w-xl overflow-y-auto rounded-t-3xl bg-white text-zem-ink shadow-2xl sm:rounded-3xl" @click.stop>
            <template x-if="selectedItem">
                <div>
                    <div class="relative {{ $restaurant->menuPhotosEnabled() ? 'aspect-[4/3] bg-neutral-200' : 'h-16' }}">
                        @if($restaurant->menuPhotosEnabled())
                        <template x-if="selectedItem.image"><img :src="selectedItem.image" :alt="selectedItem.name" class="h-full w-full object-cover"></template>
                        <template x-if="!selectedItem.image"><div class="grid h-full place-items-center bg-black text-7xl font-extrabold text-white" x-text="selectedItem.name.slice(0, 1).toUpperCase()"></div></template>
                        @endif
                        <button type="button" @click="selectedItem = null" class="absolute right-3 top-3 rounded-full bg-black/75 px-4 py-2 font-bold text-white">Close</button>
                    </div>
                    <div class="p-5 sm:p-6">
                        <div class="flex items-start justify-between gap-4">
                            <h2 class="font-display text-2xl font-extrabold" x-text="selectedItem.name"></h2>
                            <p class="shrink-0 font-extrabold text-zem-gold" x-text="money(selectedItem.price)"></p>
                        </div>
                        <p class="mt-3 whitespace-pre-line text-sm leading-6 text-neutral-600" x-text="selectedItem.description || 'No description provided.'"></p>
                        <template x-if="selectedItem.available">
                            <div class="guest-item-add mt-6 flex items-center justify-between gap-4">
                                <div class="flex items-center gap-3 rounded-xl border border-black/10 p-1">
                                    <button type="button" @click="selectedQuantity = Math.max(1, selectedQuantity - 1)" class="h-11 w-11 rounded-lg border border-black/10 text-xl font-bold" aria-label="Decrease quantity">−</button>
                                    <span class="w-8 text-center font-extrabold" x-text="selectedQuantity"></span>
                                    <button type="button" @click="selectedQuantity = Math.min(50, selectedQuantity + 1)" class="h-11 w-11 rounded-lg border border-black/10 text-xl font-bold" aria-label="Increase quantity">+</button>
                                </div>
                                <button type="button" @click="add(selectedItem, selectedQuantity); selectedItem = null" class="flex-1 rounded-xl bg-black px-4 py-4 font-extrabold text-white">Add to order · <span x-text="money(selectedItem.price * selectedQuantity)"></span></button>
                            </div>
                        </template>
                        <p x-show="!selectedItem.available" class="mt-5 rounded-xl bg-red-100 px-4 py-3 text-center font-extrabold text-red-700">Currently unavailable</p>
                    </div>
                </div>
            </template>
        </section>
    </div>

    <button type="button" @click="open = true" x-show="count() > 0" class="guest-cart-dock js-only fixed bottom-4 left-1/2 z-40 flex w-[calc(100%-2rem)] max-w-3xl -translate-x-1/2 items-center justify-between rounded-2xl bg-black px-5 py-4 font-extrabold text-white shadow-2xl shadow-black/40">
        <span x-text="count() + ' item(s)'"></span><span class="text-zem-gold" x-text="money(finalTotal())"></span>
    </button>

    <div x-show="open" x-effect="guestDialogState($el, !!open)" role="dialog" aria-modal="true" aria-label="Your order" x-cloak class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm" @click.self="open=false">
        <form method="post" action="{{ route('orders.store', [$restaurant->slug, $table->table_number]) }}" @submit="syncForm($event)" class="absolute bottom-0 max-h-[92vh] w-full overflow-y-auto rounded-t-3xl bg-white p-4 text-zem-ink shadow-2xl">
            @csrf
            <div class="mx-auto max-w-3xl">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-2xl font-extrabold">{{ __('Checkout') }}</h2>
                    <button type="button" @click="open=false" class="rounded-lg border border-black/10 px-3 py-2 font-bold">{{ __('Close') }}</button>
                </div>

                <template x-if="items.length === 0"><p class="mt-5 rounded-xl bg-neutral-100 p-4 text-sm text-neutral-500">{{ __('Your cart is empty.') }}</p></template>
                <template x-for="item in items" :key="item.id">
                    <div class="mt-4 rounded-2xl border border-black/10 bg-neutral-50 p-3">
                        <div class="flex items-center justify-between gap-3">
                            <div><p class="font-extrabold" x-text="item.name"></p><p class="text-sm text-neutral-500" x-text="money(item.price)"></p></div>
                            <div class="flex items-center gap-2"><button type="button" @click="dec(item.id)" aria-label="Decrease quantity" class="h-11 w-11 rounded-lg border border-black/10 font-bold">−</button><span class="w-7 text-center font-bold" x-text="item.quantity"></span><button type="button" @click="add(item)" aria-label="Increase quantity" :disabled="item.quantity >= 50" class="h-11 w-11 rounded-lg border border-black/10 font-bold">+</button></div>
                        </div>
                        <input :aria-label="'Note for ' + item.name" maxlength="1000" @input.debounce.250ms="persistCart()" x-model="item.note" placeholder="{{ __('Special note for this item') }}" class="mt-3 w-full rounded-lg border border-black/10 px-3 py-3 text-sm outline-none focus:border-zem-gold">
                    </div>
                </template>

                <div class="mt-5 grid gap-3">
                    <textarea aria-label="Order note" maxlength="2000" name="note" rows="3" placeholder="{{ __('Order note') }}" class="rounded-lg border border-black/10 px-3 py-3 outline-none focus:border-zem-gold"></textarea>
                    <div id="cart-fields"></div>
                    <div class="rounded-xl bg-neutral-100 p-4">
                        <div class="flex items-center justify-between text-sm font-bold text-neutral-600"><span>{{ __('Items total') }}</span><span x-text="money(total())"></span></div>
                        <div x-show="serviceChargePercentage > 0" class="mt-2 flex items-center justify-between text-sm"><span>{{ __('Service charge') }} (<span x-text="serviceChargePercentage"></span>%)</span><span x-text="money(total() * serviceChargePercentage / 100)"></span></div>
                        <div x-show="vatPercentage > 0" class="mt-2 flex items-center justify-between text-sm"><span>{{ __('VAT') }} (<span x-text="vatPercentage"></span>%)</span><span x-text="money(total() * vatPercentage / 100)"></span></div>
                        <div class="mt-3 flex items-center justify-between border-t border-black/10 pt-3 text-lg font-extrabold"><span>{{ __('Final total') }}</span><span x-text="money(finalTotal())"></span></div>
                    </div>
                    <button class="rounded-xl bg-zem-gold py-4 font-extrabold text-white" :disabled="items.length === 0 || submitting" x-text="submitting ? 'Sending order…' : @js(__('Place order'))">{{ __('Place order') }}</button>
                </div>
            </div>
        </form>
    </div>
@include('menu.powered-by')
</main>

<noscript><div class="mx-auto mb-4 max-w-5xl rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-bold text-amber-900">You can browse the menu and call staff here. Enable JavaScript to build and submit an order.</div></noscript>
<div id="connection-status" class="fixed bottom-3 left-1/2 z-50 hidden -translate-x-1/2 rounded-full bg-black px-4 py-2 text-xs font-bold text-white shadow-xl" role="status"></div>

<script>
const connectionStatus = document.getElementById('connection-status');
function updateConnectionStatus() {
    if (!connectionStatus) return;
    const offline = !navigator.onLine;
    connectionStatus.textContent = offline ? 'Offline: browsing is available, but ordering needs connection.' : '';
    connectionStatus.classList.toggle('hidden', !offline);
}
window.addEventListener('online', updateConnectionStatus);
window.addEventListener('offline', updateConnectionStatus);
updateConnectionStatus();


</script>
@endsection
