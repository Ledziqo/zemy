@php($paymentSettings=\App\Support\SubscriptionPaymentSettings::all())
@forelse($paymentSettings['methods'] as $paymentMethod)
<div class="flex items-center gap-3 rounded-lg border border-zem-border p-3">
    @if(!empty($paymentMethod['image_path']))<img src="{{ asset($paymentMethod['image_path']) }}" alt="{{ $paymentMethod['name'] }}" style="width:{{ max(32,min(160,(int)($paymentMethod['image_size']??64))) }}px;height:{{ max(32,min(160,(int)($paymentMethod['image_size']??64))) }}px;object-fit:contain" class="shrink-0 rounded bg-white">@endif
    <div><p>{{ $paymentMethod['name'] }}: <strong class="text-zem-cream">{{ $paymentMethod['account'] }}</strong></p>
    @if(!empty($paymentMethod['account_name']))<p class="mt-1 text-sm">Account holder: <strong>{{ $paymentMethod['account_name'] }}</strong></p>@endif</div>
</div>
@empty
<p>Contact ZemTab support for payment details.</p>
@endforelse
