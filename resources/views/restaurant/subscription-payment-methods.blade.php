@php($paymentSettings=\App\Support\SubscriptionPaymentSettings::all())
@forelse($paymentSettings['methods'] as $paymentMethod)
<div class="flex items-center gap-3 rounded-lg border border-zem-border p-3">
    @if(!empty($paymentMethod['image_path']))<img src="{{ asset($paymentMethod['image_path']) }}" alt="{{ $paymentMethod['name'] }}" class="h-12 w-16 shrink-0 rounded bg-white object-contain p-1">@endif
    <div><p>{{ $paymentMethod['name'] }}: <strong class="text-zem-cream">{{ $paymentMethod['account'] }}</strong></p>
    @if(!empty($paymentMethod['account_name']))<p class="mt-1 text-sm">Account holder: <strong>{{ $paymentMethod['account_name'] }}</strong></p>@endif</div>
</div>
@empty
<p>Contact ZemTab support for payment details.</p>
@endforelse
