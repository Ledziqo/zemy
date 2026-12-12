<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Subscription;
use App\Models\User;
use App\Support\EmailValidation;
use App\Support\PublicMenuCache;
use App\Support\PublicSitemapCache;
use App\Support\QrSetupPackStore;
use App\Support\SubscriptionPaymentSettings;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;

class RestaurantController extends Controller
{
    public function index(Request $request)
    {
        $this->ensureBusinessTypeColumn();
        $search = is_string($request->query('q')) ? trim(substr($request->query('q'), 0, 150)) : '';
        $filter = $request->query('status');
        $filter = in_array($filter, ['active', 'payment_due', 'locked'], true) ? $filter : '';
        $accounts = Restaurant::with(['currentSubscription', 'users'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($matches) use ($search) {
                    $pattern = '%'.$search.'%';
                    $matches->where('name', 'like', $pattern)->orWhere('location', 'like', $pattern)
                        ->orWhere('email', 'like', $pattern)
                        ->orWhereHas('users', fn ($users) => $users->where('email', 'like', $pattern));
                });
            })->orderBy('name')->orderBy('id');

        if ($filter === '') {
            $restaurants = $accounts->paginate(25);
        } else {
            $matching = $accounts->get()->filter(fn (Restaurant $hotel) => match ($filter) {
                'active' => $hotel->serviceAccessAllowed($hotel->currentSubscription),
                'payment_due' => in_array($hotel->currentSubscription?->effectiveStatus(), ['payment_due', 'unpaid'], true),
                'locked' => !$hotel->serviceAccessAllowed($hotel->currentSubscription),
            });
            $page = max(1, \Illuminate\Pagination\Paginator::resolveCurrentPage());
            $restaurants = new \Illuminate\Pagination\LengthAwarePaginator(
                $matching->forPage($page, 25)->values(), $matching->count(), 25, $page, ['path' => $request->url()]
            );
        }

        return view('admin.restaurants.index', ['restaurants' => $restaurants->withQueryString(), 'search' => $search, 'filter' => $filter]);
    }

    public function show(Request $request, Restaurant $restaurant)
    {
        $tabs = ['account' => 'Account', 'features' => 'Features', 'billing' => 'Billing', 'staff' => 'Staff access'];
        $tab = $request->query('tab', 'account');
        abort_unless(is_string($tab) && isset($tabs[$tab]), 404);

        return view('admin.restaurants.show', [
            'restaurant' => $restaurant,
            'subscription' => $restaurant->latestSubscription(),
            'owner' => $this->ownerLogin($restaurant),
            'tab' => $tab,
            'tabs' => $tabs,
            'paymentMethods' => $tab === 'billing' ? SubscriptionPaymentSettings::methodNames() : [],
            'paymentHistory' => $tab === 'billing'
                ? DB::table('subscription_payment_records')->where('restaurant_id', $restaurant->id)
                    ->orderByDesc('verified_at')->orderByDesc('id')->paginate(15)->withQueryString()
                : null,
        ]);
    }

    public function store(Request $request)
    {
        $this->ensureBusinessTypeColumn();

        $request->merge(['business_type' => 'hotel']);
        $data = $this->validated($request);
        $data = $this->withMenuSettings($data);
        $data['settings']['qr_background_required'] = true;
        $path = storage_path('app/default-qr-design.json');
        if (is_file($path)) {
            $preset = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            $geometry = array_fill_keys([
                'logo_size', 'logo_width', 'logo_x', 'logo_y', 'heading_x', 'heading_y',
                'kicker_x', 'kicker_y', 'title_x', 'title_y', 'location_x', 'location_y',
                'scan_x', 'scan_y', 'frame_x', 'frame_y', 'hint_x', 'hint_y',
                'footer_x', 'footer_y', 'text_size', 'qr_size', 'detail_size',
                'footer_size', 'card_size', 'elements',
            ], true);
            foreach ($preset['designs'] ?? [] as $type => $design) {
                $data['settings']['qr_sticker']['designs'][$type] = [
                    'preferred_orientation' => $design['preferred_orientation'] ?? 'portrait',
                    'orientations' => array_map(
                        fn (array $layout) => array_intersect_key($layout, $geometry),
                        $design['orientations'] ?? [],
                    ),
                ];
            }
        }
        $ownerPassword = $data['owner_password'] ?? null;
        unset($data['owner_password'], $data['subscription_status']);

        if (! Schema::hasColumn('restaurants', 'dashboard_access_status')) {
            unset($data['dashboard_access_status']);
        }

        if (! Schema::hasColumn('restaurants', 'business_type')) {
            unset($data['business_type']);
        }

        if (! Schema::hasColumn('restaurants', 'kitchen_screen_enabled')) {
            unset($data['kitchen_screen_enabled']);
        }

        DB::transaction(function () use ($data, $ownerPassword) {
            $restaurant = Restaurant::create($data);

            $subscriptionData = $this->subscriptionData($data);
            if ($subscriptionData !== []) {
                $restaurant->subscriptions()->create([
                    ...$subscriptionData,
                    'plan_name' => $restaurant->isMenuOnly() ? 'Digital Menu' : 'Pro',
                    'status' => 'trial',
                    'starts_at' => $subscriptionData['starts_at'] ?? now()->toDateString(),
                ]);
            }

            if ($ownerPassword && $restaurant->email) {
                User::create([
                    'name' => $restaurant->name.' Owner',
                    'email' => $restaurant->email,
                    'password' => $ownerPassword,
                    'role' => 'restaurant_owner',
                    'restaurant_id' => $restaurant->id,
                ]);
            }
        });
        PublicSitemapCache::forget();

        return back()->with('success', $ownerPassword ? 'Restaurant and owner login created.' : 'Restaurant created.');
    }

    public function update(Request $request, Restaurant $restaurant)
    {
        $this->ensureBusinessTypeColumn();
        $previousSlug = $restaurant->slug;
        $section = $request->input('workspace_section');
        $sectionFields = [
            'account' => ['name', 'slug', 'business_type', 'phone', 'email', 'location', 'is_active'],
            'features' => ['service_mode', 'menu_photos_enabled', 'reviews_enabled', 'kitchen_screen_enabled'],
            'billing' => ['subscription_status', 'subscription_starts_at', 'subscription_ends_at', 'monthly_price', 'dashboard_access_status'],
        ];
        if ($section !== null) {
            abort_unless(is_string($section) && isset($sectionFields[$section]), 422);
            $request->replace(collect($request->all())->only($sectionFields[$section])->all());
            if ($section !== 'account') {
                $request->merge($restaurant->only(['name', 'slug', 'business_type']));
            }
        }


        $data = $this->validated($request, $restaurant->id);
        if ($section !== null) {
            $data = array_intersect_key($data, array_flip($sectionFields[$section]));
        }

        $data = $this->withMenuSettings($data, $restaurant);
        $owner = $this->ownerLogin($restaurant);
        $ownerPassword = $data['owner_password'] ?? null;
        $subscriptionStatus = $data['subscription_status'] ?? null;
        $subscriptionData = $this->subscriptionData($data);
        unset($data['subscription_status'], $data['owner_password']);

        if (! Schema::hasColumn('restaurants', 'dashboard_access_status')) {
            unset($data['dashboard_access_status']);
        }

        if (! Schema::hasColumn('restaurants', 'business_type')) {
            unset($data['business_type']);
        }

        if (! Schema::hasColumn('restaurants', 'kitchen_screen_enabled')) {
            unset($data['kitchen_screen_enabled']);
        }

        $previousKitchenMode = $restaurant->kitchenScreenEnabled();
        $restaurant->update($data);
        PublicMenuCache::bump($restaurant);
        PublicSitemapCache::forget();
        QrSetupPackStore::invalidate((int) $restaurant->id);
        if ($previousSlug !== $restaurant->slug) {
            \Illuminate\Support\Facades\Cache::store('file')->forget(PublicMenuCache::payloadKey($previousSlug));
        }

        // The restaurant email is also the main login identifier. Keep both
        // records in sync when the email is changed from the account form.
        if ($owner && array_key_exists('email', $data) && $owner->email !== $data['email']) {
            $owner->update(['email' => $data['email']]);
        }

        if ($ownerPassword) {
            $owner ??= $this->ownerLogin($restaurant);
            if (! $owner) {
                if (! $restaurant->email) {
                    throw ValidationException::withMessages(['owner_password' => 'Add an owner login email before creating a password.']);
                }
                $restaurant->users()->create([
                    'name' => $restaurant->name.' Owner',
                    'email' => $restaurant->email,
                    'password' => $ownerPassword,
                    'role' => 'restaurant_owner',
                ]);
            } else {
                $owner->update(['password' => $ownerPassword]);
            }
        }

        if (array_key_exists('kitchen_screen_enabled', $data) && $previousKitchenMode !== (bool) $data['kitchen_screen_enabled']) {
            $this->syncKitchenProfiles($restaurant, (bool) $data['kitchen_screen_enabled']);
        }

        if ($subscriptionStatus || $subscriptionData !== []) {
            $subscription = $restaurant->subscriptions()->latest('starts_at')->latest('id')->first();
            $subscriptionData['status'] = $subscriptionStatus ?? $subscription?->status ?? 'trial';
            $subscriptionData['plan_name'] = $subscription?->plan_name ?? 'Pro';
            $subscriptionData['monthly_price'] ??= $subscription?->monthly_price ?? 5000;
            $subscriptionData['starts_at'] ??= $subscription?->starts_at ?? now()->toDateString();
            $subscriptionData['ends_at'] ??= $subscription?->ends_at;
            $restaurant->subscriptions()->updateOrCreate(
                $subscription ? ['id' => $subscription->id] : ['plan_name' => 'Pro'],
                $subscriptionData
            );

            if (
                Schema::hasColumn('restaurants', 'dashboard_access_status')
                && $subscriptionStatus === 'unpaid'
                && ($restaurant->dashboard_access_status ?? 'active') === 'active'
            ) {
                $restaurant->update(['dashboard_access_status' => 'payment_required']);
            }
        }

        return back()->with('success', 'Account settings saved.');
    }

    public function saveLogin(Request $request, Restaurant $restaurant, ?User $user = null)
    {
        abort_if($user && ((int) $user->restaurant_id !== (int) $restaurant->id || ! $user->isRestaurantUser()), 404);

        $uniqueEmail = Rule::unique('users', 'email');
        if ($user) {
            $uniqueEmail->ignore($user);
        }
        $data = $request->validateWithBag('hotelLogin'.($user?->id ?? 'New'), [
            'name' => ['required', 'string', 'max:255'],
            'email' => [...EmailValidation::rules(), $uniqueEmail],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'max:255'],
            'role' => [$user ? 'prohibited' : 'required', 'in:restaurant_owner,staff'],
        ]);

        if (($data['password'] ?? null) === null) {
            unset($data['password']);
        }

        DB::transaction(function () use ($restaurant, $user, $data) {
            if ($user) {
                $user->update($data);
            } else {
                $user = $restaurant->users()->create($data);
            }

            if ($this->ownerLogin($restaurant)?->is($user) && $restaurant->email !== $user->email) {
                $restaurant->update(['email' => $user->email]);
            }
        });

        return back()->with('success', 'Hotel login saved.');
    }

    public function updatePassword(Request $request, Restaurant $restaurant)
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        $user = $restaurant->users()->first();

        if (! $user) {
            if (! $restaurant->email) {
                throw ValidationException::withMessages([
                    'password' => 'Add an owner login email before creating a password for this restaurant.',
                ]);
            }

            if (User::where('email', $restaurant->email)->exists()) {
                throw ValidationException::withMessages([
                    'password' => 'This restaurant email is already used by another login account.',
                ]);
            }

            $user = $restaurant->users()->create([
                'name' => $restaurant->name.' Owner',
                'email' => $restaurant->email,
                'password' => $data['password'],
                'role' => 'restaurant_owner',
            ]);
        } else {
            $user->update(['password' => $data['password']]);
        }

        return back()->with('success', 'Restaurant login password updated.');
    }

    public function destroy(Restaurant $restaurant)
    {
        \Illuminate\Support\Facades\Cache::store('file')->forget(PublicMenuCache::modeKey((int) $restaurant->id));
        \Illuminate\Support\Facades\Cache::store('file')->forget(PublicMenuCache::payloadKey($restaurant->slug));
        PublicSitemapCache::forget();
        QrSetupPackStore::invalidate((int) $restaurant->id);
        $restaurant->delete();
        return redirect()->route('admin.restaurants.index')->with('success', 'Account deleted.');
    }

    private function validated(Request $request, ?int $restaurantId = null): array
    {
        $emailRules = EmailValidation::rules(false);
        if ($restaurantId === null) {
            $emailRules[] = 'required_with:owner_password';
            $emailRules[] = Rule::unique('users', 'email');
        } else {
            $ownerId = User::where('restaurant_id', $restaurantId)
                ->orderByRaw("CASE role WHEN 'restaurant_owner' THEN 0 ELSE 1 END")
                ->orderBy('id')
                ->value('id');
            $emailRules[] = $ownerId
                ? Rule::unique('users', 'email')->ignore($ownerId)
                : Rule::unique('users', 'email');
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'alpha_dash', 'max:255', Rule::unique('restaurants', 'slug')->ignore($restaurantId)],
            'business_type' => [Rule::requiredIf(Schema::hasColumn('restaurants', 'business_type')), 'nullable', Rule::in(Restaurant::BUSINESS_TYPES)],
            'kitchen_screen_enabled' => ['nullable', 'boolean'],
            'service_mode' => ['sometimes', 'required', Rule::in(Restaurant::SERVICE_MODES)],
            'menu_photos_enabled' => ['sometimes', 'required', 'boolean'],
            'reviews_enabled' => ['sometimes', 'boolean'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => $emailRules,
            'owner_password' => ['nullable', 'string', 'min:8', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'dashboard_access_status' => ['nullable', Rule::in(Restaurant::DASHBOARD_ACCESS_STATUSES)],
            'subscription_status' => ['nullable', 'in:active,unpaid,trial,cancelled'],
            'subscription_starts_at' => ['nullable', 'date'],
            'subscription_ends_at' => ['nullable', 'date', 'after_or_equal:subscription_starts_at'],
            'monthly_price' => ['nullable', 'numeric', 'min:0'],
        ]) + [
            'is_active' => $request->boolean('is_active'),
            'kitchen_screen_enabled' => $request->boolean('kitchen_screen_enabled'),
        ];
    }

    private function ownerLogin(Restaurant $restaurant): ?User
    {
        return $restaurant->users()
            ->orderByRaw("CASE role WHEN 'restaurant_owner' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->first();
    }

    private function withMenuSettings(array $data, ?Restaurant $restaurant = null): array
    {
        $settings = $restaurant?->settings ?? [];
        foreach (['service_mode', 'menu_photos_enabled', 'reviews_enabled'] as $key) {
            if (array_key_exists($key, $data)) {
                $settings[$key] = in_array($key, ['menu_photos_enabled', 'reviews_enabled'], true) ? (bool) $data[$key] : $data[$key];
                unset($data[$key]);
            }
        }
        $data['settings'] = $settings;
        return $data;
    }

    private function subscriptionData(array $data): array
    {
        return array_filter([
            'starts_at' => $data['subscription_starts_at'] ?? null,
            'ends_at' => $data['subscription_ends_at'] ?? null,
            'monthly_price' => $data['monthly_price'] ?? null,
        ], static fn ($value) => $value !== null && $value !== '');
    }

    private function syncKitchenProfiles(Restaurant $restaurant, bool $enabled): void
    {
        if (! Schema::hasTable('staff_profiles') || ! Schema::hasColumn('staff_profiles', 'disabled_by_kitchen_mode')) {
            return;
        }

        if ($enabled) {
            $restaurant->staffProfiles()
                ->where('role', 'kitchen')
                ->where('disabled_by_kitchen_mode', true)
                ->update(['is_active' => true, 'disabled_by_kitchen_mode' => false]);
            return;
        }

        $restaurant->staffProfiles()
            ->where('role', 'kitchen')
            ->where('is_active', true)
            ->update(['is_active' => false, 'disabled_by_kitchen_mode' => true]);
    }

    private function ensureBusinessTypeColumn(): void
    {
        if (! Schema::hasTable('restaurants') || Schema::hasColumn('restaurants', 'business_type')) {
            return;
        }

        Schema::table('restaurants', function (Blueprint $table) {
            $table->string('business_type')->default('restaurant')->after('slug');
        });
    }
}
