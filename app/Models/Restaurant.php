<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Restaurant extends Model
{
    public const DASHBOARD_ACCESS_STATUSES = ['active', 'payment_required', 'revoked'];
    public const BUSINESS_TYPES = ['restaurant', 'hotel', 'both'];
    public const SERVICE_MODES = ['full', 'menu_only'];

    public function namedQrCards(): array
    {
        return $this->isMenuOnly() ? [] : ($this->settings['named_qr_cards'] ?? []);
    }

    public function menuQrChoices(): array
    {
        return $this->isMenuOnly() ? [] : ['table' => 'Table cards', 'room' => 'Room cards'] + $this->namedQrCards();
    }

    public function linkedMenu(string $key): ?Menu
    {
        $id = $this->settings['qr_menu_links'][$key] ?? null;
        if (!$id) return in_array($key, ['table', 'room'], true) ? Menu::defaultFor($this) : null;
        return $this->relationLoaded('menus') ? $this->menus->find($id) : $this->menus()->find($id);
    }

    public function guestServicesEnabled(): bool
    {
        return ($this->isHotel() || $this->isBoth()) && (bool) ($this->settings['guest_services_enabled'] ?? false);
    }

    public function guestServiceOnQr(string $service, string $qr): bool
    {
        // Older hotels had independent information and review cards by default.
        // Keep those cards visible until an admin explicitly changes placement.
        $placement = $this->settings['guest_service_placements'][$service]
            ?? (in_array($service, ['information', 'review'], true) ? 'both' : 'room');

        return $placement === 'both' || $placement === $qr;
    }

    public function informationCardEnabled(): bool
    {
        return $this->informationBoardEnabled() && $this->guestServiceOnQr('information', 'separate');
    }

    public function reviewCardEnabled(): bool
    {
        return $this->reviewsEnabled() && $this->guestServiceOnQr('review', 'separate');
    }

    public function informationBoardEnabled(): bool
    {
        return (bool) ($this->settings['information_board_enabled'] ?? false);
    }

    public function hotelFeedbackEnabled(): bool
    {
        return !empty($this->settings['review_form_schema']) || ($this->settings['review_form'] ?? 'simple') === 'hotel';
    }

    public function reviewGuestFields(): array
    {
        return $this->settings['review_form_schema']['guest_fields'] ?? ['guest_name','guest_email','room_number','period_of_stay'];
    }

    public function reviewsEnabled(): bool
    {
        return (bool) ($this->settings['reviews_enabled'] ?? false);
    }

    public function isMenuOnly(): bool
    {
        return ($this->settings['service_mode'] ?? 'full') === 'menu_only';
    }

    public function menuPhotosEnabled(): bool
    {
        return (bool) ($this->settings['menu_photos_enabled'] ?? true);
    }

    public function requiresStaffProfile(User $user): bool
    {
        if ($this->isMenuOnly() && $user->role === 'restaurant_owner') return false;

        // Disabled profiles still require profile authentication; disabling them must not grant account access.
        return $this->staffProfiles()->exists();
    }

    protected $fillable = [
        'name', 'slug', 'business_type', 'phone', 'email', 'location', 'logo_path', 'cover_image_path',
        'primary_color', 'is_active', 'dashboard_access_status', 'kitchen_screen_enabled', 'settings', 'menu_cache_version',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'kitchen_screen_enabled' => 'boolean', 'settings' => 'array', 'menu_cache_version' => 'integer'];
    }

    public function users() { return $this->hasMany(User::class); }
    public function staffProfiles() { return $this->hasMany(StaffProfile::class); }
    public function cashiers() { return $this->staffProfiles()->where('role', 'cashier'); }
    public function menus() { return $this->hasMany(Menu::class)->orderByDesc('is_default')->orderBy('id'); }
    public function categories() { return $this->hasMany(Category::class)->orderBy('sort_order')->orderBy('name'); }
    public function menuItems() { return $this->hasMany(MenuItem::class); }
    public function tables() { return $this->hasMany(RestaurantTable::class); }
    public function orders() { return $this->hasMany(Order::class); }
    public function serviceRequests() { return $this->hasMany(ServiceRequest::class); }
    public function subscriptions() { return $this->hasMany(Subscription::class); }
    public function guestSessions() { return $this->hasMany(GuestSession::class); }

    public function currentSubscription()
    {
        return $this->hasOne(Subscription::class)->ofMany(['starts_at' => 'max', 'id' => 'max']);
    }

    public function latestSubscription()
    {
        return $this->subscriptions()->latest('starts_at')->latest('id')->first();
    }

    public function serviceAccessAllowed($subscription): bool
    {
        if (!$this->is_active || ($this->dashboard_access_status ?? 'active') === 'revoked') return false;
        $access = $this->dashboard_access_status ?? 'active';
        // Automatically flagged unpaid subscriptions still receive their grace period.
        // A manual payment hold with no unpaid subscription remains an immediate hold.
        if ($access !== 'active' && !($access === 'payment_required' && $subscription?->status === 'unpaid')) return false;
        return !$subscription || $subscription->allowsServiceAccess();
    }

    public function daysUntilExpiry(): ?int
    {
        $sub = $this->latestSubscription();
        return $sub?->daysRemaining();
    }

    public function isExpired(): bool
    {
        return $this->latestSubscription()?->isExpired() ?? false;
    }

    public function isExpiringSoon(): bool
    {
        $days = $this->daysUntilExpiry();
        return $days !== null && $days >= -(Subscription::PAYMENT_GRACE_DAYS - 1) && $days <= Subscription::PAYMENT_GRACE_DAYS;
    }

    public function isHotel(): bool
    {
        return $this->business_type === 'hotel';
    }

    public function isBoth(): bool
    {
        return $this->business_type === 'both';
    }

    public function kitchenScreenEnabled(): bool
    {
        return (bool) ($this->kitchen_screen_enabled ?? false);
    }

    public function businessTypeLabel(): string
    {
        return match ($this->business_type) {
            'hotel' => 'Hotel',
            'both' => 'Restaurant + Hotel',
            default => 'Restaurant',
        };
    }

    public function zemtabBrandBadge(): ?string
    {
        return $this->isHotel() || $this->isBoth() ? 'for Hotels' : null;
    }

    public function locationLabel(bool $plural = false): string
    {
        if ($this->isHotel()) {
            return $plural ? 'rooms' : 'room';
        }

        return $plural ? 'tables' : 'table';
    }

    public function locationLabelTitle(bool $plural = false): string
    {
        return ucfirst($this->locationLabel($plural));
    }

    public function staffRequestLabel(): string
    {
        return $this->isHotel() ? 'Call Staff' : 'Call Waiter';
    }

    public function requestTypeLabel(string $type): string
    {
        return match ($type) {
            'call_waiter' => $this->staffRequestLabel(),
            'request_bill' => $this->isHotel() ? 'Request Room Bill' : 'Request Bill',
            'request_water' => 'Request Water',
            default => 'Other',
        };
    }
}
