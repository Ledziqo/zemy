@extends('layouts.dashboard', ['heading' => __('Overview'), 'eyebrow' => $restaurant->name])

@section('content')
@include('restaurant.staff-live', ['liveHotelId' => $restaurant->id])
<div id="live-overview" data-revision="{{ $overviewRevision }}">
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div><h2 class="text-lg font-semibold">{{ __('Your day at a glance') }}</h2><p class="mt-1 text-sm text-zem-muted">{{ now()->format('l, j F') }}</p></div>
    <a href="{{ route('restaurant.orders.index') }}" class="inline-flex items-center gap-3 rounded-xl bg-zem-gold px-5 py-3 text-sm font-semibold text-white hover:bg-zem-redDark">{{ __('Open work board') }} <span aria-hidden="true">→</span></a>
</div>
<div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
    @php
        $metrics = [[__('Food orders'), number_format($todayOrders), __('Today')]];
        if ($guestOverview) {
            $metrics[] = [__('Guest requests'), $guestOverview['today'], __('Received today')];
            $metrics[] = [__('Pending requests'), $guestOverview['pending'], __('Awaiting staff')];
        } else {
            $metrics[] = [__('New'), $newOrders, __('Today’s new orders')];
            $metrics[] = [__('Preparing'), $preparingOrders, __('In preparation today')];
        }
        $metrics[] = [__('Revenue today'), number_format($revenue, 2).' ETB', __('Paid and completed orders')];
    @endphp
    @foreach($metrics as [$label, $value, $description])
        <div class="rounded-2xl border border-zem-border bg-zem-card p-4 md:p-5">
            <p class="text-sm text-zem-muted">{{ $label }}</p><p class="metric-value mt-3 break-words text-2xl font-semibold">{{ $value }}</p><p class="mt-2 text-xs text-zem-muted">{{ $description }}</p>
        </div>
    @endforeach
</div>
<div class="mt-6 grid items-start gap-6 xl:grid-cols-[minmax(0,1.6fr)_minmax(260px,1fr)]">
    <section class="overflow-hidden border border-zem-border bg-zem-card">
        <div class="flex items-center justify-between gap-3 border-b border-zem-border px-5 py-4"><h2 class="font-semibold">{{ __('Recent orders') }} @if($guestOverview)<small class="board-count">{{ $newOrders }} {{ __('new') }} · {{ $preparingOrders }} {{ __('preparing') }}</small>@endif</h2><a class="text-sm font-semibold text-zem-gold" href="{{ route('restaurant.orders.index', ['filter' => 'all']) }}">{{ __('View all') }} →</a></div>
        <div class="divide-y divide-zem-border">
            @forelse($recentOrders as $order)
                <details data-order="{{ $order->id }}" class="group px-5 py-4">
                    <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0"><p class="text-sm font-semibold">#{{ $order->id }} <span class="mx-1 text-zem-muted">·</span> {{ $order->table?->displayLabel() ?: $order->table_number }}</p><p class="mt-1 text-xs text-zem-muted">{{ $order->items->sum('quantity') }} {{ $order->items->sum('quantity') == 1 ? __('item') : __('items') }} · <time data-order-elapsed data-created-at="{{ $order->created_at->toIso8601String() }}">{{ $order->created_at->diffForHumans() }}</time> <span class="ml-2 group-open:hidden">{{ __('Details') }} ↓</span></p></div>
                        <div class="flex items-center gap-3"><span class="text-sm font-semibold">{{ number_format($order->total, 2) }} ETB</span><x-status :status="$order->status" /></div>
                    </summary>
                    <div class="mt-4 space-y-2 border-t border-zem-border pt-3">
                        @foreach($order->items as $item)<p class="flex justify-between gap-3 text-sm"><span>{{ $item->quantity }} × {{ $item->item_name }} @if($item->note)<span class="text-zem-muted">({{ $item->note }})</span>@endif</span><span class="shrink-0 text-zem-muted">{{ number_format($item->total_price, 2) }} ETB</span></p>@endforeach
                    </div>
                </details>
            @empty
                <div class="px-6 py-12 text-center"><h3 class="font-semibold">{{ __('Ready for your first order') }}</h3><p class="mx-auto mt-2 max-w-sm text-sm text-zem-muted">{{ __('Share a room or table QR code with your guests. New orders will appear on your work board.') }}</p><a href="{{ route('restaurant.tables.index') }}" class="mt-4 inline-block text-sm font-semibold text-zem-gold">{{ __('View QR codes') }} →</a></div>
            @endforelse
        </div>
    </section>
    <div class="space-y-6">
        @if($guestOverview)
            @include('restaurant.room-overview')
        @endif
        <section class="border border-zem-border bg-zem-card p-5">
            <h2 class="font-semibold">{{ __('Quick access') }}</h2>
            @foreach([[__('Menu Items'), __('Update prices and availability'), 'restaurant.menu-items.index'], [$restaurant->locationLabelTitle(true).' / QR', __('Manage guest access'), 'restaurant.tables.index'], [__('Analytics'), __('See sales and order trends'), 'restaurant.analytics']] as [$label, $description, $destination])
                <a href="{{ route($destination) }}" class="mt-3 flex items-center justify-between gap-3 rounded-xl px-3 py-3 transition hover:bg-zem-soft"><span><span class="block text-sm font-semibold">{{ $label }}</span><span class="mt-1 block text-xs text-zem-muted">{{ $description }}</span></span><span aria-hidden="true" class="text-zem-muted">→</span></a>
            @endforeach
        </section>
        @if($popularItems->isNotEmpty())
            <section class="border border-zem-border bg-zem-card p-5"><h2 class="font-semibold">{{ __('Popular items · last 7 days') }}</h2><div class="mt-4 space-y-4">@foreach($popularItems as $item)<div class="flex items-center justify-between gap-3 text-sm"><span>{{ $item->item_name }}</span><span class="shrink-0 text-zem-muted">{{ number_format($item->quantity_sold) }} {{ __('sold') }}</span></div>@endforeach</div></section>
        @endif
    </div>
</div>
</div>
<script>
(() => {
    const secondAgo = @js(__('second ago'));
    const secondsAgo = @js(__('seconds ago'));
    const minuteAgo = @js(__('minute ago'));
    const minutesAgo = @js(__('minutes ago'));
    const hourAgo = @js(__('hour ago'));
    const hoursAgo = @js(__('hours ago'));
    const dayAgo = @js(__('day ago'));
    const daysAgo = @js(__('days ago'));
    const updateOrderElapsed = () => document.querySelectorAll('[data-order-elapsed][data-created-at]').forEach((element) => {
        const elapsed = Math.max(1, Math.floor((Date.now() - new Date(element.dataset.createdAt).getTime()) / 1000) + 1);
        if (elapsed < 60) {
            element.textContent = elapsed + ' ' + (elapsed === 1 ? secondAgo : secondsAgo);
        } else if (elapsed < 60 * 60) {
            const minutes = Math.floor(elapsed / 60);
            element.textContent = minutes + ' ' + (minutes === 1 ? minuteAgo : minutesAgo);
        } else if (elapsed < 24 * 60 * 60) {
            const hours = Math.floor(elapsed / (60 * 60));
            element.textContent = hours + ' ' + (hours === 1 ? hourAgo : hoursAgo);
        } else {
            const days = Math.floor(elapsed / (24 * 60 * 60));
            element.textContent = days + ' ' + (days === 1 ? dayAgo : daysAgo);
        }
    });
    updateOrderElapsed();
    window.setInterval(updateOrderElapsed, 1000);
    const overview = document.getElementById('live-overview');
    let checking = false;
    let pending = false;
    async function refreshOverview() {
        if (checking) { pending = true; return; }
        if (document.hidden || checking) return;
        checking = true;
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 15000);
        try {
            const response = await fetch(location.href, {
                cache: 'no-store', signal: controller.signal,
                headers: {'X-Overview-Revision': overview.dataset.revision, 'Accept': 'text/html'}
            });
            if (response.status === 204 || !response.ok || response.redirected) return;
            const next = new DOMParser().parseFromString(await response.text(), 'text/html').getElementById('live-overview');
            if (!next) return;
            const expanded = new Set([...overview.querySelectorAll('details[open]')].map(row => row.dataset.order));
            next.querySelectorAll('details').forEach(row => row.open = expanded.has(row.dataset.order));
            overview.replaceChildren(...next.childNodes);
            overview.dataset.revision = next.dataset.revision;
            updateOrderElapsed();
        } catch {
            // Keep the last successful snapshot while offline.
        } finally {
            clearTimeout(timer);
            checking = false;
            if (pending) { pending = false; refreshOverview(); }
        }
    }
    window.addEventListener('zemtab:refresh', refreshOverview);
    window.setInterval(() => { if (!window.zemtabLive?.connected) refreshOverview(); }, 10000);
    window.setInterval(() => { if (window.zemtabLive?.connected) refreshOverview(); }, 120000);
    document.addEventListener('visibilitychange', refreshOverview);
    window.addEventListener('online', refreshOverview);
})();
</script>
@endsection
