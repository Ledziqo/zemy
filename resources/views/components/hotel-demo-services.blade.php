<div x-show="view === 'room'" class="bg-zem-soft px-4 py-6 sm:px-6">
    <div class="mx-auto max-w-lg space-y-4">
        <header class="rounded-xl border border-zem-border bg-white p-5">
            <p class="text-sm font-bold text-zem-red">{{ __('Room 204') }}</p>
            <h2 class="text-2xl font-extrabold">{{ __('ZemTab Demo Hotel') }}</h2>
            <p class="text-sm text-zem-muted">{{ __('Guest Services') }}</p>
        </header>
        <button type="button" @click="view = 'guest'; message = ''" class="w-full rounded-xl border border-zem-border bg-white p-4 text-left font-bold">{{ __('Room service menu') }}</button>
        <details class="rounded-xl border border-zem-border bg-white p-4">
            <summary class="cursor-pointer font-bold">{{ __('Hotel information') }}</summary>
            <dl class="mt-3 grid gap-2 text-sm"><div><dt class="font-bold">Breakfast</dt><dd>7:00–10:00 · Ground floor</dd></div><div><dt class="font-bold">Checkout</dt><dd>12:00 · Reception</dd></div></dl>
        </details>
        <form x-show="!roomUnlocked" @submit.prevent="unlockRoom()" class="space-y-3 rounded-xl border border-zem-border bg-white p-4">
            <label class="block font-bold" for="demo-room-code">{{ __('Room access code') }}</label>
            <p class="text-sm text-zem-muted">{{ __('In a hotel, reception provides this code. Try') }} <strong>20402040</strong>.</p>
            <input id="demo-room-code" x-model="roomCode" inputmode="numeric" maxlength="8" autocomplete="off" class="w-full rounded-lg border border-zem-border bg-white p-3">
            <button class="rounded-lg bg-zem-red px-4 py-2 font-bold text-white">{{ __('Unlock room services') }}</button>
        </form>
        <div x-show="roomUnlocked" class="space-y-3">
            <section class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-zem-border bg-white p-4">
                <p><strong>{{ __('Do Not Disturb') }}</strong> · <span x-text="doNotDisturb ? 'On' : 'Off'"></span></p>
                <button type="button" @click="doNotDisturb = !doNotDisturb; if (doNotDisturb && selectedService === 'Clean my room') selectedService = ''" class="rounded-lg border border-zem-border px-3 py-2 font-bold" x-text="doNotDisturb ? 'Turn off' : 'Turn on'"></button>
            </section>
            @foreach(['Extra towels', 'Clean my room', 'Report a problem'] as $service)
                <button type="button" @click="if (@js($service) === 'Clean my room' && doNotDisturb) { message = 'Turn off Do Not Disturb to request cleaning.' } else { selectedService = @js($service); message = '' }" class="w-full rounded-xl border border-zem-border bg-white p-4 text-left font-bold">{{ __($service) }}</button>
            @endforeach
            <form x-show="selectedService" @submit.prevent="sendGuestRequest()" class="space-y-3 rounded-xl border border-zem-border bg-white p-4">
                <h3 class="font-bold" x-text="selectedService"></h3>
                <label x-show="selectedService === 'Extra towels'" class="block text-sm font-semibold">{{ __('Quantity') }} <input x-model="serviceQuantity" type="number" min="1" max="10" class="ml-2 rounded-lg border border-zem-border p-2"></label>
                <label class="block text-sm font-semibold">{{ __('Note (optional)') }}<textarea x-model="serviceNote" maxlength="250" class="mt-1 w-full rounded-lg border border-zem-border p-2"></textarea></label>
                <label class="block text-sm font-semibold">{{ __('Preferred time (optional, Ethiopia time)') }}<input x-model="preferredTime" type="datetime-local" class="mt-1 w-full min-w-0 rounded-lg border border-zem-border p-2"></label>
                <button class="rounded-lg bg-zem-red px-4 py-2 font-bold text-white">{{ __('Send request') }}</button>
            </form>
        </div>
    </div>
</div>
<div x-show="view === 'requests'" class="bg-zem-soft px-4 py-6 sm:px-6">
    <section class="space-y-3 rounded-xl border border-zem-border bg-white p-5">
        <h2 class="text-xl font-bold">{{ __('Guest Requests') }}</h2>
        <p x-show="!guestRequests.length" class="text-sm text-zem-muted">{{ __('Send a request from the guest room to see it here.') }}</p>
        <template x-for="item in guestRequests" :key="item.id">
            <article class="rounded-lg border border-zem-border p-4">
                <p class="font-bold" x-text="'Room 204 · ' + item.service + (item.quantity ? ' × ' + item.quantity : '')"></p>
                <p class="text-sm text-zem-muted" x-text="item.department + ' · ' + (item.completed ? 'Completed' : 'Pending')"></p>
                <p x-show="item.note" class="break-words text-sm" x-text="item.note"></p>
                <p x-show="item.preferredTime" class="text-sm" x-text="'Preferred time: ' + item.preferredTime.replace('T', ' ')"></p>
                <button x-show="!item.completed" type="button" @click="item.completed = true; message = 'Guest request completed.'" class="mt-3 rounded-lg bg-zem-red px-4 py-2 font-bold text-white">{{ __('Mark as completed') }}</button>
            </article>
        </template>
    </section>
    <section class="mt-4 rounded-xl border border-zem-border bg-white p-5">
        <h2 class="text-xl font-bold">{{ __('Rooms') }}</h2>
        <p class="mt-2 font-semibold">{{ __('Room 204') }} <span x-show="doNotDisturb" class="ml-2 text-zem-red">{{ __('Do Not Disturb') }}</span></p>
    </section>
</div>
