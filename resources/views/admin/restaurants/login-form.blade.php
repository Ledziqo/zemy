@php
    $loginErrors = $errors->getBag('hotelLogin'.($login?->id ?? 'New'));
    $inputClass = 'mt-1 w-full rounded-md border border-zem-border bg-zem-card px-3 py-2';
@endphp
<details class="rounded-md border border-zem-border bg-zem-soft p-3" @if($loginErrors->any()) open @endif>
    <summary class="cursor-pointer text-sm font-bold">
        @if($login)
            {{ $login->name }} · {{ $login->email }} · {{ $login->is($owner) ? 'Main login' : ($login->role === 'restaurant_owner' ? 'Owner' : 'Staff') }}
        @else
            Add hotel login
        @endif
    </summary>
    @if($loginErrors->any())
        <p role="alert" class="mt-2 text-sm text-zem-cream">{{ $loginErrors->first() }}</p>
    @endif
    <form method="post" action="{{ $login ? route('admin.restaurants.logins.update', [$restaurant, $login]) : route('admin.restaurants.logins.store', $restaurant) }}" class="mt-3 grid gap-3 sm:grid-cols-2">
        @csrf
        @if($login)
            @method('PATCH')
        @endif
        <label class="text-sm font-semibold">Name
            <input name="name" required value="{{ $loginErrors->any() ? old('name') : $login?->name }}" class="{{ $inputClass }}">
        </label>
        <label class="text-sm font-semibold">Login email
            <input name="email" required value="{{ $loginErrors->any() ? old('email') : ($login ? $login->email : ($owner ? '' : $restaurant->email)) }}" class="{{ $inputClass }}">
        </label>
        <label class="text-sm font-semibold">{{ $login ? 'New password (optional)' : 'Password' }}
            <input name="password" type="password" autocomplete="new-password" minlength="8" @required(!$login) class="{{ $inputClass }}">
        </label>
        @unless($login)
            <label class="text-sm font-semibold">Role
                <select name="role" class="{{ $inputClass }}">
                    <option value="restaurant_owner">Owner</option>
                    <option value="staff" @selected($loginErrors->any() && old('role') === 'staff')>Staff</option>
                </select>
            </label>
        @endunless
        <button class="w-fit rounded-md bg-zem-gold px-4 py-2 text-sm font-bold text-white sm:col-span-2">{{ $login ? 'Save login' : 'Create login' }}</button>
    </form>
</details>
