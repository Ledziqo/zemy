@php
    $isAdmin = request()->is('admin/*');
    $dashboardRestaurant = $isAdmin ? null : auth()->user()?->restaurant;
    $placePlural = $dashboardRestaurant?->locationLabelTitle(true) ?? 'Tables';
    $dashboardLogoUrl = $dashboardRestaurant?->logo_path
        ? (\Illuminate\Support\Str::startsWith($dashboardRestaurant->logo_path, ['http://', 'https://', 'uploads/'])
            ? (str_starts_with($dashboardRestaurant->logo_path, 'uploads/') ? asset($dashboardRestaurant->logo_path) : $dashboardRestaurant->logo_path)
            : asset('storage/'.$dashboardRestaurant->logo_path))
        : null;
    if (! $dashboardLogoUrl && $dashboardRestaurant?->slug === 'ginashotel') {
        $dashboardLogoUrl = asset('uploads/restaurants/ginas-hotel-logo.svg');
    }
    $zemtabBrandBadge = $dashboardRestaurant?->zemtabBrandBadge();

    $staffRole = session('staff_profile_role', 'owner_manager');
    $profileName = session('staff_profile_name', 'Owner/Manager');
    $accountLabel = $isAdmin ? __('Admin') : ($dashboardRestaurant?->name ?? __('Restaurant')) . ' - ' . ($staffRole === 'owner_manager' ? __('Owner/Manager') : ($staffRole === 'cashier' ? __('Cashier') : __('Kitchen')));
    $isHotelWorkspace = $dashboardRestaurant && ($dashboardRestaurant->isHotel() || $dashboardRestaurant->isBoth());
    $staffDepartment = request()->attributes->get('staff_profile')?->guest_service_department;
    $supportedLocales = ['en' => 'English', 'am' => 'አማርኛ', 'ar' => 'العربية', 'zh' => '中文'];

    $pageDescription = match(request()->route()?->getName()) {
        'restaurant.menus.index' => 'Manage menus and choose which QR cards open them.',
        'restaurant.menu-items.index' => 'Keep your dishes, prices and availability up to date.',
        'restaurant.categories.index' => 'Organise your menu so guests can find their favourites.',
        'restaurant.tables.index' => 'Design your QR cards and prepare a printout in a few simple steps.',
        'restaurant.settings.edit' => request()->boolean('information_board') ? 'A helpful, beautifully presented guide for your guests.' : 'Make ZemTab work for your venue and your team.',
        'restaurant.dashboard' => '',
        'restaurant.orders.index' => $isHotelWorkspace ? 'Manage room service orders, staff calls and bill requests.' : 'Stay on top of every order and guest request.',
        'restaurant.hotel-services' => 'Handle room requests, Do Not Disturb and guest access.',
        'restaurant.analytics' => 'Understand your sales and discover what guests love.',
        'restaurant.staff-profiles.index' => 'Give every team member the right tools and access.',
        'restaurant.cashier-reports' => 'Review your team collections and payment activity.',
        default => '',
    };
    $links = $isAdmin
        ? [
            ['Overview', route('admin.dashboard')],
            ['Hotel Accounts', route('admin.restaurants.index')],
            ['Demo Requests', route('admin.demo-requests.index')],
            ['Billing / Subscriptions', route('admin.billing.index')],
            ['Payment Settings', route('admin.payment-settings.index')],
            ['Database', route('admin.database')],
        ]
        : ($staffRole === 'cashier'
            ? [
                [__('Work Board'), route('restaurant.orders.index')],
            ]
            : ($staffRole === 'kitchen'
                ? [
                    [__('Work Board'), route('restaurant.orders.index')],
                ]
                : [
                    [__('Overview'), route('restaurant.dashboard')],
                    [__('Analytics'), route('restaurant.analytics')],
                    [__('Work Board'), route('restaurant.orders.index')],
                    [__('Cashier Reports'), route('restaurant.cashier-reports')],
                    [__('Menus'), route('restaurant.menus.index')],
                    [__('Menu Items'), route('restaurant.menu-items.index')],
                    [__('Categories'), route('restaurant.categories.index')],
                    [__('QR Studio'), route('restaurant.tables.index')],
                    [__('Staff Profiles'), route('restaurant.staff-profiles.index')],
                    [__('Settings'), route('restaurant.settings.edit')],
                ]
            )
        );
    if (! $isAdmin && $dashboardRestaurant?->isMenuOnly()) {
        $links = [
            [__('Menus'), route('restaurant.menus.index')],
                    [__('Menu Items'), route('restaurant.menu-items.index')],
            [__('Categories'), route('restaurant.categories.index')],
            [__('QR Studio'), route('restaurant.tables.index')],
            [__('Settings'), route('restaurant.settings.edit')],
        ];
    }
    if (!$isAdmin && $dashboardRestaurant?->isMenuOnly() && $staffRole === 'cashier') {
        $links = [];
    }
    if (!$isAdmin && $dashboardRestaurant?->guestServicesEnabled() &&
        ($staffRole === 'owner_manager' || ($staffRole === 'cashier' && request()->attributes->get('staff_profile')?->guest_service_department))) {
        $links[] = [__('Guest Services'), route('restaurant.hotel-services')];
    }
    if (!$isAdmin && $staffRole === 'owner_manager' && $dashboardRestaurant?->reviewsEnabled()) {
        $links[] = [__('Guest reviews'), route('restaurant.reviews.index')];
    }
    if (!$isAdmin && $staffRole === 'owner_manager' && $dashboardRestaurant?->informationBoardEnabled()) {
        $qrIndex = collect($links)->search(fn ($link) => $link[1] === route('restaurant.tables.index'));
        array_splice($links, $qrIndex === false ? count($links) : $qrIndex + 1, 0, [
            [__('Information board'), route('restaurant.settings.edit', ['information_board' => 1])],
        ]);
    }
    if (!$isAdmin) {
        $settingsIndex = collect($links)->search(fn ($link) => $link[1] === route('restaurant.settings.edit'));
        if ($settingsIndex !== false) {
            $settingsLink = array_splice($links, $settingsIndex, 1);
            $links[] = $settingsLink[0];
        }
    }
    $navGroups = [];
    foreach ($links as [$label, $url]) {
        $path = parse_url($url, PHP_URL_PATH);
        if ($isAdmin) {
            $group = match (true) {
                str_contains($path, 'billing'), str_contains($path, 'subscriptions'), str_contains($path, 'payments'), str_contains($path, 'payment-settings') => 'Billing',
                str_contains($path, 'database') => 'Maintenance',
                default => 'Hotel operations',
            };
        } elseif (!$isHotelWorkspace || $staffRole !== 'owner_manager') {
            $group = $staffRole === 'owner_manager' ? 'Workspace' : 'Your work';
        } else {
            $group = match (true) {
                str_contains($url, 'information_board=1'), str_contains($path, '/menus'), str_contains($path, 'menu-items'),
                str_contains($path, 'categories'), str_contains($path, 'tables'), str_contains($path, '/reviews') => 'Guest content & QR',
                str_contains($path, 'staff-profiles'), str_contains($path, 'settings') => 'Hotel setup',
                str_contains($path, 'analytics'), str_contains($path, 'cashier-reports') => 'Reports',
                default => 'Daily work',
            };
        }
        if ($isHotelWorkspace && str_contains($path, '/orders')) $label = __('Room service orders');
        $navGroups[$group][] = [$label, $url];
    }
    $dailyWork = $navGroups['Daily work'] ?? [];
    $guestServicesIndex = collect($dailyWork)->search(fn ($link) => $link[1] === route('restaurant.hotel-services'));
    if ($guestServicesIndex !== false) {
        $guestServicesLink = array_splice($dailyWork, $guestServicesIndex, 1)[0];
        array_splice($dailyWork, 1, 0, [$guestServicesLink]);
        $navGroups['Daily work'] = $dailyWork;
    }
    if ($isHotelWorkspace && $staffRole === 'owner_manager') {
        $navGroups = array_replace(array_intersect_key(array_fill_keys(['Daily work','Guest content & QR','Reports','Hotel setup'], []), $navGroups), $navGroups);
    }
    if ($staffDepartment && isset($navGroups['Your work'])) {
        $work = $navGroups['Your work'];
        $index = collect($work)->search(fn ($link) => $link[1] === route('restaurant.hotel-services'));
        if ($index !== false) array_unshift($work, array_splice($work, $index, 1)[0]);
        $navGroups['Your work'] = $work;
    }
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="googlebot" content="noindex, nofollow">
    <title>{{ $title ?? ($heading ?? 'Dashboard').' · ZemTab' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('logo/zemtab-pantone-1795-c-icon-transparent.png') }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <script>
        (() => {
            let saved;
            try { saved = localStorage.getItem('zemtabTheme'); } catch (_) {}
            const dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.classList.toggle('dark', dark);
        })();
    </script>
    @include('components.frontend-assets', ['alpine' => true])
    <style>
        :root{--zem-bg:248 250 252;--zem-card:255 255 255;--zem-text:0 0 0;--zem-muted:71 84 103;--zem-border:216 224 231;--zem-soft:238 243 247;color-scheme:light}
        .dark{--zem-bg:15 17 21;--zem-card:24 27 34;--zem-text:245 247 250;--zem-muted:167 176 190;--zem-border:48 53 65;--zem-soft:32 36 45;color-scheme:dark}
        .dark .bg-white{background-color:rgb(var(--zem-card))!important}.dark .bg-neutral-50,.dark .bg-neutral-100{background-color:rgb(var(--zem-soft))!important}.dark .text-black,.dark .text-neutral-700{color:rgb(var(--zem-text))!important}.dark .text-neutral-500,.dark .text-neutral-600{color:rgb(var(--zem-muted))!important}
        [x-cloak]{display:none!important}
        input,select,textarea,button{font-size:16px}
        input:not([type="color"]):not([type="checkbox"]):not([type="radio"]),select,textarea{background-color:rgb(var(--zem-card));color:rgb(var(--zem-text))}
        @keyframes slide-in{from{opacity:0;transform:translateY(-12px)}to{opacity:1;transform:translateY(0)}}
        .animate-slide-in{animation:slide-in .4s ease-out}
        :focus-visible{outline:3px solid #D22630;outline-offset:3px}
        .dashboard-nav a[aria-current="page"]{background:rgb(var(--zem-soft));color:rgb(var(--zem-text));box-shadow:inset 3px 0 #D22630}
        .dashboard-nav a{min-height:42px;display:flex;align-items:center}
        .dashboard-main section{border-radius:14px}
        .dashboard-main h1{letter-spacing:-.035em}
        .dashboard-main h2{letter-spacing:-.02em}
        .dashboard-main article[data-order-id]{border-radius:14px}
        .metric-value{font-variant-numeric:tabular-nums;letter-spacing:-.04em}
        @media(prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;scroll-behavior:auto!important;transition:none!important}}
    </style>
</head>
<body class="zem-dashboard bg-zem-bg text-zem-cream font-sans antialiased">
<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:bg-zem-card focus:p-3">{{ __('Skip to content') }}</a>
<div class="min-h-screen bg-zem-bg lg:flex" x-data="{ navigationOpen: false }" @keydown.escape.window="navigationOpen = false">
    <aside class="dashboard-sidebar border-b border-zem-border bg-zem-card lg:fixed lg:inset-y-0 lg:z-30 lg:flex lg:w-60 lg:flex-col lg:border-b-0 lg:border-r">
        <div class="dashboard-brand flex items-center justify-between">
            <a href="{{ route('home') }}" class="relative inline-flex items-center pb-3 pr-8" aria-label="ZemTab Home">
                <img src="{{ asset('logo/zemtab-pantone-1795-c-icon-text-transparent.png') }}" alt="ZemTab" class="h-9 w-auto dark:rounded-md dark:bg-white dark:p-1">
                @if($zemtabBrandBadge)
                    <span class="absolute bottom-0 right-0 rounded-full border border-zem-border bg-zem-card px-2 py-0.5 text-[.62rem] font-extrabold leading-none text-zem-gold shadow-sm">{{ __($zemtabBrandBadge) }}</span>
                @endif
            </a>
            <button type="button" @click="navigationOpen = !navigationOpen" :aria-expanded="navigationOpen" aria-controls="dashboard-navigation" class="rounded-lg border border-zem-border px-3 py-2 text-sm font-semibold lg:hidden">{{ __('Menu') }}</button>
        </div>
        <div class="dashboard-venue hidden lg:block">
            <p class="truncate text-sm font-bold">{{ $isAdmin ? __('Platform administration') : $dashboardRestaurant?->name }}</p>
            <p class="mt-1 text-xs text-zem-muted">{{ $isAdmin ? auth()->user()->name : $profileName }}</p>
        </div>
        <nav id="dashboard-navigation" aria-label="{{ __('Main navigation') }}" :class="navigationOpen ? '!block' : 'hidden'" class="dashboard-nav hidden space-y-1 overflow-y-auto px-3 pb-4 lg:!block lg:flex-1">
            @foreach($navGroups as $group => $groupLinks)
                <p class="dashboard-nav-label">{{ __($group) }}</p>
                @foreach($groupLinks as [$label, $url])
                <a href="{{ $url }}" @if(str_contains($url, '?') ? request()->fullUrl() === $url : (url()->current() === $url && !request()->boolean('information_board'))) aria-current="page" @endif class="rounded-lg px-3 py-2 text-sm font-medium text-zem-muted transition hover:bg-zem-soft hover:text-zem-cream">@php
                    $path = parse_url($url, PHP_URL_PATH);
                    $iconName = match (true) {
                        str_contains($url, 'information_board=1') => 'guide',
                        str_contains($path, 'menu-items'), str_contains($path, '/menus') => 'menu',
                        str_contains($path, 'categories') => 'categories',
                        str_contains($path, 'tables') => 'qr',
                        str_contains($path, 'guest-services') => 'bell',
                        str_contains($path, 'orders') => 'orders',
                        str_contains($path, 'analytics'), str_contains($path, 'cashier') => 'analytics',
                        str_contains($path, 'staff-profiles'), str_contains($path, 'users'), str_contains($path, 'demo-requests') => 'people',
                        str_contains($path, 'settings') => 'settings',
                        str_contains($path, 'billing'), str_contains($path, 'subscriptions'), str_contains($path, 'payments') => 'billing',
                        str_contains($path, 'database') => 'database',
                        str_contains($path, 'restaurants') => 'menu',
                        default => 'overview',
                    };
                @endphp
                <x-ui-icon :name="$iconName" /><span>{{ $label }}</span></a>
                @endforeach
            @endforeach
        </nav>
        <div :class="navigationOpen ? '!block' : 'hidden'" class="hidden border-t border-zem-border p-4 lg:!block">
            @unless($isAdmin)
                @unless($dashboardRestaurant?->isMenuOnly() || session('account_login_without_profile'))<a href="{{ route('restaurant.profile-select') }}" class="mb-2 block rounded-lg px-3 py-2 text-sm font-semibold text-zem-muted hover:bg-zem-soft">{{ __('Switch profile') }}</a>@endunless
            @endunless
            <form method="post" action="{{ route('logout') }}">@csrf<button class="w-full rounded-lg px-3 py-2 text-left text-sm text-zem-muted hover:bg-zem-soft">{{ __('Logout') }}</button></form>
        </div>
    </aside>
    <main id="main-content" class="dashboard-main min-w-0 w-full px-4 py-6 md:px-6 lg:ml-60 lg:px-8">
        <header class="dashboard-page-header mb-7 flex flex-wrap items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="mb-1 text-xs font-medium text-zem-muted">{{ $eyebrow ?? ($isAdmin ? 'ZemTab' : $dashboardRestaurant?->name) }}</p>
                <h1 class="font-display text-2xl font-bold md:text-3xl">{{ $heading ?? 'Dashboard' }}</h1>
                @if($pageDescription)<p class="page-description">{{ __($pageDescription) }}</p>@endif
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if($isAdmin && !request()->routeIs('admin.restaurants.index'))
                    <form action="{{ route('admin.restaurants.index') }}" role="search" class="hotel-find">
                        <input type="search" name="q" aria-label="Find a hotel" placeholder="Find a hotel" class="border border-zem-border bg-zem-card px-3 py-2 text-sm">
                        <button aria-label="Search hotels">→</button>
                    </form>
                @endif
                <form method="post" action="{{ route('locale.update') }}" class="flex items-center gap-2">@csrf
                    <label for="dashboard-locale" class="sr-only">{{ __('Language') }}</label>
                    <select id="dashboard-locale" name="locale" onchange="this.form.submit()" class="dashboard-toolbar-control rounded-full border border-zem-border bg-zem-card px-3 py-2 text-sm font-bold text-zem-muted">
                        @foreach($supportedLocales as $localeCode => $localeLabel)
                            <option value="{{ $localeCode }}" @selected(app()->getLocale() === $localeCode)>{{ $localeLabel }}</option>
                        @endforeach
                    </select>
                </form>
                <button type="button" onclick="toggleZemtabTheme()" class="dashboard-toolbar-control rounded-full border border-zem-border bg-zem-card px-3 py-2 text-sm font-bold text-zem-muted" aria-label="{{ __('Switch color theme') }}"><span class="dark:hidden">{{ __('Dark') }}</span><span class="hidden dark:inline">{{ __('Light') }}</span></button>
                <span class="hidden text-xs text-zem-muted xl:inline">{{ $isAdmin ? 'Admin' : ($staffRole === 'owner_manager' ? __('Owner/Manager') : ucfirst($staffRole)) }}</span>
            </div>
        </header>
        @if(session('success'))<div role="status" data-flash class="mb-5 rounded-lg border border-zem-green/40 bg-zem-green/10 px-4 py-3 text-sm text-zem-cream">{{ session('success') }} <button type="button" aria-label="{{ __('Dismiss') }}" onclick="this.parentElement.remove()">×</button></div>@endif
        @if($errors->any())<div role="alert" class="mb-5 rounded-lg border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-zem-cream">{{ $errors->first() }}</div>@endif
        @php
            $billingSubscription = $dashboardRestaurant?->latestSubscription();
            $paymentGrace = $billingSubscription?->isInPaymentGrace() ?? false;
            $showWarning = $dashboardRestaurant && ($paymentGrace || ($staffRole === 'owner_manager' && $dashboardRestaurant->isExpiringSoon()));
        @endphp
        @if($showWarning)
            <div role="{{ $paymentGrace ? 'alert' : 'status' }}" data-subscription-warning class="subscription-payment-warning mb-5 rounded-lg border border-zem-gold/40 bg-zem-gold/10 px-4 py-3 text-sm {{ $paymentGrace ? 'payment-grace-warning' : '' }}">
                <p class="font-bold text-zem-gold">{{ $paymentGrace ? __('Payment due — your account is in the 7-day grace period') : __('Your monthly payment is coming up') }}</p>
                <p class="mt-2 text-zem-muted">@if($paymentGrace)
                    Payment was due {{ $billingSubscription->paymentDueAt()->format('M j, Y') }}. Your dashboard and guest menus still work during the seven-day grace period (the 1st–7th).
                    <strong class="text-zem-cream">{{ $billingSubscription->graceDaysRemaining() }} {{ $billingSubscription->graceDaysRemaining() === 1 ? 'day remains' : 'days remain' }}. Pay by {{ $billingSubscription->graceEndsAt()->format('M j, Y') }} to avoid the account locking on {{ $billingSubscription->graceEndsAt()->addDay()->format('M j, Y') }}.</strong>
                @else
                    Your next payment is due {{ $billingSubscription?->paymentDueAt()?->format('M j, Y') }}. Payments are due on the 1st; access remains available through the 7th and is locked on the 8th if unpaid.
                @endif</p>
                <details class="mt-4">
                <summary class="cursor-pointer font-semibold">{{ __('Payment methods & instructions') }}</summary>
                <div class="mt-3 grid gap-2 rounded-md border border-zem-gold/30 bg-zem-card/60 p-3 text-zem-muted">
@include('restaurant.subscription-payment-methods')
                </div>
                <p class="mt-3 text-zem-muted">After paying, send your payment screenshot with your restaurant or hotel name to Telegram: <strong class="text-zem-cream">{{ \App\Support\SubscriptionPaymentSettings::telegram() }}</strong></p>
                </details>
            </div>
        @endif
        @if($dashboardRestaurant && request()->routeIs('restaurant.orders.index', 'restaurant.dashboard', 'restaurant.hotel-services')
            && \App\Support\StaffLive::enabled() && \Illuminate\Support\Facades\Route::has('restaurant.staff.live'))
            <script defer src="{{ asset('assets/pusher-8.3.0.min.js') }}"></script>
            <script defer src="{{ asset('assets/staff-live.js') }}?v=2"
                data-channel="{{ \App\Support\StaffLive::channel($dashboardRestaurant->id) }}"
                data-key="{{ config('services.pusher.key') }}" data-cluster="{{ config('services.pusher.cluster') }}"
                data-auth="{{ route('restaurant.staff.live', [], false) }}" data-token="{{ csrf_token() }}"></script>
        @endif
        @yield('content')
        <footer class="dashboard-footer"><span>ZemTab &middot; {{ $isAdmin ? __('Platform administration') : ($dashboardRestaurant?->isMenuOnly() ? __('Digital menu workspace') : __('Hotel workspace')) }}</span><a href="https://t.me/Zemtab" target="_blank" rel="noopener noreferrer">{{ __('Need a hand? Contact support') }} &nearr;</a></footer>
    </main>
</div>
<dialog class="zt-confirm" aria-labelledby="zt-confirm-title">
    <form method="dialog">
        <h2 id="zt-confirm-title"></h2>
        <div><button value="no" autofocus></button><button value="yes"></button></div>
    </form>
</dialog>
<script>
window.ztConfirm = (message, accept, cancel) => {
    const dialog = document.querySelector('.zt-confirm');
    if (!dialog?.showModal) return Promise.resolve(window.confirm(message));
    if (dialog.open) return Promise.resolve(false);
    dialog.querySelector('h2').textContent = message;
    dialog.querySelector('[value=yes]').textContent = accept;
    dialog.querySelector('[value=no]').textContent = cancel;
    dialog.returnValue = 'no';
    return new Promise(resolve => {
        dialog.addEventListener('close', () => resolve(dialog.returnValue === 'yes'), {once:true});
        dialog.showModal();
    });
};
function toggleZemtabTheme() {
    const dark = !document.documentElement.classList.contains('dark');
    document.documentElement.classList.toggle('dark', dark);
    try { localStorage.setItem('zemtabTheme', dark ? 'dark' : 'light'); } catch (_) {}
}
</script>
</body>
</html>
