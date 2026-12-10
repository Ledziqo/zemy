@extends('layouts.app', [
    'guestAppearance' => !empty($hotel->settings['guest_appearance']) ? \App\Support\GuestAppearance::colors($hotel) : null,
'robots' => 'noindex, nofollow', 'title' => $hotel->name.' · Guest Services'])

@section('content')
<main class="mx-auto max-w-2xl space-y-5 px-4 py-8">
    <header class="rounded-2xl border border-zem-border bg-zem-card p-5">
        @if($hotel->logo_path)
            <img src="{{ \App\Support\MenuImage::url($hotel->logo_path) }}" alt="" class="mb-4 h-16 max-w-full object-contain">
        @endif
        <p class="font-semibold text-zem-muted">{{ $room->displayLabel() }}</p>
        <h1 class="text-3xl font-bold">{{ $hotel->name }}</h1>
        <p class="text-zem-muted">{{ __('Guest Services') }}</p>
    </header>
    @if($selectedService === null)
    <nav class="grid gap-3" aria-label="Hotel services">
        @if(($hotel->settings['guest_services_menu'] ?? true) && $hotel->guestServiceOnQr('menu', 'room'))
            <a class="rounded-xl border border-zem-border bg-zem-card p-4 font-bold" href="{{ route('menu.show', [$hotel->slug, $room->table_number, 'room_menu' => 1]) }}">{{ __('Room service menu') }}</a>
        @endif
        @if($hotel->informationBoardEnabled() && $hotel->guestServiceOnQr('information', 'room'))
            <a class="rounded-xl border border-zem-border bg-zem-card p-4 font-bold" href="{{ \App\Support\PublicMenuCache::informationUrl($hotel) }}">{{ __('Hotel information') }}</a>
        @endif
        @if($hotel->reviewsEnabled() && $hotel->guestServiceOnQr('review', 'room'))
            <a class="rounded-xl border border-zem-border bg-zem-card p-4 font-bold" href="{{ route('reviews.show', $hotel->slug) }}">{{ __('Leave private feedback') }}</a>
        @endif
    </nav>
    @endif
    @php($receptionPhone = preg_replace('/[^0-9+]/', '', (string) $hotel->phone))
    @if($receptionPhone && ($selectedService === 'call' || ($selectedService === null && $hotel->guestServiceOnQr('call', 'room'))))
        <a href="tel:{{ $receptionPhone }}" class="block rounded-xl border border-zem-border bg-zem-card p-4 font-bold">{{ __('Call reception') }}</a>
    @endif
    @php($roomRoute = [$hotel->slug, $room->table_number])
    @if($selectedService === 'call')
        {{-- This card opens a phone shortcut. --}}
    @elseif(!$verified)
        <form method="post" action="{{ route('hotel.guest.unlock', $roomRoute) }}" class="space-y-3 rounded-xl border border-zem-border bg-zem-card p-4">
            @csrf
            <label class="block font-bold" for="room-code">{{ __('Room access code') }}</label>
            <p class="text-sm text-zem-muted">{{ __('Ask reception for your code to use room services.') }}</p>
            <input id="room-code" name="code" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" required class="w-full rounded-lg border border-zem-border bg-zem-bg p-3">
            <button class="rounded-lg bg-zem-red px-4 py-2 font-bold text-white">{{ __('Unlock room services') }}</button>
        </form>
    @else
        @if(($hotel->settings['guest_services_dnd'] ?? false) && ($selectedService === 'dnd' || ($selectedService === null && $hotel->guestServiceOnQr('dnd', 'room'))))
            <form method="post" action="{{ route('hotel.guest.preference', $roomRoute) }}" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-zem-border bg-zem-card p-4">
                @csrf
                <input type="hidden" name="enabled" value="{{ $room->do_not_disturb ? 0 : 1 }}">
                <p><strong>{{ __('Do Not Disturb') }}</strong> · {{ $room->do_not_disturb ? __('On') : __('Off') }}</p>
                <button class="rounded-lg border border-zem-border px-4 py-2 font-bold">{{ $room->do_not_disturb ? __('Turn off') : __('Turn on') }}</button>
            </form>
        @endif
        @if($decisions->isNotEmpty())
            <section class="space-y-3 rounded-xl border border-zem-border bg-zem-card p-4">
                <h2 class="font-bold">{{ __('Request updates') }}</h2>
                @foreach($decisions as $item)
                    <article class="rounded-lg border border-zem-border p-3">
                        <strong>{{ __($item->service_label ?? $item->service) }}</strong>
                        <p>{{ __(['awaiting_hotel' => 'Waiting for hotel confirmation', 'awaiting_guest' => 'Fee awaiting your approval', 'confirmed' => 'Confirmed', 'declined' => 'Declined by the hotel', 'guest_declined' => 'Fee declined'][$item->approval_status]) }}</p>
                        @if($item->decision_note)<p class="break-words">{{ $item->decision_note }}</p>@endif
                        @if($item->quoted_fee !== null)<p>{{ number_format($item->quoted_fee, 2) }} ETB</p>@endif
                        @if($item->approval_status === 'awaiting_guest')
                            <form method="post" action="{{ route('hotel.guest.quote', [...$roomRoute, $item->id]) }}" class="mt-2 flex flex-wrap gap-3">
                                @csrf
                                <button name="answer" value="accept" class="rounded-lg bg-zem-red px-4 py-2 font-bold text-white">{{ __('Accept fee') }}</button>
                                <button name="answer" value="decline" class="rounded-lg border border-zem-border px-4 py-2 font-bold">{{ __('Decline') }}</button>
                            </form>
                        @endif
                    </article>
                @endforeach
            </section>
        @endif
        @foreach($services as $key => [$label, $team])
            <details class="rounded-xl border border-zem-border bg-zem-card p-4">
                <summary class="cursor-pointer font-bold">{{ __($label) }}</summary>
                <form method="post" action="{{ route('hotel.guest.submit', $roomRoute) }}" class="mt-3 space-y-3">
                    @csrf
                    <input type="hidden" name="service" value="{{ $key }}">
                    @if(in_array($key, ['towels', 'pillows', 'toiletries']))
                        <label class="block">{{ __('Quantity') }} <input name="quantity" type="number" value="1" min="1" max="10" class="ml-2 rounded-lg border border-zem-border bg-zem-bg p-2"></label>
                    @endif
                    <label class="block">{{ __('Note (optional)') }}<textarea name="note" maxlength="1000" rows="2" class="mt-1 w-full rounded-lg border border-zem-border bg-zem-bg p-2"></textarea></label>
                    <label class="block">{{ __('Preferred time (optional, Ethiopia time)') }}
                        <input type="datetime-local" name="preferred_at" class="mt-1 w-full rounded-lg border border-zem-border bg-zem-bg p-2">
                    </label>
                    @if($key === 'cleaning' && $room->do_not_disturb)
                        <label class="block"><input type="checkbox" name="clear_dnd" value="1" required> {{ __('Turn off Do Not Disturb and request cleaning') }}</label>
                    @endif
                    <button class="rounded-lg bg-zem-red px-4 py-2 font-bold text-white">{{ __('Send request') }}</button>
                </form>
            </details>
        @endforeach
    @endif
</main>
@endsection
