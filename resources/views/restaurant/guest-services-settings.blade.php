@php
    $serviceTypes = \App\Http\Controllers\HotelGuestServiceController::SERVICES;
    $serviceLinks = \App\Http\Controllers\HotelGuestServiceController::QR_LINKS;
    $labels = $serviceLinks + array_map(fn ($service) => $service[0], $serviceTypes);
    $enabled = [
        'menu' => $restaurant->settings['guest_services_menu'] ?? true,
        'information' => $restaurant->informationBoardEnabled(),
        'review' => $restaurant->reviewsEnabled(),
        'call' => true,
        'dnd' => $restaurant->settings['guest_services_dnd'] ?? false,
    ] + array_fill_keys($restaurant->settings['guest_services'] ?? [], true);
@endphp
<form method="post" action="{{ route('restaurant.hotel-services.settings') }}" class="mb-5 max-w-5xl space-y-4 rounded-xl border border-zem-border bg-zem-card p-5">
    @csrf @method('PATCH')
    <h2 class="text-xl font-bold">{{ __('Guest Services') }}</h2>
    <p class="text-sm text-zem-muted">{{ __('Choose where each service appears. Download separate codes from the room cards in Guest Services.') }}</p>
    @foreach($labels as $key => $label)
        @php($current = empty($enabled[$key]) ? 'off' : ($restaurant->settings['guest_service_placements'][$key] ?? (in_array($key, ['information', 'review'], true) ? 'both' : 'room')))
        <div class="grid items-center gap-2 rounded-lg border border-zem-border p-3 sm:grid-cols-3">
            <label for="guest-placement-{{ $key }}" class="font-semibold">{{ __($label) }}</label>
            <select id="guest-placement-{{ $key }}" name="placement[{{ $key }}]" class="rounded-lg border border-zem-border bg-zem-bg p-2">
                @foreach(['off' => 'Off', 'room' => 'Room QR', 'separate' => 'Separate QR', 'both' => 'Both'] as $value => $option)
                    <option value="{{ $value }}" @selected($current === $value)>{{ __($option) }}</option>
                @endforeach
            </select>
            @if($key === 'call' && blank($restaurant->phone))
                <p class="text-sm text-zem-muted">{{ __('Add the hotel phone number below to show this shortcut.') }}</p>
            @endif
            @if(isset($serviceTypes[$key]))
                <select name="routing[{{ $key }}]" aria-label="{{ __($label) }} · {{ __('Department') }}" class="rounded-lg border border-zem-border bg-zem-bg p-2">
                    @foreach(\App\Http\Controllers\HotelGuestServiceController::DEPARTMENTS as $team)
                        <option value="{{ $team }}" @selected(($restaurant->settings['guest_services_routing'][$key] ?? $serviceTypes[$key][1]) === $team)>{{ __(ucfirst($team)) }}</option>
                    @endforeach
                </select>
            @endif
        </div>
    @endforeach
    <button class="rounded-lg bg-zem-red px-4 py-2 font-bold text-white">{{ __('Save Guest Services') }}</button>
</form>

<section class="mb-5 max-w-5xl space-y-3 rounded-xl border border-zem-border bg-zem-card p-5">
    <h2 class="text-xl font-bold">{{ __('Custom guest requests') }}</h2>
    @foreach(($restaurant->settings['guest_custom_services'] ?? []) + ['' => []] as $key => $entry)
        <details class="rounded-lg border border-zem-border p-3">
            <summary class="cursor-pointer font-semibold">{{ $entry['label'] ?? __('Add custom request') }}</summary>
            <form method="post" action="{{ route('restaurant.hotel-services.custom', $key ? [$key] : []) }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                @csrf
                <label class="grid gap-1">{{ __('Service name') }}
                    <input name="label" value="{{ $entry['label'] ?? '' }}" maxlength="80" required class="rounded-lg border border-zem-border bg-zem-bg p-2">
                </label>
                <label class="grid gap-1">{{ __('Department') }}
                    <select name="department" class="rounded-lg border border-zem-border bg-zem-bg p-2">
                        @foreach(\App\Http\Controllers\HotelGuestServiceController::DEPARTMENTS as $team)
                            <option value="{{ $team }}" @selected(($entry['department'] ?? 'reception') === $team)>{{ __(ucfirst($team)) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="grid gap-1">{{ __('Where it appears') }}
                    <select name="placement" class="rounded-lg border border-zem-border bg-zem-bg p-2">
                        @foreach(['off'=>'Off','room'=>'Room QR','separate'=>'Separate QR','both'=>'Both'] as $value => $label)
                            <option value="{{ $value }}" @selected(($entry['placement'] ?? 'room') === $value)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="self-end py-2"><input type="checkbox" name="approval" value="1" @checked($entry['approval'] ?? false)> {{ __('Requires hotel confirmation') }}</label>
                <button class="w-fit rounded-lg bg-zem-red px-4 py-2 font-bold text-white">{{ __('Save custom request') }}</button>
            </form>
        </details>
    @endforeach
</section>
