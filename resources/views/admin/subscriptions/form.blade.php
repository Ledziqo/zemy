@php
    $formKey = 'subscription-'.($subscription?->id ?? 'new');
    $hasInput = old('billing_form') === $formKey;
@endphp
<form method="post" action="{{ $subscription ? route('admin.subscriptions.update', $subscription) : route('admin.subscriptions.store') }}" class="mt-3 grid gap-3 sm:grid-cols-2">
    @csrf
    @if($subscription)
        @method('PATCH')
    @endif
    <input type="hidden" name="billing_form" value="{{ $formKey }}">
    <label class="grid gap-1 text-sm font-semibold">Hotel
        <select name="restaurant_id" required class="{{ $fieldClass }}">
            <option value="">Select a hotel</option>
            @foreach($restaurants as $hotelOption)
                <option value="{{ $hotelOption->id }}" @selected((int) ($hasInput ? old('restaurant_id') : $hotelId) === $hotelOption->id)>{{ $hotelOption->name }}</option>
            @endforeach
        </select>
    </label>
    <label class="grid gap-1 text-sm font-semibold">Plan name
        <input name="plan_name" required maxlength="255" value="{{ $hasInput ? old('plan_name') : $subscription?->plan_name }}" class="{{ $fieldClass }}">
    </label>
    <label class="grid gap-1 text-sm font-semibold">Monthly price (ETB)
        <input name="monthly_price" type="number" min="0" step="0.01" value="{{ $hasInput ? old('monthly_price') : $subscription?->monthly_price }}" class="{{ $fieldClass }}">
    </label>
    <label class="grid gap-1 text-sm font-semibold">Subscription status
        <select name="status" class="{{ $fieldClass }}">
            @foreach(['trial' => 'Trial', 'active' => 'Active', 'unpaid' => 'Unpaid', 'cancelled' => 'Cancelled'] as $value => $label)
                <option value="{{ $value }}" @selected(($hasInput ? old('status') : $subscription?->status) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label class="grid gap-1 text-sm font-semibold">Start date
        <input name="starts_at" type="date" value="{{ $hasInput ? old('starts_at') : $subscription?->starts_at?->format('Y-m-d') }}" class="{{ $fieldClass }}">
    </label>
    <label class="grid gap-1 text-sm font-semibold">Next payment due
        <input name="ends_at" type="date" value="{{ $hasInput ? old('ends_at') : $subscription?->paymentDueAt()?->format('Y-m-d') }}" class="{{ $fieldClass }}">
    </label>
    <button class="w-fit rounded-md bg-zem-gold px-4 py-2 text-sm font-bold text-white sm:col-span-2">{{ $subscription ? 'Save subscription' : 'Create subscription' }}</button>
</form>
