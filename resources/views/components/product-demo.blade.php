<div x-data="zemtabDemo()" class="zemtab-demo overflow-hidden rounded-3xl border border-zem-border bg-white shadow-xl shadow-black/5">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zem-border bg-zem-bg px-4 py-4 sm:px-6">
        <div class="flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-zem-green" aria-hidden="true"></span><span class="text-sm font-semibold">{{ __('Interactive demo') }}</span><span class="rounded-md border border-zem-border px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-zem-muted">{{ __('Sample venue') }}</span></div>
        <button type="button" @click="reset()" class="text-sm font-semibold text-zem-muted hover:text-zem-gold">{{ __('Reset demo') }}</button>
    </div>
    <noscript><p class="p-6">Enable JavaScript to try the interactive demo. You can still request a guided demo below.</p></noscript>
    <div x-cloak>
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 pt-5 sm:px-6">
            <div class="flex flex-wrap gap-1 rounded-xl bg-zem-soft p-1" aria-label="Demo views">
                @foreach(['room'=>'Guest room', 'guest'=>'Room service menu', 'requests'=>'Guest Requests', 'staff'=>'Work Board'] as $panel => $label)
                    <button type="button" @click="view = '{{ $panel }}'; message = ''" :aria-pressed="view === '{{ $panel }}'" :class="view === '{{ $panel }}' ? 'bg-white shadow-sm text-zem-cream' : 'text-zem-muted'" class="rounded-lg px-3 py-2.5 text-sm font-semibold">{{ __($label) }}</button>
                @endforeach
            </div>
            <span class="text-xs text-zem-muted">{{ __('No sign-up. No real orders or payments.') }}</span>
        </div>
        <p role="status" aria-live="polite" class="px-4 pt-4 text-sm text-zem-muted sm:px-6" x-text="message || 'Ask for towels or place a room service order, then see where it arrives.'"></p>
        <div class="demo-device-stage" x-ref="deviceStage">
            <div class="demo-device" :data-device="view === 'room' || view === 'guest' ? 'phone' : 'monitor'">
                <div class="demo-phone-status" aria-hidden="true">
                    <span>9:41</span>
                    <span class="demo-phone-island"></span>
                    <span class="demo-phone-indicators">
                        <span class="demo-phone-signal"><i></i><i></i><i></i><i></i></span>
                        <span class="demo-phone-battery"></span>
                    </span>
                </div>
                <div class="demo-phone-home" aria-hidden="true"></div>
                <div class="demo-device-screen" x-effect="view; $el.scrollTop = 0">
        @include('components.hotel-demo-services')
        <div x-show="view === 'guest'" class="demo-guest-shell">
        <div class="demo-guest grid gap-6 p-4 sm:p-6">
            <div class="demo-menu-panel">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3"><div><p class="text-xs font-semibold uppercase tracking-wider text-zem-gold"><span x-text="place"></span></p><h3 class="mt-1 text-2xl font-bold" x-text="'ZemTab Demo Hotel'"></h3></div><button type="button" @click="$refs.cartDialog.showModal()" class="demo-cart-link" x-text="'Cart ' + count"></button></div>
                <input type="search" x-model="search" aria-label="Search demo menu" placeholder="Search the menu…" class="demo-search">
                <div class="mb-4 flex gap-2" aria-label="Menu categories">@foreach(['all' => 'All', 'food' => 'Food', 'drinks' => 'Drinks'] as $value => $label)<button type="button" @click="category = '{{ $value }}'" :aria-pressed="category === '{{ $value }}'" :class="category === '{{ $value }}' ? 'bg-zem-cream text-white' : 'bg-zem-soft text-zem-muted'" class="rounded-full px-4 py-2 text-sm font-semibold">{{ __($label) }}</button>@endforeach</div>
                <div class="demo-menu-scroll" tabindex="0" role="region" aria-label="Scrollable demo menu">
                <p x-show="!visibleMenu.length" class="py-5 text-sm text-zem-muted">No matching menu items.</p>
                <div class="demo-menu-grid">
<template x-for="item in visibleMenu" :key="item.id"><article class="overflow-hidden rounded-2xl border border-zem-border bg-white"><img :src="@js(asset('assets')).concat('/', item.image)" :alt="item.name" loading="lazy" width="360" height="180" class="h-32 w-full bg-zem-soft object-cover"><div class="p-4"><h4 class="font-semibold" x-text="item.name"></h4><p class="mt-1 min-h-[40px] text-xs leading-5 text-zem-muted" x-text="item.description"></p><div class="mt-3 flex items-center justify-between gap-2"><span class="text-sm font-bold" x-text="money(item.price)"></span><button type="button" @click="selectedItem = item; $nextTick(() => $refs.itemDialog.showModal())" :disabled="!!order" :aria-label="'View and add ' + item.name" class="rounded-lg bg-zem-gold px-4 py-2 text-sm font-semibold text-white disabled:opacity-40">{{ __('View & add') }}</button></div></div></article></template>
                </div>
                </div>
            </div>
            <dialog x-ref="cartDialog" class="demo-detail demo-payment-sheet" aria-label="Cart"><section class="p-5">
                <h3 class="font-semibold">{{ __('Cart') }} <span class="text-zem-muted" x-text="count"></span></h3>
                <div x-show="!order">
                    <p x-show="cart.length === 0" class="py-8 text-center text-sm leading-6 text-zem-muted">{{ __('Something delicious starts here. Add an item from the menu.') }}</p>
                    <div class="mt-4 space-y-4"><template x-for="item in cart" :key="item.id"><div class="flex items-center justify-between gap-2"><div class="min-w-0"><p class="text-sm font-semibold" x-text="item.name"></p><p class="mt-1 text-xs text-zem-muted" x-text="money(item.price * item.quantity)"></p></div><div class="flex items-center gap-2"><button type="button" @click="remove(item.id)" :aria-label="'Remove one ' + item.name" class="h-9 w-9 rounded-lg border border-zem-border bg-white">−</button><span class="text-sm" x-text="item.quantity"></span><button type="button" @click="add(item.id)" :disabled="item.quantity >= 10" :aria-label="'Add one ' + item.name" class="h-9 w-9 rounded-lg border border-zem-border bg-white disabled:opacity-40">+</button></div></div></template></div>
                    <label x-show="cart.length" class="mt-5 block text-xs font-semibold">{{ __('Order note (optional)') }}<input x-model="note" maxlength="160" placeholder="e.g. No sugar in my coffee" class="mt-2 w-full rounded-lg border border-zem-border bg-white px-3 py-2 text-sm"></label>
                    <div class="mt-5 flex justify-between border-t border-zem-border pt-4 font-semibold"><span>{{ __('Total') }}</span><span x-text="money(total)"></span></div><p class="mt-2 text-xs text-zem-muted">{{ __('Illustrative menu and prices. No extra charges in this demo.') }}</p>
                    <button type="button" @click="$refs.cartDialog.close(); submit(); $nextTick(() => $refs.deviceStage.scrollIntoView({block:'nearest'}))" :disabled="!cart.length" class="mt-5 w-full rounded-xl bg-zem-gold px-4 py-3 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-40">{{ __('Send demo order') }} →</button>
                </div>
                <div x-show="order" class="mt-4"><span class="inline-block rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800" x-text="statusLabel"></span><p class="mt-4 text-sm text-zem-muted">{{ __('Your sample order is on the staff board. Switch views to follow its progress.') }}</p><button type="button" @click="$refs.cartDialog.close(); view = 'staff'" class="mt-4 text-sm font-semibold text-zem-gold">{{ __('Open staff view') }} →</button></div>
            </section><form method="dialog"><button>Close</button></form></dialog>
        </div>
        <nav class="demo-service-bar" aria-label="Guest services">
            <button type="button" @click="callStaff(); $nextTick(() => $refs.deviceStage.scrollIntoView({block:'nearest'}))" :disabled="!!request"><x-ui-icon name="bell"/><span x-text="venue === 'hotel' ? 'Call Staff' : 'Call Waiter'"></span></button>
            <button type="button" @click="requestBill(); $nextTick(() => $refs.deviceStage.scrollIntoView({block:'nearest'}))" :disabled="!!request"><x-ui-icon name="receipt"/><span>Request Bill</span></button>
            <button type="button" @click="selectedPayment = null; $refs.paymentDialog.showModal()"><x-ui-icon name="wallet"/><span>Payment</span></button>
        </nav>
        </div>
        <dialog x-ref="itemDialog" class="demo-detail" aria-label="Menu item details">
            <template x-if="selectedItem"><article>
                <img :src="@js(asset('assets')).concat('/', selectedItem.image)" :alt="selectedItem.name">
                <div><h3 x-text="selectedItem.name"></h3><p x-text="selectedItem.description"></p><strong x-text="money(selectedItem.price)"></strong>
                <button type="button" class="demo-cart-link" :disabled="quantity(selectedItem.id) >= 10" @click="add(selectedItem.id); $refs.itemDialog.close()">Add to cart</button></div>
            </article></template>
            <form method="dialog"><button>Close</button></form>
        </dialog>
        <dialog x-ref="paymentDialog" class="demo-detail demo-payment-sheet" aria-label="Payment methods">
            <div>
                <h3>Payment methods</h3>
                <p>Sample details only. Do not send money.</p>
                <template x-if="!selectedPayment">
                    <section class="demo-payment-options" aria-label="Choose a payment method">
                        <template x-for="method in paymentMethods" :key="method.name">
                            <button type="button" @click="selectedPayment = method"><span class="demo-payment-icon" :class="{'demo-payment-icon-awash': method.logo === 'awash.jpg'}" aria-hidden="true">
                                <template x-if="method.logo"><img :src="@js(asset('bank-logos')).concat('/', method.logo)" alt=""></template>
                                <template x-if="!method.logo"><span><x-ui-icon name="cash"/></span></template>
                            </span><span x-text="method.name"></span><span aria-hidden="true">›</span></button>
                        </template>
                    </section>
                </template>
                <template x-if="selectedPayment">
                    <section class="demo-payment-account">
                        <button type="button" @click="selectedPayment = null">← All methods</button>
                        <template x-if="selectedPayment.logo"><img class="demo-payment-brand" :src="@js(asset('bank-logos')).concat('/', selectedPayment.logo)" alt=""></template>
                        <h4 x-text="selectedPayment.name"></h4>
                        <p x-text="selectedPayment.details"></p>
                        <p x-show="selectedPayment.account">Account name: <strong>Demo Venue</strong><br>Sample number: <strong x-text="selectedPayment.account"></strong></p>
                    </section>
                </template>
            </div>
            <form method="dialog"><button>Close</button></form>
        </dialog>
        <div x-show="view === 'staff'" class="demo-workboard p-4 sm:p-6">
            <div class="demo-staff-shell">
            <aside class="demo-staff-nav"><strong x-text="'ZemTab Demo Hotel'"></strong><span>Owner / Manager</span><div aria-current="page">Work Board</div></aside>
            <div class="demo-staff-main">
            <header class="demo-board-header"><p>Live orders</p><h3>Work Board</h3></header>
            <div class="demo-board-counts"><span x-text="'Active orders: ' + activeCount"></span><span x-text="'Completed today: ' + completedCount"></span><span x-text="'Active requests: ' + (sampleRequests.length + Number(!!request))"></span></div>
            <div class="demo-board-grid"><section><h4>Orders</h4>
            <template x-if="order"><article class="rounded-2xl border border-zem-border bg-zem-bg p-5"><div class="flex flex-wrap items-start justify-between gap-3"><div><h4 class="font-semibold" x-text="'Order #' + order.id + ' · ' + order.place"></h4><p class="mt-1 text-xs text-zem-muted">{{ __('Sample order · just now') }}</p></div><span class="rounded-full border border-zem-border bg-white px-3 py-1 text-xs font-semibold" x-text="statusLabel"></span></div><div class="my-5 space-y-3"><template x-for="item in order.items" :key="item.id"><p class="flex justify-between gap-3 text-sm"><span x-text="item.quantity + ' × ' + item.name"></span><span x-text="money(item.quantity * item.price)"></span></p></template><p x-show="order.note" class="text-sm text-zem-muted" x-text="'Note: ' + order.note"></p></div><div class="flex flex-wrap items-center justify-between gap-3 border-t border-zem-border pt-4"><strong x-text="money(order.total)"></strong><button type="button" x-show="nextAction" @click="advance()" class="rounded-xl bg-zem-gold px-5 py-3 text-sm font-semibold text-white" x-text="nextAction"></button><button type="button" x-show="order.status === 'paid'" @click="reset()" class="rounded-xl border border-zem-border bg-white px-5 py-3 text-sm font-semibold">{{ __('Try again') }}</button></div></article></template>
            <template x-for="sample in sampleOrders" :key="sample.id">
                <article class="demo-seeded-order">
                    <div class="flex items-start justify-between gap-2"><div><strong x-text="'Order #' + sample.id"></strong><p x-text="sample.place + ' · ' + sample.age"></p></div><span class="demo-order-status" x-text="({new: 'New', preparing: 'Preparing', paid: 'Completed'})[sample.status]"></span></div>
                    <template x-for="item in sample.items" :key="item.id"><div class="demo-order-item"><span x-text="item.quantity + ' × ' + item.name"></span><span x-text="money(item.quantity * item.price)"></span></div></template>
                    <div class="flex items-center justify-between gap-2 pt-3"><strong x-text="money(sampleTotal(sample))"></strong><button x-show="sample.status !== 'paid'" type="button" class="demo-order-action" @click="advanceSample(sample)" x-text="sample.status === 'new' ? 'Confirm order' : 'Mark as completed'"></button></div>
                </article>
            </template>
            </section><section><h4>Service Requests</h4>
            <p x-show="!request && !sampleRequests.length" class="demo-empty-requests">No pending requests.</p>
            <div x-show="request" class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-5"><p class="text-sm font-semibold" x-text="request"></p><button type="button" @click="completeRequest()" class="rounded-lg border border-amber-300 px-4 py-2 text-sm font-semibold">{{ __('Mark as completed') }}</button></div>
            <template x-for="sample in sampleRequests" :key="sample.id"><article class="demo-seeded-order"><strong x-text="sample.place"></strong><p x-text="sample.label"></p><button type="button" class="demo-order-action mt-3" @click="sampleRequests = sampleRequests.filter(item => item.id !== sample.id)">Mark as completed</button></article></template>
            </section></div>
            </div></div>
        </div>
                </div>
            </div>
        </div>
    </div>
</div>
@once
<style>
.demo-device-stage { padding: clamp(12px, 3vw, 30px); background: #f0f2f6; }
.demo-device { position: relative; margin-inline: auto; background: #20232b; }
.demo-phone-status, .demo-phone-home { display: none; }
.demo-device[data-device="phone"] {
    --phone-rim: 8px;
    --phone-status: 43px;
    --phone-home: 24px;
    max-width: 410px;
    padding: calc(var(--phone-rim) + var(--phone-status)) var(--phone-rim) calc(var(--phone-rim) + var(--phone-home));
    border: 1px solid #754e58;
    border-radius: 48px;
    background: #101014;
    box-shadow: inset 0 0 0 2px #bb838d, inset 0 0 0 4px #432c34, 0 14px 30px #30172136;
}
.demo-device[data-device="phone"]::before,
.demo-device[data-device="phone"]::after {
    content: "";
    position: absolute;
    width: 3px;
    background: #64404a;
    border-radius: 3px;
}
.demo-device[data-device="phone"]::before { top: 17%; left: -3px; height: 29px; box-shadow: 0 38px 0 #64404a; }
.demo-device[data-device="phone"]::after { top: 24%; right: -3px; height: 51px; }
.demo-phone-status {
    position: absolute;
    top: var(--phone-rim);
    left: var(--phone-rim);
    right: var(--phone-rim);
    height: var(--phone-status);
    align-items: center;
    justify-content: space-between;
    padding-inline: 8%;
    border-radius: 38px 38px 0 0;
    background: #f5f6f8;
    color: #121217;
    font: 700 12px / 1 system-ui, sans-serif;
}
.demo-device[data-device="phone"] :is(.demo-phone-status, .demo-phone-home) { display: flex; }
.demo-phone-island {
    position: absolute;
    left: 50%;
    translate: -50% 0;
    width: clamp(63px, 25%, 94px);
    height: 22px;
    border-radius: 100px;
    background: #070709;
}
.demo-phone-island::after {
    content: "";
    position: absolute;
    right: 8px;
    top: 8px;
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: radial-gradient(circle at 40% 35%, #61769d, #162033 52%, #0a0a0e 75%);
}
.demo-phone-indicators, .demo-phone-signal { display: flex; align-items: end; gap: 2px; }
.demo-phone-indicators { align-items: center; gap: 6px; }
.demo-phone-signal i { width: 2px; height: 4px; border-radius: 1px; background: currentColor; }
.demo-phone-signal i:nth-child(2) { height: 6px; }
.demo-phone-signal i:nth-child(3) { height: 8px; }
.demo-phone-signal i:nth-child(4) { height: 10px; }
.demo-phone-battery { position: relative; width: 19px; height: 9px; border: 1px solid currentColor; border-radius: 3px; }
.demo-phone-battery::before { content: ""; position: absolute; inset: 1px 3px 1px 1px; border-radius: 1px; background: currentColor; }
.demo-phone-battery::after { content: ""; position: absolute; right: -3px; top: 2px; width: 1px; height: 3px; background: currentColor; }
.demo-phone-home {
    position: absolute;
    bottom: var(--phone-rim);
    left: var(--phone-rim);
    right: var(--phone-rim);
    height: var(--phone-home);
    align-items: center;
    justify-content: center;
    border-radius: 0 0 38px 38px;
    background: #f5f6f8;
}
.demo-phone-home::after { content: ""; width: 31%; height: 4px; border-radius: 99px; background: #121217; }
.demo-device-screen { background: #f5f6f8; overflow: auto; overscroll-behavior: contain; }
.demo-device[data-device="phone"] .demo-device-screen { height: max(390px, min(69dvh, 640px)); scrollbar-width: none; }
.demo-device[data-device="phone"] .demo-guest { padding: 12px; }
.demo-device[data-device="phone"] .demo-menu-grid article img { aspect-ratio: 1.2; }
.demo-device[data-device="monitor"] { max-width: 1060px; padding: 10px 10px 17px; border-radius: 14px; margin-bottom: 40px; }
.demo-device[data-device="monitor"] .demo-device-screen { border-radius: 7px; max-height: min(74dvh, 700px); min-height: 330px; }
.demo-device[data-device="monitor"]::after { content: ""; position: absolute; left: 50%; bottom: -32px; translate: -50% 0; width: 88px; height: 32px; background: #9da3ad; border-bottom: 5px solid #737a86; border-radius: 0 0 9px 9px; }
@media (max-width: 480px) {
    .demo-device[data-device="monitor"] { padding: 5px 5px 10px; }
    .demo-device[data-device="phone"] { --phone-rim: 7px; border-radius: 44px; }
}

.zemtab-demo .demo-guest,.zemtab-demo .demo-workboard{background:#f5f6f8;color:#181c24}
.zemtab-demo .demo-search{width:100%;margin:0 0 12px;padding:12px 14px;border:1px solid #dadfe7;border-radius:10px;background:#fff}
.zemtab-demo .demo-menu-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.zemtab-demo .demo-menu-grid img{height:auto;aspect-ratio:1;object-fit:cover}
.zemtab-demo .demo-menu-grid article button{padding:8px 10px;background:#222733}
.zemtab-demo .demo-seeded-order{margin-top:10px;border:1px solid #dfe3eb;border-radius:10px;background:#fff;padding:14px;font-size:14px}
.zemtab-demo .demo-seeded-order p{color:#525f73;font-size:12px}
.zemtab-demo .demo-order-item{margin-top:8px;padding:8px;background:#f5f6f8;border-radius:6px;display:flex;justify-content:space-between;gap:8px}
.zemtab-demo .demo-order-status{color:#654700;background:#fff1c3;border-radius:999px;padding:3px 8px;font-size:11px}
.zemtab-demo .demo-order-action{background:#16713f;color:white;border-radius:7px;padding:7px 10px;font-size:12px;font-weight:700}
.zemtab-demo .demo-board-header{padding:16px 20px;background:#fff;border:1px solid #dfe3eb;border-radius:12px}
.zemtab-demo .demo-board-header p{font-size:12px;color:#525f73}
.zemtab-demo .demo-board-header h3{font-size:26px;line-height:1.3;font-weight:750}
.zemtab-demo .demo-board-counts{display:flex;flex-wrap:wrap;gap:12px 22px;padding:14px 16px;margin:14px 0;background:#fff;border:1px solid #dfe3eb;border-radius:10px;font-size:13px}
.zemtab-demo .demo-board-grid{display:grid;gap:16px}
.zemtab-demo .demo-board-grid section>h4{font-size:17px;font-weight:700;margin-bottom:8px}
.zemtab-demo .demo-empty-requests{background:#fff;border:1px solid #dfe3eb;border-radius:10px;padding:16px;font-size:14px;color:#525f73}
.zemtab-demo .demo-cart-link{display:inline-block;border-radius:10px;background:#181c24;color:#fff;padding:10px 15px;text-decoration:none;font-weight:700}
.zemtab-demo .demo-service-bar{display:grid;grid-template-columns:repeat(3,1fr);border-top:1px solid #dfe3eb;background:#fff}
.zemtab-demo .demo-menu-panel{min-width:0}
.zemtab-demo .demo-menu-scroll{max-height:clamp(210px,45dvh,520px);overflow-y:auto;overscroll-behavior-y:contain;scrollbar-gutter:stable;padding:2px 5px 8px}
.zemtab-demo .demo-service-bar{position:sticky;bottom:0;z-index:1;box-shadow:0 -4px 14px #20232b0c}
.zemtab-demo .demo-service-bar button{display:flex;flex-direction:column;align-items:center;gap:5px;padding:10px 5px;font-size:12px;font-weight:700}
.zemtab-demo .demo-service-bar svg,.zemtab-demo .demo-payment-options svg{width:20px;height:20px}
.zemtab-demo .demo-service-bar button:disabled{opacity:.55}
.zemtab-demo .demo-payment-sheet{margin:auto auto 0;border-radius:22px 22px 0 0;width:min(100%,540px)}
.zemtab-demo .demo-payment-icon{display:grid;place-items:center;width:42px;height:34px}
.zemtab-demo .demo-payment-icon img,.zemtab-demo .demo-payment-brand{width:42px;height:34px;object-fit:contain}
.zemtab-demo .demo-payment-icon-awash{position:relative;overflow:hidden}
.zemtab-demo .demo-payment-icon-awash img{position:absolute;max-width:none;width:136px;height:auto;left:-44px;top:-14px}
.zemtab-demo .demo-payment-brand{width:72px;height:46px;margin-top:10px}
.zemtab-demo .demo-payment-options{display:grid;gap:8px}
.zemtab-demo .demo-payment-options button{display:grid;grid-template-columns:auto 1fr auto;align-items:center;gap:12px;padding:12px;border:1px solid #dfe3eb;border-radius:10px;text-align:left;font-weight:700}
.zemtab-demo .demo-payment-account{padding:12px;background:#f5f6f8;border-radius:10px}
.zemtab-demo .demo-payment-account h4{margin-top:10px;font-weight:700}
.zemtab-demo .demo-payment-sheet form button{border:1px solid #dfe3eb;border-radius:8px;padding:8px 14px}
.zemtab-demo .demo-service-bar button:last-child{color:#c91132}
.zemtab-demo .demo-detail{margin:auto;width:min(90vw,390px);max-height:86vh;overflow:auto;border:1px solid #dfe3eb;border-radius:16px;background:#fff;color:#181c24}
.zemtab-demo .demo-detail::backdrop{background:#0008}.zemtab-demo .demo-detail img{width:100%;aspect-ratio:1.55;object-fit:cover}
.zemtab-demo .demo-detail article>div,.zemtab-demo .demo-detail>div,.zemtab-demo .demo-detail>form{padding:14px}.zemtab-demo .demo-detail h3{font-size:20px;font-weight:700}.zemtab-demo .demo-detail p{margin:8px 0}.zemtab-demo .demo-detail .demo-cart-link{display:block;margin-top:12px}
.zemtab-demo .demo-staff-shell{display:grid;gap:14px}.zemtab-demo .demo-staff-main{min-width:0}
.zemtab-demo .demo-staff-nav{background:#fff;border:1px solid #dfe3eb;border-radius:10px;padding:14px;font-size:13px;align-self:start}
.zemtab-demo .demo-staff-nav span{display:block;color:#525f73}.zemtab-demo .demo-staff-nav div{margin-top:14px;background:#ffeef0;color:#a80d28;border-radius:6px;padding:8px}
@media(min-width:1024px){.zemtab-demo .demo-staff-shell{grid-template-columns:150px minmax(0,1fr)}}
@media(min-width:768px){.zemtab-demo .demo-board-grid{grid-template-columns:minmax(0,1.6fr) minmax(0,1fr)}}
</style>
<script src="{{ asset('assets/product-demo.js') }}?v={{ substr(hash_file('sha256', public_path('assets/product-demo.js')), 0, 12) }}"></script>@endonce
