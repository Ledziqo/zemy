<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Restaurant;
use App\Support\GuestVisitManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function store(Request $request, GuestVisitManager $visits, string $restaurant_slug, string $table_number)
    {
        $restaurant = Restaurant::where('slug', $restaurant_slug)->where('is_active', true)->firstOrFail();
        abort_if($restaurant->isMenuOnly(), 403, 'Ordering is disabled for this digital menu.');
        $restaurantTable = $restaurant->tables()->where('table_number', $table_number)->where('is_active', true)->firstOrFail();
        if ($restaurant->guestServicesEnabled() && $restaurantTable->isRoomServicePoint()) {
            abort_unless(($restaurant->settings['guest_services_menu'] ?? true)
                && $restaurantTable->hasGuestServiceAccess($request)
                && $restaurant->serviceAccessAllowed($restaurant->latestSubscription()), 403, 'Unlock room services with the current room code.');
        }

        $data = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:2000'],
            'client_request_id' => ['nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9._-]+$/'],
            'payment_method' => ['nullable', Rule::in($restaurant->settings['payment_methods'] ?? ['cash', 'telebirr', 'cbe', 'awash', 'abyssinia'])],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.id' => ['required', 'integer', 'distinct', 'exists:menu_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.note' => ['nullable', 'string', 'max:1000'],
        ]);

        $restaurantTable->setRelation('restaurant', $restaurant);
        $menu = $restaurant->linkedMenu($restaurantTable->isRoomServicePoint() ? 'room' : 'table');
        abort_unless($menu?->is_active, 404);
        $menuItems = MenuItem::where('restaurant_id', $restaurant->id)
            ->whereIn('id', collect($data['items'])->pluck('id'))
            ->where('is_available', true)
            ->whereHas('category', fn ($query) => $query->where('restaurant_id', $restaurant->id)->where('is_active', true)
                ->where(function ($categories) use ($menu) {
                    $categories->where('menu_id', $menu->id);
                    if ($menu->is_default) $categories->orWhereNull('menu_id');
                }))
            ->get()
            ->keyBy('id');

        if ($menuItems->count() !== count($data['items'])) {
            return back()->withErrors(['items' => 'Some selected items are no longer available.']);
        }

        $visit = $visits->resolve($request, $restaurant, $restaurantTable);

        $clientRequestId = $data['client_request_id'] ?? null;
        if ($clientRequestId) {
            $existing = Order::where('restaurant_id', $restaurant->id)
                ->where('table_id', $restaurantTable->id)
                ->where('guest_session_id', $visit->id)
                ->where('client_request_id', $clientRequestId)
                ->first();

            if ($existing) {
                return redirect()->route('menu.confirmation', [$restaurant->slug, $table_number, 'order' => $existing->id])
                    ->with('order_id', $existing->id)
                    ->withCookie($visits->cookie($visit));
            }
        }

        $clientRequestId ??= (string) Str::uuid();

        try {
            $order = DB::transaction(function () use ($data, $restaurant, $restaurantTable, $visit, $table_number, $menuItems, $clientRequestId) {
                $subtotal = 0;
                foreach ($data['items'] as $line) {
                    $item = $menuItems[$line['id']];
                    $subtotal += (float) $item->price * (int) $line['quantity'];
                }

                $settings = $restaurant->settings ?? [];
                $serviceCharge = $subtotal * ((float) ($settings['service_charge_percentage'] ?? 0) / 100);
                $tax = $subtotal * ((float) ($settings['vat_percentage'] ?? 0) / 100);
                $total = $subtotal + $serviceCharge + $tax;

                $order = Order::create([
                    'restaurant_id' => $restaurant->id,
                    'table_id' => $restaurantTable->id,
                    'guest_session_id' => $visit->id,
                    'client_request_id' => $clientRequestId,
                    'table_number' => $table_number,
                    'customer_name' => $data['customer_name'] ?? null,
                    'customer_phone' => $data['customer_phone'] ?? null,
                    'note' => $data['note'] ?? null,
                    'status' => 'new',
                    'payment_method' => $data['payment_method'] ?? null,
                    'payment_status' => 'unpaid',
                    'confirmed_at' => null,
                    'subtotal' => $subtotal,
                    'service_charge' => $serviceCharge,
                    'tax' => $tax,
                    'total' => $total,
                ]);

                foreach ($data['items'] as $line) {
                    $item = $menuItems[$line['id']];
                    $order->items()->create([
                        'menu_item_id' => $item->id,
                        'item_name' => $item->name,
                        'quantity' => $line['quantity'],
                        'unit_price' => $item->price,
                        'total_price' => (float) $item->price * (int) $line['quantity'],
                        'note' => $line['note'] ?? null,
                    ]);
                }

                return $order;
            });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $exception) {
            // A concurrent retry or a reused request ID must not become a server error.
            $order = Order::where('restaurant_id', $restaurant->id)
                ->where('client_request_id', $clientRequestId)
                ->where('table_id', $restaurantTable->id)
                ->where('guest_session_id', $visit->id)->first();
            abort_unless($order, 409, 'This order request has already been used. Refresh the menu before trying again.');
        }

        $visits->keepOpen($visit);

        return redirect()->route('menu.confirmation', [$restaurant->slug, $table_number, 'order' => $order->id])
            ->with('order_id', $order->id)
            ->withCookie($visits->cookie($visit));
    }

    public function cancel(Request $request, GuestVisitManager $visits, string $restaurant_slug, string $table_number, Order $order)
    {
        $restaurant = Restaurant::where('slug', $restaurant_slug)->where('is_active', true)->firstOrFail();
        abort_if($restaurant->isMenuOnly(), 403, 'Ordering is disabled for this digital menu.');
        $restaurantTable = $restaurant->tables()->where('table_number', $table_number)->where('is_active', true)->firstOrFail();
        if ($restaurant->guestServicesEnabled() && $restaurantTable->isRoomServicePoint()) {
            abort_unless(($restaurant->settings['guest_services_menu'] ?? true)
                && $restaurantTable->hasGuestServiceAccess($request)
                && $restaurant->serviceAccessAllowed($restaurant->latestSubscription()), 403, 'Unlock room services with the current room code.');
        }
        $visit = $visits->current($request, $restaurant, $restaurantTable);
        abort_unless($visit && $order->restaurant_id === $restaurant->id && $order->table_id === $restaurantTable->id && $order->guest_session_id === $visit->id, 404);

        $result = DB::transaction(function () use ($order, $visit) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->guest_session_id !== $visit->id) {
                abort(404);
            }
            if ($locked->status !== 'new') {
                return 'started';
            }
            if (now()->gte($locked->created_at->copy()->addMinutes(2))) {
                return 'expired';
            }

            $locked->update(['status' => 'cancelled']);
            return 'cancelled';
        });

        $redirect = redirect()->route('menu.show', [$restaurant->slug, $table_number]);

        return match ($result) {
            'cancelled' => $redirect->with('success', 'Order cancelled.'),
            'expired' => $redirect->withErrors(['order' => 'The two-minute cancellation window has ended.']),
            default => $redirect->withErrors(['order' => 'This order can no longer be cancelled because preparation has started.']),
        };
    }
}
