@extends('layouts.app', [
    'guestAppearance' => !empty($hotel->settings['guest_appearance']) ? \App\Support\GuestAppearance::colors($hotel) : null,
'robots' => 'noindex, nofollow', 'title' => $hotel->name.' · Guest Services'])

@section('content')
@php
    $links = [];
    $roomMenuUrl = null;
    if ($selectedService === null) {
        if (($hotel->settings['guest_services_menu'] ?? true) && $hotel->guestServiceOnQr('menu', 'room')) {
            $roomMenuUrl = route('menu.show', [$hotel->slug, $room->table_number, 'room_menu' => 1]);
            $links[] = ['menu', 'Room service menu', 'Browse food and drinks', $roomMenuUrl];
        }
        if ($hotel->informationBoardEnabled() && $hotel->guestServiceOnQr('information', 'room')) {
            $links[] = ['guide', 'Hotel information', 'Wi-Fi, breakfast and more', \App\Support\PublicMenuCache::informationUrl($hotel)];
        }
        if ($hotel->reviewsEnabled() && $hotel->guestServiceOnQr('review', 'room')) {
            $links[] = ['message', 'Leave private feedback', 'Share it with hotel management', route('reviews.show', $hotel->slug)];
        }
    }
    $receptionPhone = preg_replace('/[^0-9+]/', '', (string) $hotel->phone);
    if ($receptionPhone && ($selectedService === 'call' || ($selectedService === null && $hotel->guestServiceOnQr('call', 'room')))) {
        $links[] = ['phone', 'Call reception', 'Speak to the front desk', 'tel:'.$receptionPhone];
    }
    $roomHelpUrl = $services ? ($verified ? '#room-requests' : '#room-access') : null;
    if (!$roomHelpUrl && $receptionPhone && $hotel->guestServiceOnQr('call', 'room')) {
        $roomHelpUrl = 'tel:'.$receptionPhone;
    }
    $showRoomBar = $selectedService === null && ($roomMenuUrl || $roomHelpUrl);
    $serviceIcons = ['towels'=>'linen', 'pillows'=>'bed', 'toiletries'=>'drop', 'cleaning'=>'sparkle',
        'maintenance'=>'settings', 'laundry'=>'linen', 'late_checkout'=>'clock', 'airport_pickup'=>'car'];
@endphp
<main id="guest-room-home" @class(['guest-room-with-shortcuts' => $showRoomBar, 'mx-auto max-w-lg space-y-5 px-4 pb-10 pt-5 sm:pt-8'])>
    <header class="flex items-center gap-4 rounded-2xl border border-zem-border bg-zem-card p-5">
        @if($hotel->logo_path)
            <img src="{{ \App\Support\MenuImage::url($hotel->logo_path) }}" alt="" class="h-16 w-16 shrink-0 rounded-xl bg-white object-contain p-1">
        @else
            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-zem-soft font-bold">{{ mb_substr($hotel->name, 0, 1) }}</span>
        @endif
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wider text-zem-muted">{{ $room->displayLabel() }}</p>
            <h1 class="break-words text-2xl font-extrabold">{{ $hotel->name }}</h1>
            <p class="text-sm text-zem-muted">{{ __('Guest Services') }}</p>
        </div>
    </header>
    @if($links)
        <nav class="grid gap-2" aria-label="{{ __('Hotel services') }}">
            @foreach($links as [$icon, $title, $description, $url])
                <a href="{{ $url }}" class="flex min-h-16 items-center gap-3 rounded-xl border border-zem-border bg-zem-card p-3 transition hover:border-zem-gold focus-visible:outline">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-zem-soft text-zem-gold"><x-ui-icon :name="$icon" class="h-5 w-5" /></span>
                    <span class="min-w-0 flex-1"><strong class="block">{{ __($title) }}</strong><span class="block text-sm text-zem-muted">{{ __($description) }}</span></span>
                    <x-ui-icon name="chevron-right" class="h-4 w-4 shrink-0 text-zem-muted" />
                </a>
            @endforeach
        </nav>
    @endif
    @php($roomRoute = [$hotel->slug, $room->table_number])
    @if($selectedService === 'call')
        {{-- This card opens a phone shortcut. --}}
    @elseif(!$verified)
        <form id="room-access" method="post" action="{{ route('hotel.guest.unlock', $roomRoute) }}" class="space-y-3 rounded-xl border border-zem-border bg-zem-card p-4">
            @csrf
            <label class="block font-bold" for="room-code">{{ __('Room access code') }}</label>
            <p class="text-sm text-zem-muted">{{ __('Ask reception for your code to use room services.') }}</p>
            <input id="room-code" name="code" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" required class="w-full rounded-lg border border-zem-border bg-zem-bg p-3">
            <button class="rounded-lg bg-zem-red px-4 py-2 font-bold text-white">{{ __('Unlock room services') }}</button>
        </form>
    @else
        @if(($hotel->settings['guest_services_dnd'] ?? false) && ($selectedService === 'dnd' || ($selectedService === null && $hotel->guestServiceOnQr('dnd', 'room'))))
            <form method="post" action="{{ route('hotel.guest.preference', $roomRoute) }}" class="rounded-xl border border-zem-border bg-zem-card p-4">
                @csrf
                <input type="hidden" name="enabled" value="{{ $room->do_not_disturb ? 0 : 1 }}">
                <div class="flex items-center gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg {{ $room->do_not_disturb ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">
                        <x-ui-icon :name="$room->do_not_disturb ? 'bell-off' : 'bell'" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="font-bold">{{ __('Do Not Disturb') }}</p>
                        <p class="text-xs text-zem-muted">{{ $room->do_not_disturb ? __('Housekeeping can see you want privacy.') : __('Housekeeping can knock on your door.') }}</p>
                    </div>
                    <button type="submit" aria-label="{{ __('Do Not Disturb') }}" role="switch" aria-checked="{{ $room->do_not_disturb ? 'true' : 'false' }}" class="min-h-11 shrink-0 rounded-full px-4 text-sm font-bold {{ $room->do_not_disturb ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">{{ $room->do_not_disturb ? __('On') : __('Off') }}</button>
                </div>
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
        @if($services && $selectedService === null)
            <h2 id="room-requests" class="text-lg font-extrabold">{{ __('Request something') }}</h2>
        @endif
        @foreach($services as $key => [$label, $team])
            <details class="group rounded-xl border border-zem-border bg-zem-card p-3" @if($selectedService === $key) open @endif>
                <summary class="flex min-h-11 cursor-pointer list-none items-center gap-3 font-bold [&::-webkit-details-marker]:hidden">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-zem-soft text-zem-gold"><x-ui-icon :name="$serviceIcons[$key] ?? 'bell'" class="h-5 w-5" /></span>
                    <span class="min-w-0 flex-1 break-words">{{ __($label) }}</span>
                    <x-ui-icon name="chevron-down" class="h-4 w-4 shrink-0 text-zem-muted group-open:rotate-180" />
                </summary>
                <form method="post" action="{{ route('hotel.guest.submit', $roomRoute) }}" class="mt-3 space-y-3">
                    @csrf
                    <input type="hidden" name="service" value="{{ $key }}">
                    @if(in_array($key, ['towels', 'pillows', 'toiletries']))
                        <label class="block">{{ __('Quantity') }} <input name="quantity" type="number" value="1" min="1" max="10" class="ml-2 rounded-lg border border-zem-border bg-zem-bg p-2"></label>
                    @endif
                    <label class="block">{{ __('Note (optional)') }}<textarea name="note" maxlength="1000" rows="2" class="mt-1 w-full rounded-lg border border-zem-border bg-zem-bg p-2"></textarea></label>
                    <label class="block">{{ __('Preferred time (optional)') }}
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
    @if($showRoomBar)
        <nav class="guest-actions guest-room-shortcuts" aria-label="{{ __('Guest room shortcuts') }}">
            <div class="guest-actions-inner" style="--guest-action-count:{{ 1 + (int) (bool) $roomMenuUrl + (int) (bool) $roomHelpUrl }}">
                <a href="#guest-room-home" class="guest-action-button" aria-current="page"><x-ui-icon name="overview" /><span>{{ __('Home') }}</span></a>
                @if($roomMenuUrl)<a href="{{ $roomMenuUrl }}" class="guest-action-button"><x-ui-icon name="menu" /><span>{{ __('Room Service') }}</span></a>@endif
                @if($roomHelpUrl)<a href="{{ $roomHelpUrl }}" class="guest-action-button"><x-ui-icon name="bell" /><span>{{ __('Get Help') }}</span></a>@endif
            </div>
        </nav>
    @endif
</main>
@endsection
