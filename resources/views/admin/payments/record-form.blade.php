<form method="post" action="{{ route('admin.payments.mark-paid', $subscription) }}" class="mt-3 grid gap-3">
    @csrf
    <input type="hidden" name="billing_form" value="payment-{{ $subscription->id }}">
    @include('admin.payments.method-select', ['selectedMethod' => $recording ? old('payment_method') : null])
    <label class="grid gap-1 text-sm font-semibold">Renew for (months)
        <input name="renew_months" type="number" min="1" max="120" required value="{{ $recording ? old('renew_months', 1) : 1 }}" class="{{ $fieldClass }}">
    </label>
    <details @if($recording && (old('custom_ends_at') || $errors->has('custom_ends_at'))) open @endif>
        <summary class="cursor-pointer text-sm font-semibold">Set a custom due date</summary>
        <label class="mt-2 grid gap-1 text-sm font-semibold">Next payment due
            <input name="custom_ends_at" type="date" value="{{ $recording ? old('custom_ends_at') : '' }}" class="{{ $fieldClass }}">
        </label>
        <p class="mt-1 text-xs text-zem-muted">This date overrides the renewal period and moves forward to the next 1st if needed.</p>
    </details>
    <button class="w-fit rounded-md bg-zem-gold px-4 py-2 text-sm font-bold text-white">Verify payment &amp; renew</button>
</form>
