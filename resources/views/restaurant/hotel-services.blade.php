@extends('layouts.dashboard', ['heading' => __('Guest Services')])

@section('content')
@include('restaurant.staff-live', ['liveHotelId' => $hotel->id])
@php($departments = \App\Http\Controllers\HotelGuestServiceController::DEPARTMENTS)
@php($canManage = $department === null || $department === 'reception')
<div class="space-y-5">
    @if($department === null)
        <a href="{{ route('restaurant.settings.edit', ['guest_services' => 1]) }}" class="inline-block rounded-lg border border-zem-border px-4 py-2 font-semibold">{{ __('Guest Services settings') }}</a>
    @endif
    @if(session('room_code'))
        <div role="status" class="rounded-xl border border-zem-border bg-zem-card p-4"><strong>{{ session('code_room') }}</strong> · {{ __('New room code') }} <strong>{{ session('room_code') }}</strong></div>
    @endif
    <p id="hotel-request-notice" role="status" hidden class="rounded-lg border border-zem-border bg-zem-card p-3 font-bold"></p>
    @include('restaurant.hotel-service-queue')
    <section class="rounded-xl border border-zem-border bg-zem-card p-4">
        <h2 class="mb-3 text-xl font-bold">{{ __('Rooms') }}</h2>
        <div class="grid gap-3 sm:grid-cols-2">
            @forelse($rooms as $room)
                <article class="rounded-lg border border-zem-border p-3">
                    <strong>{{ $room->displayLabel() }}</strong>
                    <p data-dnd-room="{{ $room->id }}" class="font-bold text-zem-red" @if(!$room->do_not_disturb) hidden @endif>{{ __('Do Not Disturb') }}</p>
                    @if($canManage)
                        @if(!empty($printServices))
                            <details class="mt-2">
                                <summary class="cursor-pointer font-semibold">{{ __('Download separate QR codes') }}</summary>
                                <ul class="mt-2 space-y-2">
                                    @foreach($printServices as $key => $label)
                                        <li><a class="font-semibold text-zem-gold" href="{{ route('restaurant.hotel-services.qr', [$room->id, $key]) }}">{{ __($label) }}</a></li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                        <p class="text-sm text-zem-muted">{{ $room->guest_service_code ? __('Room access active') : __('Room access off') }}</p>
                        <form method="post" action="{{ route('restaurant.hotel-services.room', $room->id) }}" class="mt-2 flex flex-wrap gap-3">
                            @csrf
                            <button name="action" value="issue" class="font-bold">{{ __('Issue new code') }}</button>
                            @if($room->guest_service_code)<button name="action" value="end" class="font-bold text-zem-red">{{ __('End guest session') }}</button>@endif
                        </form>
                        @if($services)
                        <details class="mt-2">
                            <summary>{{ __('Log a request') }}</summary>
                            <form method="post" action="{{ route('restaurant.hotel-services.room', $room->id) }}" class="mt-2 grid gap-2">
                                @csrf
                                <select name="service" aria-label="Service" class="rounded-lg border border-zem-border bg-zem-bg p-2">@foreach($services as $key => [$label, $team])<option value="{{ $key }}">{{ __($label) }}</option>@endforeach</select>
                                <input name="note" aria-label="Note" placeholder="{{ __('Note (optional)') }}" maxlength="1000" class="rounded-lg border border-zem-border bg-zem-bg p-2">
                                <label>{{ __('Preferred time (optional)') }} <input type="datetime-local" name="preferred_at" class="rounded-lg border border-zem-border bg-zem-bg p-2"></label>
                                <label data-dnd-room="{{ $room->id }}" @if(!$room->do_not_disturb) hidden @endif><input type="checkbox" name="clear_dnd" value="1"> {{ __('Turn off Do Not Disturb for cleaning') }}</label>
                                <button name="action" value="request" class="rounded-lg border border-zem-border p-2 font-bold">{{ __('Save request') }}</button>
                            </form>
                        </details>
                        @endif
                    @endif
                </article>
            @empty
                <p>{{ __('Add rooms in QR Studio to start using Guest Services.') }}</p>
            @endforelse
        </div>
    </section>
    @if($department === null && $profiles->isNotEmpty())
        <section class="space-y-3 rounded-xl border border-zem-border bg-zem-card p-4">
            <h2 class="text-xl font-bold">{{ __('Staff departments') }}</h2>
            @foreach($profiles as $profile)
                <form method="post" action="{{ route('restaurant.hotel-services.department', $profile->id) }}" class="flex flex-wrap items-center gap-3">
                    @csrf @method('PATCH')
                    <label for="department-{{ $profile->id }}">{{ $profile->name }}</label>
                    <select id="department-{{ $profile->id }}" name="department" class="rounded-lg border border-zem-border bg-zem-bg p-2">
                        <option value="">{{ __('No access') }}</option>
                        @foreach($departments as $team)<option value="{{ $team }}" @selected($profile->guest_service_department === $team)>{{ __(ucfirst($team)) }}</option>@endforeach
                    </select>
                    <button class="font-bold">{{ __('Save') }}</button>
                </form>
            @endforeach
        </section>
    @endif
</div>
<script>
(() => {
    const url = new URL(window.location.href);
    if (Number(url.searchParams.get('page') || 1) > 1) return;
    url.searchParams.set('queue', '1');
    const notice = document.getElementById('hotel-request-notice');
    let busy = false;
    let submitting = false;
    document.addEventListener('submit', () => { submitting = true; });
    const ids = queue => new Set([...queue.querySelectorAll('[data-open-request]')].map(card => card.dataset.openRequest));
    let seen = ids(document.getElementById('hotel-request-queue'));

    let pending = false;
    async function refresh() {
        pending = true;
        const queue = document.getElementById('hotel-request-queue');
        if (busy || submitting || document.hidden || queue.contains(document.activeElement) || queue.querySelector('details[open]')) return;
        pending = false;
        busy = true;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 15000);
        try {
            const response = await fetch(url, {cache: 'no-store', signal: controller.signal});
            if (!response.ok || response.redirected) return;
            const dnd = new Set(JSON.parse(response.headers.get('X-DND-Rooms') || '[]').map(String));
            document.querySelectorAll('[data-dnd-room]').forEach(el => {
                el.hidden = !dnd.has(el.dataset.dndRoom);
                if (el.hidden && el.querySelector('input')) el.querySelector('input').checked = false;
            });
            const html = await response.text();
            if (submitting || queue.contains(document.activeElement) || queue.querySelector('details[open]')) return;
            const updated = new DOMParser().parseFromString(html, 'text/html').getElementById('hotel-request-queue');
            if (!updated) return;
            const current = ids(updated);
            if ([...current].some(id => !seen.has(id))) {
                notice.textContent = @js(__('New guest request'));
                notice.hidden = false;
            }
            seen = current;
            if (queue.innerHTML !== updated.innerHTML) queue.replaceWith(updated);
        } catch {
            // Retry on the next scheduled refresh.
        } finally {
            clearTimeout(timeout);
            busy = false;
        }
    }
    window.addEventListener('zemtab:refresh', refresh);
    document.addEventListener('visibilitychange', refresh);
    window.setInterval(() => { if (pending || !window.zemtabLive?.connected) refresh(); }, 10000);
    window.setInterval(() => { if (window.zemtabLive?.connected) refresh(); }, 120000);
})();
</script>
@endsection
