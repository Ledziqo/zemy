<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Support\PublicMenuCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class HotelGuestServiceController extends Controller
{
    public const SERVICES = [
        'towels' => ['Extra towels', 'housekeeping'],
        'pillows' => ['Extra pillows', 'housekeeping'],
        'toiletries' => ['Toiletries', 'housekeeping'],
        'cleaning' => ['Clean my room', 'housekeeping'],
        'maintenance' => ['Report a problem', 'maintenance'],
        'laundry' => ['Laundry', 'housekeeping'],
        'late_checkout' => ['Late checkout', 'reception'],
        'airport_pickup' => ['Airport pickup', 'reception'],
    ];

    public const QR_LINKS = [
        'menu' => 'Room service menu', 'information' => 'Hotel information',
        'review' => 'Private guest feedback', 'dnd' => 'Do Not Disturb', 'call' => 'Call reception',
    ];

    public const DEPARTMENTS = ['housekeeping', 'maintenance', 'reception'];

    public function show(Request $request, string $slug, string $number)
    {
        [$hotel, $room] = $this->guestRoom($slug, $number);
        $selected = $request->validate(['service' => ['sometimes', 'string', Rule::in(array_keys($this->services($hotel) + self::QR_LINKS))]])['service'] ?? null;
        $services = $this->services($hotel);
        if ($selected !== null) {
            abort_unless(isset($this->printServices($hotel)[$selected]), 404);
            $destination = match ($selected) {
                'menu' => route('menu.show', [$hotel->slug, $room->table_number, 'room_menu' => 1]),
                'information' => PublicMenuCache::informationUrl($hotel),
                'review' => route('reviews.show', $hotel->slug),
                default => null,
            };
            if ($destination) return redirect()->to($destination)->header('Cache-Control', 'private, no-store');
            $services = array_intersect_key($services, [$selected => true]);
        } else {
            $services = array_filter($services, fn ($key) => $hotel->guestServiceOnQr($key, 'room'), ARRAY_FILTER_USE_KEY);
        }

        return response()->view('menu.hotel-services', [
            'hotel' => $hotel, 'room' => $room, 'services' => $services, 'selectedService' => $selected,
            'verified' => $room->hasGuestServiceAccess($request),
            'decisions' => $room->hasGuestServiceAccess($request)
                ? $this->stayRequests($hotel, $room)->whereNotNull('approval_status')->where('approval_status', '!=', 'stay_ended')
                    ->when($selected, fn ($query) => $query->where('service', $selected))->latest('id')->limit(20)->get()
                : collect(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function unlock(Request $request, string $slug, string $number)
    {
        [, $room] = $this->guestRoom($slug, $number);
        $data = $request->validate(['code' => ['required', 'digits:8']]);
        if (!$room->guest_service_code || !Hash::check($data['code'], $room->guest_service_code)) {
            return back()->withErrors(['code' => 'That room code did not match. Ask reception for your current code.']);
        }
        $request->session()->put('hotel_room_access.'.$room->id, $room->guest_service_code);
        return back()->with('success', 'Room services unlocked.');
    }

    public function submit(Request $request, string $slug, string $number)
    {
        [$hotel, $room] = $this->guestRoom($slug, $number);
        DB::transaction(function () use ($request, $hotel, $room) {
            $hotel = Restaurant::lockForUpdate()->findOrFail($hotel->id);
            abort_unless($hotel->guestServicesEnabled(), 404);
            $room = $hotel->tables()->where('is_active', true)->lockForUpdate()->findOrFail($room->id);
            abort_unless($room->hasGuestServiceAccess($request), 403);
            $this->record($request, $hotel, $room, true);
        });
        return back()->with('success', 'Request sent.');
    }

    public function preference(Request $request, string $slug, string $number)
    {
        [$hotel, $room] = $this->guestRoom($slug, $number);
        abort_unless($hotel->settings['guest_services_dnd'] ?? false, 404);
        $data = $request->validate(['enabled' => ['required', 'boolean']]);
        DB::transaction(function () use ($request, $hotel, $room, $data) {
            $hotel = Restaurant::lockForUpdate()->findOrFail($hotel->id);
            abort_unless($hotel->guestServicesEnabled(), 404);
            $room = $hotel->tables()->where('is_active', true)->lockForUpdate()->findOrFail($room->id);
            abort_unless($room->hasGuestServiceAccess($request), 403);
            abort_unless($hotel->settings['guest_services_dnd'] ?? false, 404);
            $room->forceFill(['do_not_disturb' => $data['enabled']])->save();
            \App\Support\WorkBoardRevision::bumpAfterCommit($hotel->id);
        });
        return back()->with('success', 'Room preference updated.');
    }

    public function board(Request $request)
    {
        [$hotel, $department] = $this->staffHotel($request);
        $requests = $this->queue($hotel, $department)
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'in_progress' THEN 1 ELSE 2 END")
            ->latest('id')->paginate(30);
        if ($request->boolean('queue')) {
            return response()->view('restaurant.hotel-service-queue', compact('requests', 'department'))
                ->header('X-DND-Rooms', $hotel->tables()->where('is_active', true)->where('do_not_disturb', true)->pluck('id')->toJson())
                ->header('Cache-Control', 'private, no-store');
        }
        $rooms = $hotel->tables()->where('is_active', true)->get()->filter(fn ($room) => $room->isRoomServicePoint());
        return response()->view('restaurant.hotel-services', [
            'hotel' => $hotel, 'department' => $department, 'rooms' => $rooms,
            'requests' => $requests,
            'services' => $this->services($hotel),
            'printServices' => $this->printServices($hotel),
            'profiles' => $department === null ? $hotel->staffProfiles()->where('role', 'cashier')->where('is_active', true)->get() : collect(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function manageRoom(Request $request, int $roomId)
    {
        [$hotel, $department] = $this->staffHotel($request);
        abort_unless($department === null || $department === 'reception', 403);
        $data = $request->validate(['action' => ['required', Rule::in(['issue', 'end', 'request'])]]);
        return DB::transaction(function () use ($request, $hotel, $roomId, $data) {
            $hotel = Restaurant::lockForUpdate()->findOrFail($hotel->id);
            abort_unless($hotel->guestServicesEnabled(), 404);
            $room = $hotel->tables()->where('is_active', true)->lockForUpdate()->findOrFail($roomId);
            abort_unless($room->isRoomServicePoint(), 404);
            if ($data['action'] === 'request') {
                $this->record($request, $hotel, $room);
                return back()->with('success', 'Request logged.');
            }

            $this->stayRequests($hotel, $room)->whereIn('approval_status', ['awaiting_hotel', 'awaiting_guest'])
                ->update(['approval_status' => 'stay_ended', 'status' => 'declined', 'updated_at' => now()]);
            $code = $data['action'] === 'issue' ? (string) random_int(10000000, 99999999) : null;
            $room->forceFill(['guest_service_code' => $code ? Hash::make($code) : null, 'do_not_disturb' => false])->save();
            $hotel->guestSessions()->where('table_id', $room->id)->whereNull('closed_at')
                ->update(['closed_at' => now()]);
            \App\Support\WorkBoardRevision::bumpAfterCommit($hotel->id);
            return back()->with($code ? ['room_code' => $code, 'code_room' => $room->displayLabel()] : ['success' => 'Room access ended.']);
        });
    }

    public function updateRequest(Request $request, int $id)
    {
        [$hotel, $department] = $this->staffHotel($request);
        $data = $request->validate([
            'action' => ['required', Rule::in(['claim', 'complete', 'route', 'confirm', 'decline'])],
            'department' => ['required_if:action,route', Rule::in(self::DEPARTMENTS)],
            'fee' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'decision_note' => ['nullable', 'string', 'max:500'],
        ]);
        $profile = $request->attributes->get('staff_profile');
        DB::transaction(function () use ($hotel, $department, $id, $data, $profile) {
            $query = $this->queue($hotel, $department)->where('id', $id);
            $item = (clone $query)->lockForUpdate()->first();
            abort_unless($item, 404);
            abort_if(in_array($item->status, ['completed', 'declined'], true), 409);
            if (in_array($data['action'], ['confirm', 'decline'], true)) {
                abort_unless($department === null || $department === 'reception', 403);
                abort_unless($item->approval_status === 'awaiting_hotel', 409);
                $fee = (float) ($data['fee'] ?? 0);
                $declined = $data['action'] === 'decline';
                abort_if(!$declined && $fee > 0 && !$item->stay_key, 422, 'Confirm fees directly with guests who called reception.');
                $changes = [
                    'approval_status' => $declined ? 'declined' : ($fee > 0 ? 'awaiting_guest' : 'confirmed'),
                    'status' => $declined ? 'declined' : $item->status,
                    'quoted_fee' => !$declined && $fee > 0 ? $fee : null,
                    'decision_note' => $data['decision_note'] ?? null,
                ];
            } elseif ($data['action'] === 'route') {
                abort_unless($department === null || $department === 'reception', 403);
                $changes = ['department' => $data['department'], 'status' => 'pending', 'assigned_profile_id' => null, 'assigned_name' => null];
            } elseif ($data['action'] === 'claim') {
                abort_if($item->approval_status && $item->approval_status !== 'confirmed', 409);
                abort_unless($item->status === 'pending', 409);
                $changes = ['status' => 'in_progress', 'assigned_profile_id' => $profile->id, 'assigned_name' => $profile->name];
            } else {
                abort_if($item->approval_status && $item->approval_status !== 'confirmed', 409);
                abort_unless($department === null || $department === 'reception' || $item->status === 'pending' || ($item->assigned_profile_id !== null && $item->assigned_profile_id == $profile->id), 403);
                $changes = ['status' => 'completed'];
                if ($item->status === 'pending') {
                    $changes += ['assigned_profile_id' => $profile->id, 'assigned_name' => $profile->name];
                }
            }
            $query->update($changes + ['updated_at' => now()]);
            \App\Support\WorkBoardRevision::bumpAfterCommit($hotel->id);
        });
        return back()->with('success', 'Request updated.');
    }

    public function answerQuote(Request $request, string $slug, string $number, int $id)
    {
        [$hotel, $room] = $this->guestRoom($slug, $number);
        $answer = $request->validate(['answer' => ['required', Rule::in(['accept', 'decline'])]])['answer'];
        DB::transaction(function () use ($request, $hotel, $room, $id, $answer) {
            $room = $hotel->tables()->where('is_active', true)->lockForUpdate()->findOrFail($room->id);
            abort_unless($room->hasGuestServiceAccess($request), 403);
            $accepted = $answer === 'accept';
            $updated = $this->stayRequests($hotel, $room)->where('id', $id)->where('approval_status', 'awaiting_guest')
                ->update(['approval_status' => $accepted ? 'confirmed' : 'guest_declined',
                    'status' => $accepted ? 'pending' : 'declined', 'updated_at' => now()]);
            abort_unless($updated, 409);
            \App\Support\WorkBoardRevision::bumpAfterCommit($hotel->id);
        });

        return back()->with('success', $answer === 'accept' ? 'Fee accepted. Your request is confirmed.' : 'You declined the fee.');
    }

    private function stayRequests(Restaurant $hotel, RestaurantTable $room)
    {
        return DB::table('hotel_guest_requests')->where('restaurant_id', $hotel->id)
            ->where('room_id', $room->id)->where('stay_key', $this->stayKey($room));
    }

    private function stayKey(RestaurantTable $room): string
    {
        return hash('sha256', (string) $room->guest_service_code);
    }

    public function saveCustomService(Request $request, ?string $key = null)
    {
        [$hotel, $department] = $this->staffHotel($request);
        abort_unless($department === null, 403);
        $data = $request->validate([
            'label' => ['required', 'string', 'max:80'],
            'department' => ['required', Rule::in(self::DEPARTMENTS)],
            'placement' => ['required', Rule::in(['off', 'room', 'separate', 'both'])],
            'approval' => ['sometimes', 'boolean'],
        ]);
        DB::transaction(function () use ($hotel, $key, $data) {
            $hotel = Restaurant::lockForUpdate()->findOrFail($hotel->id);
            abort_unless($hotel->guestServicesEnabled(), 404);
            $settings = $hotel->settings ?? [];
            $custom = $settings['guest_custom_services'] ?? [];
            if ($key !== null) abort_unless(isset($custom[$key]), 404);
            else abort_if(count($custom) >= 30, 422, 'A hotel can configure up to 30 custom services.');
            $key ??= 'custom-'.\Illuminate\Support\Str::uuid();
            $custom[$key] = $data + ['approval' => false];
            $settings['guest_custom_services'] = $custom;
            $settings['guest_service_placements'][$key] = $data['placement'];
            $hotel->update(['settings' => $settings]);
        });
        PublicMenuCache::bump($hotel->fresh());

        return back()->with('success', 'Custom service saved.');
    }

    public function department(Request $request, int $profileId)
    {
        [$hotel, $department] = $this->staffHotel($request);
        abort_unless($department === null, 403);
        $data = $request->validate(['department' => ['nullable', Rule::in(self::DEPARTMENTS)]]);
        $hotel->staffProfiles()->where('role', 'cashier')->findOrFail($profileId)
            ->forceFill(['guest_service_department' => ($data['department'] ?? null)])->save();
        return back()->with('success', 'Staff department updated.');
    }

    private function printServices(Restaurant $hotel): array
    {
        $labels = array_map(fn ($service) => $service[0], $this->services($hotel));
        foreach ([
            'menu' => $hotel->settings['guest_services_menu'] ?? true,
            'dnd' => $hotel->settings['guest_services_dnd'] ?? false,
            'information' => $hotel->informationBoardEnabled(),
            'review' => $hotel->reviewsEnabled(),
            'call' => filled($hotel->phone),
        ] as $key => $enabled) {
            if ($enabled) $labels[$key] = self::QR_LINKS[$key];
        }

        return array_filter($labels, fn ($key) => $hotel->guestServiceOnQr($key, 'separate'), ARRAY_FILTER_USE_KEY);
    }

    public function printQr(Request $request, int $roomId, string $service)
    {
        [$hotel, $department] = $this->staffHotel($request);
        abort_unless($department === null || $department === 'reception', 403);
        $room = $hotel->tables()->where('is_active', true)->findOrFail($roomId);
        abort_unless($room->isRoomServicePoint() && isset($this->printServices($hotel)[$service]), 404);
        $url = route('hotel.guest.show', [$hotel->slug, $room->table_number, 'service' => $service]);
        $qr = (new \Endroid\QrCode\Builder\Builder(
            writer: new \Endroid\QrCode\Writer\SvgWriter(),
            data: $url,
            size: 360,
            margin: 24,
        ))->build();

        return response($qr->getString(), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="room-'.$room->id.'-'.$service.'.svg"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function managerSettings(Request $request)
    {
        [$hotel, $department] = $this->staffHotel($request);
        abort_unless($department === null, 403);
        $keys = implode(',', array_keys(self::SERVICES + self::QR_LINKS));
        $data = $request->validate([
            'placement' => ['required', 'array:'.$keys, 'required_array_keys:'.$keys],
            'placement.*' => ['required', Rule::in(['off', 'room', 'separate', 'both'])],
            'routing' => ['sometimes', 'array:'.implode(',', array_keys(self::SERVICES))],
            'routing.*' => [Rule::in(self::DEPARTMENTS)],
        ]);

        DB::transaction(function () use ($hotel, $data) {
            $hotel = Restaurant::lockForUpdate()->findOrFail($hotel->id);
            abort_unless($hotel->guestServicesEnabled(), 404);
            $placement = $data['placement'];
            $enabled = fn ($key) => $placement[$key] !== 'off';
            $hotel->update(['settings' => array_merge($hotel->settings ?? [], [
                'guest_service_placements' => array_replace($hotel->settings['guest_service_placements'] ?? [], $placement),
                'guest_services' => array_values(array_filter(array_keys(self::SERVICES), $enabled)),
                'guest_services_routing' => $data['routing'] ?? [],
                'guest_services_menu' => $enabled('menu'),
                'guest_services_dnd' => $enabled('dnd'),
                'information_board_enabled' => $enabled('information'),
                'reviews_enabled' => $enabled('review'),
            ])]);
            if (!$enabled('dnd')) {
                $hotel->tables()->update(['do_not_disturb' => false]);
            }
        });
        PublicMenuCache::bump($hotel->fresh());
        \App\Support\QrSetupPackStore::invalidate((int) $hotel->id);

        return back()->with('success', 'Guest Services settings saved.');
    }

    public function settings(Request $request, Restaurant $restaurant)
    {
        abort_unless($restaurant->isHotel() || $restaurant->isBoth(), 404);
        $data = $request->validate([
            'enabled' => ['required', 'boolean'], 'menu' => ['required', 'boolean'], 'dnd' => ['sometimes', 'boolean'],
            'services' => ['sometimes', 'array'], 'services.*' => [Rule::in(array_keys(self::SERVICES))],
            'placement' => ['sometimes', 'array'],
            'placement.*' => [Rule::in(['off', 'room', 'separate', 'both'])],
            'routing' => ['sometimes', 'array:'.implode(',', array_keys(self::SERVICES))],
            'routing.*' => [Rule::in(self::DEPARTMENTS)],
        ]);
        DB::transaction(function () use ($restaurant, $data) {
            $hotel = Restaurant::lockForUpdate()->findOrFail($restaurant->id);
            $hotel->update(['settings' => array_merge($hotel->settings ?? [], [
                'guest_services_menu' => (bool) $data['menu'],
                'guest_services_enabled' => (bool) $data['enabled'],
                'guest_services_dnd' => (bool) ($data['dnd'] ?? false),
                'guest_services' => $data['services'] ?? [],
                'guest_services_routing' => $data['routing'] ?? [],
                'guest_service_placements' => array_replace($hotel->settings['guest_service_placements'] ?? [], $data['placement'] ?? []),
            ])]);
            if (!$data['enabled']) {
                $hotel->tables()->update(['guest_service_code' => null, 'do_not_disturb' => false]);
            } elseif (empty($data['dnd'])) {
                $hotel->tables()->update(['do_not_disturb' => false]);
            }
        });
        PublicMenuCache::bump($restaurant->fresh());
        return back()->with('success', 'Guest Services settings saved.');
    }

    private function guestRoom(string $slug, string $number): array
    {
        $hotel = Restaurant::where('slug', $slug)->where('is_active', true)->firstOrFail();
        abort_unless($hotel->guestServicesEnabled() && $hotel->serviceAccessAllowed($hotel->latestSubscription()), 404);
        $room = $hotel->tables()->where('table_number', $number)->where('is_active', true)->firstOrFail();
        abort_unless($room->isRoomServicePoint(), 404);
        return [$hotel, $room];
    }

    private function staffHotel(Request $request): array
    {
        $hotel = $request->user()->restaurant;
        abort_unless($hotel && $hotel->guestServicesEnabled(), 404);
        $profile = $request->attributes->get('staff_profile');
        abort_unless($profile && ($profile->role === 'owner_manager' || ($profile->role === 'cashier' && in_array($profile->guest_service_department, self::DEPARTMENTS, true))), 403);
        return [$hotel, $profile->role === 'owner_manager' ? null : $profile->guest_service_department];
    }

    private function services(Restaurant $hotel): array
    {
        $services = array_intersect_key(self::SERVICES, array_flip($hotel->settings['guest_services'] ?? []));
        foreach ($services as $key => [$label, $department]) {
            $services[$key] = [$label, $hotel->settings['guest_services_routing'][$key] ?? $department];
        }
        foreach ($hotel->settings['guest_custom_services'] ?? [] as $key => $entry) {
            if ($entry['placement'] !== 'off') $services[$key] = [$entry['label'], $entry['department']];
        }
        return $services;
    }

    private function queue(Restaurant $hotel, ?string $department)
    {
        return DB::table('hotel_guest_requests')->where('restaurant_id', $hotel->id)
            ->when($department && $department !== 'reception', fn ($query) => $query->where('department', $department));
    }

    private function record(Request $request, Restaurant $hotel, RestaurantTable $room, bool $fromGuest = false): void
    {
        $services = $this->services($hotel);
        $data = $request->validate([
            'service' => ['required', Rule::in(array_keys($services))],
            'quantity' => ['nullable', 'integer', 'between:1,10'],
            'note' => ['nullable', 'string', 'max:1000'],
            'clear_dnd' => ['sometimes', 'boolean'],
            'preferred_at' => ['nullable', 'date_format:Y-m-d\\TH:i'],
        ]);
        if ($data['service'] === 'cleaning' && $room->do_not_disturb) {
            if (empty($data['clear_dnd'])) {
                throw \Illuminate\Validation\ValidationException::withMessages(['service' => 'Turn off Do Not Disturb to request cleaning.']);
            }
            $room->forceFill(['do_not_disturb' => false])->save();
        }
        $preferred = null;
        if (!empty($data['preferred_at'])) {
            $preferred = \Illuminate\Support\Carbon::createFromFormat('Y-m-d\TH:i', $data['preferred_at'], 'Africa/Addis_Ababa');
            if ($preferred->isPast()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['preferred_at' => 'Choose a preferred time in the future.']);
            }
            $preferred = $preferred->setTimezone(config('app.timezone'))->toDateTimeString();
        }
        $service = $data['service'];
        $requiresApproval = in_array($service, ['late_checkout', 'airport_pickup'], true)
            || !empty($hotel->settings['guest_custom_services'][$service]['approval']);

        DB::table('hotel_guest_requests')->insert([
            'restaurant_id' => $hotel->id, 'room_id' => $room->id, 'room_label' => $room->displayLabel(),
            'service' => $service, 'department' => $services[$service][1],
            'service_label' => $services[$service][0], 'preferred_at' => $preferred,
            'stay_key' => $fromGuest ? $this->stayKey($room) : null,
            'approval_status' => $requiresApproval ? 'awaiting_hotel' : null,
            'quantity' => $data['quantity'] ?? null, 'note' => $data['note'] ?? null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        \App\Support\WorkBoardRevision::bumpAfterCommit($hotel->id);
    }
}
