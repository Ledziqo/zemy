@extends('layouts.dashboard', ['heading' => 'Payment Settings', 'eyebrow' => 'Admin Configuration'])

@section('content')
<div class="max-w-2xl rounded-md border border-zem-border bg-zem-card p-6">
    <h2 class="font-display text-xl font-bold">Payment method details</h2>
    <p class="mt-1 text-sm text-zem-muted">These details are shown to restaurants when their subscription expires or is about to expire. Edit them to update the payment instructions shown on the warning banner and the "please pay" page.</p>

    <section class="mt-5 rounded-lg border border-zem-border p-4" aria-label="Saved payment instructions">
        <h3 class="mb-3 font-bold">Current payment instructions</h3>
        <div class="grid gap-3">@include('restaurant.subscription-payment-methods')</div>
        <p class="mt-3 text-xs text-zem-muted">Your saved images, account numbers and account holder names, exactly as customers see them. Save changes below to update this preview.</p>
    </section>

    <form method="post" action="{{ route('admin.payment-settings.save') }}" class="mt-6 grid gap-4" enctype="multipart/form-data">
        @csrf
        @if(session('success'))
            <div class="rounded-md border border-zem-green/40 bg-zem-green/10 px-4 py-3 text-sm font-bold text-zem-green">{{ session('success') }}</div>
        @endif

        @if($errors->any())<p role="alert" class="text-red-500">{{ $errors->first() }}</p>@endif
        <input type="hidden" name="methods_present" value="1">
        <div id="payment-methods" class="grid gap-4">
        @foreach(old('methods', $settings['methods']) as $index=>$method)
            @include('admin.payments.method-fields')
        @endforeach
        </div>
        <button type="button" id="add-payment-method" class="justify-self-start rounded-lg border border-zem-border px-4 py-2 font-bold">+ Add payment method</button>
        <p class="text-xs text-zem-muted">Add, edit or remove methods, then save to update the instructions restaurants see. If validation fails, select any image uploads again.</p>
        <template id="payment-method-template">@include('admin.payments.method-fields', ['index'=>'__INDEX__', 'method'=>[]])</template>
        <script>
        (()=>{const list=document.getElementById('payment-methods'),template=document.getElementById('payment-method-template');let index=Date.now();
        document.getElementById('add-payment-method').addEventListener('click',()=>{list.insertAdjacentHTML('beforeend',template.innerHTML.replaceAll('__INDEX__',index++));list.lastElementChild.querySelector('input:not([type=hidden])').focus();});
        list.addEventListener('click',event=>{if(event.target.closest('[data-remove-payment]'))event.target.closest('[data-payment-method]').remove();});})();
        </script>
        <script src="{{ asset('assets/payment-image-preview.js') }}" defer></script>

        <label class="grid gap-2">
            <span class="text-sm font-bold text-zem-muted">Telegram handle</span>
            <input name="telegram" value="{{ $settings['telegram'] }}" class="rounded-md border border-zem-border bg-zem-bg px-4 py-3">
            <span class="text-xs text-zem-muted">Customers send their payment screenshot with their restaurant or hotel name to this Telegram.</span>
        </label>

        <button class="rounded-md bg-zem-gold px-5 py-3 font-bold text-white">Save payment settings</button>
    </form>

    <div class="mt-6 border-t border-zem-border pt-4">
        <a href="{{ route('admin.payments.index') }}" class="text-sm font-bold text-zem-gold">← Back to payments</a>
    </div>
</div>
@endsection
