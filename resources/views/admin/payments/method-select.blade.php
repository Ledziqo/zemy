<input type="hidden" name="submission_id" value="{{ \Illuminate\Support\Str::uuid() }}">
<label class="grid gap-1 text-sm font-semibold">Payment method (optional)
    <select name="payment_method" class="{{ $fieldClass }}">
        <option value="">Select a bank or method</option>
        @foreach($paymentMethods as $method)
            <option value="{{ $method }}" @selected(($selectedMethod ?? null) === $method)>{{ $method }}</option>
        @endforeach
    </select>
</label>
