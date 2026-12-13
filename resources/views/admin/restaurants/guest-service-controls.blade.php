            @if($restaurant->isHotel() || $restaurant->isBoth())
                <details class="mt-4 rounded-lg border border-zem-border p-3" @if($errors->any()) open @endif>
                    <summary class="cursor-pointer font-bold">Guest Services · {{ $restaurant->guestServicesEnabled() ? 'Enabled' : 'Off' }}</summary>
                    <form method="post" action="{{ route('admin.restaurants.guest-services', $restaurant) }}" class="mt-3 grid gap-2">
                        @csrf @method('PATCH')
                        <input type="hidden" name="enabled" value="0">
                        <label><input type="checkbox" name="enabled" value="1" @checked($restaurant->guestServicesEnabled())> Enable room QR Guest Services</label>
                        <input type="hidden" name="menu" value="0">
                        <label><input type="checkbox" name="menu" value="1" @checked($restaurant->settings['guest_services_menu'] ?? true)> Show room service menu</label>
                        <label><input type="checkbox" name="dnd" value="1" @checked($restaurant->settings['guest_services_dnd'] ?? false)> Do Not Disturb</label>
                        @php($qrServices = ['menu' => 'Room service menu', 'information' => 'Hotel information', 'review' => 'Guest reviews', 'call' => 'Call reception', 'dnd' => 'Do Not Disturb'] + array_map(fn ($service) => $service[0], \App\Http\Controllers\HotelGuestServiceController::SERVICES))
                        <div class="mt-3 space-y-2">
                            <h3 class="font-bold">Where each service appears</h3>
                            <p class="text-sm text-zem-muted">Enabled services go on the main room QR by default. Choose a separate card for services you want guests to scan on their own.</p>
                            @foreach($qrServices as $key => $label)
                                @php($placement = $restaurant->settings['guest_service_placements'][$key] ?? (in_array($key, ['information', 'review'], true) ? 'both' : 'room'))
                                <label class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-zem-border p-2">
                                    <span>{{ $label }}</span>
                                    <select name="placement[{{ $key }}]" aria-label="{{ $label }} placement" class="rounded-lg border border-zem-border bg-zem-bg p-2">
                                        <option value="room" @selected($placement === 'room')>Main room QR</option>
                                        <option value="separate" @selected($placement === 'separate')>Separate card</option>
                                        <option value="both" @selected($placement === 'both')>Both</option>
                                        <option value="off" @selected($placement === 'off')>Off</option>
                                    </select>
                                </label>
                            @endforeach
                        </div>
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
