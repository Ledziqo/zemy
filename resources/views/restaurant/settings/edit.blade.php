@extends('layouts.dashboard', ['heading' => __('Settings')])

@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css">
@php
    $logoUrl = $restaurant->logo_path ? (\Illuminate\Support\Str::startsWith($restaurant->logo_path, ['http://', 'https://', 'uploads/']) ? (str_starts_with($restaurant->logo_path, 'uploads/') ? asset($restaurant->logo_path) : $restaurant->logo_path) : asset('storage/'.$restaurant->logo_path)) : null;
    $primaryColor = $restaurant->primary_color ?: '#D22630';
    $sticker = array_merge(['background_color' => '#FFFFFF', 'border_color' => '#111111', 'text_color' => '#111111', 'accent_color' => $primaryColor, 'qr_color' => '#111111', 'qr_background_color' => '#FFFFFF', 'design' => 'classic', 'table_scan_text' => ($restaurant->isMenuOnly() ? 'SCAN FOR MENU' : 'SCAN TO ORDER'), 'room_scan_text' => 'SCAN FOR ROOM SERVICE'], $restaurant->settings['qr_sticker'] ?? []);
    if ($restaurant->isMenuOnly() && in_array(strtoupper(trim($sticker['table_scan_text'])), ['SCAN TO ORDER', 'SCAN TO VIEW MENU'], true)) $sticker['table_scan_text'] = 'SCAN FOR MENU';
    $serviceCharge = (float) ($restaurant->settings['service_charge_percentage'] ?? 0);
    $vat = (float) ($restaurant->settings['vat_percentage'] ?? 0);
    $businessType = strtolower($restaurant->businessTypeLabel());
@endphp
@if($restaurant->guestServicesEnabled())
    <nav class="mb-4 flex flex-wrap gap-2" aria-label="Settings sections">
        <a href="{{ route('restaurant.settings.edit') }}" class="rounded-lg border border-zem-border px-4 py-2 font-semibold" @unless(request()->boolean('guest_services')) aria-current="page" @endunless>{{ __('General settings') }}</a>
        <a href="{{ route('restaurant.settings.edit', ['guest_services' => 1]) }}" class="rounded-lg border border-zem-border px-4 py-2 font-semibold" @if(request()->boolean('guest_services')) aria-current="page" @endif>{{ __('Guest Services') }}</a>
    </nav>
@endif
@if($restaurant->guestServicesEnabled() && request()->boolean('guest_services'))
    @include('restaurant.guest-services-settings')
@else
<form method="post" action="{{ route('restaurant.settings.update') }}" enctype="multipart/form-data" class="grid max-w-5xl gap-4 rounded-md border border-zem-border bg-zem-card p-5 md:grid-cols-2 xl:grid-cols-3">
    @csrf @method('PATCH')
    @unless($restaurant->guestServicesEnabled())
    <div class="rounded-md border border-zem-border bg-zem-bg p-4 md:col-span-2 xl:col-span-3">
        <input type="hidden" name="information_board_enabled" value="0">
        <label class="flex items-center gap-3 font-bold"><input type="checkbox" name="information_board_enabled" value="1" @checked(old('information_board_enabled', $restaurant->informationBoardEnabled()))>Enable information board</label>
        <p class="mt-2 text-sm text-zem-muted">Show the information board editor and guest guide QR cards. Save settings to apply.</p>
    </div>
    @endunless
    <div class="rounded-md border border-zem-border bg-zem-bg p-4 md:col-span-2 xl:col-span-3">
        <p class="text-sm font-bold text-zem-muted">{{ $restaurant->businessTypeLabel() }} logo shown on scanned menu</p>
        <div class="mt-3 flex flex-wrap items-center gap-4">
            @if($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $restaurant->name }} logo" class="h-24 w-24 rounded-md border border-zem-border bg-zem-card object-cover">
            @else
                <div class="grid h-24 w-24 place-items-center rounded-md border border-zem-border bg-zem-card text-2xl font-extrabold">{{ strtoupper(substr($restaurant->name, 0, 1)) }}</div>
            @endif
            <div class="grid gap-2">
                <input name="logo" type="file" accept="image/*" class="rounded-md border border-zem-border bg-zem-card px-3 py-3 text-sm" data-logo-crop-input>
                <p class="text-xs text-zem-muted">After choosing a logo, crop and zoom it before saving.</p>
            </div>
            <input name="cropped_logo" type="hidden" data-cropped-logo>
        </div>
    </div>
    <input name="name" value="{{ $restaurant->name }}" placeholder="{{ $restaurant->businessTypeLabel() }} name" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
    <input name="slug" value="{{ $restaurant->slug }}" placeholder="{{ $restaurant->businessTypeLabel() }} link name" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
    <label class="grid gap-1 text-xs font-semibold text-zem-muted">Account email
        <input type="email" readonly aria-readonly="true" value="{{ auth()->user()->email }}" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2 text-sm">
        <span class="font-normal">This is your login email. Contact ZemTab to change it.</span>
    </label>
    <input name="phone" value="{{ $restaurant->phone }}" placeholder="Phone" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
    <input name="location" value="{{ $restaurant->location }}" placeholder="Location" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
    @if(session('staff_profile_role') === 'owner_manager' && ! $restaurant->isMenuOnly())
        <label class="flex items-center gap-3 rounded-md border border-zem-border bg-zem-bg px-3 py-2 text-sm md:col-span-2">
            <input name="kitchen_screen_enabled" type="checkbox" value="1" @checked($restaurant->kitchenScreenEnabled()) class="accent-zem-gold">
            <span><strong class="block text-zem-cream">Enable Kitchen workflow</strong><span class="text-xs text-zem-muted">Off means the owner/cashier can complete orders directly. Turn it on when this venue uses Kitchen staff.</span></span>
        </label>
    @endif
    <label class="flex items-center justify-between gap-3 rounded-md border border-zem-border bg-zem-bg px-3 py-2 text-zem-muted">
        <span>{{ __('Menu theme color') }}</span>
        <input name="primary_color" value="{{ $primaryColor }}" type="color" class="h-10 w-20 cursor-pointer rounded border border-zem-border bg-zem-card p-1">
    </label>
    <fieldset class="rounded-md border border-zem-border bg-zem-bg p-4 md:col-span-2 xl:col-span-3">
        <legend class="px-2 text-sm font-bold text-zem-gold">ZemTab signature QR palette</legend>
        <p class="text-sm font-semibold">One signature design for every venue. Customize the colors below, save, then open the setup pack to preview.</p>
        <p class="text-xs text-zem-muted">Customize the 8-up QR cards (75 × 140 mm) on 330 × 350 mm paper. Pick a preset or set every color yourself. Keep the QR color dark enough to scan against its background.</p>
        <div class="mt-3 flex flex-wrap items-center gap-2" data-qr-presets>
            <span class="mr-1 text-xs font-bold text-zem-muted">Quick themes:</span>
            <button type="button" class="rounded-md border border-zem-border bg-zem-card px-3 py-2 text-xs font-bold text-zem-cream" data-qr-preset="clean">Clean</button>
            <button type="button" class="rounded-md border border-zem-border bg-zem-card px-3 py-2 text-xs font-bold text-zem-cream" data-qr-preset="dark">Dark</button>
            <button type="button" class="rounded-md border border-zem-border bg-zem-card px-3 py-2 text-xs font-bold text-zem-cream" data-qr-preset="warm">Warm</button>
            <button type="button" class="rounded-md border border-zem-border bg-zem-card px-3 py-2 text-xs font-bold text-zem-cream" data-qr-preset="brand">Use venue brand</button>
        </div>
        <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <label class="grid gap-1 text-xs font-semibold text-zem-muted">Sticker background <input name="sticker_background_color" value="{{ $sticker['background_color'] }}" type="color" class="h-10 w-full cursor-pointer rounded border border-zem-border bg-zem-card p-1"></label>
            <label class="grid gap-1 text-xs font-semibold text-zem-muted">Border color <input name="sticker_border_color" value="{{ $sticker['border_color'] }}" type="color" class="h-10 w-full cursor-pointer rounded border border-zem-border bg-zem-card p-1"></label>
            <label class="grid gap-1 text-xs font-semibold text-zem-muted">Text color <input name="sticker_text_color" value="{{ $sticker['text_color'] }}" type="color" class="h-10 w-full cursor-pointer rounded border border-zem-border bg-zem-card p-1"></label>
            <label class="grid gap-1 text-xs font-semibold text-zem-muted">Abstract artwork and frame <input name="sticker_accent_color" value="{{ $sticker['accent_color'] }}" type="color" class="h-10 w-full cursor-pointer rounded border border-zem-border bg-zem-card p-1"></label>
            <label class="grid gap-1 text-xs font-semibold text-zem-muted">QR color <input name="sticker_qr_color" value="{{ $sticker['qr_color'] }}" type="color" class="h-10 w-full cursor-pointer rounded border border-zem-border bg-zem-card p-1"></label>
            <label class="grid gap-1 text-xs font-semibold text-zem-muted">QR background <input name="sticker_qr_background_color" value="{{ $sticker['qr_background_color'] }}" type="color" class="h-10 w-full cursor-pointer rounded border border-zem-border bg-zem-card p-1"></label>
            <input type="hidden" name="sticker_design" value="abstract">
            <label class="grid gap-1 text-xs font-semibold text-zem-muted">Table scan text <input name="sticker_table_scan_text" value="{{ $sticker['table_scan_text'] }}" class="rounded-md border border-zem-border bg-zem-card px-3 py-2 text-sm"></label>
            <label class="grid gap-1 text-xs font-semibold text-zem-muted">Room scan text <input name="sticker_room_scan_text" value="{{ $sticker['room_scan_text'] }}" class="rounded-md border border-zem-border bg-zem-card px-3 py-2 text-sm"></label>
        </div>
    </fieldset>
    <h2 class="font-display text-lg font-bold text-zem-gold md:col-span-2 xl:col-span-3">{{ __('Menu settings') }}</h2>
    @unless($restaurant->isMenuOnly())
    <input name="service_charge_percentage" value="{{ $serviceCharge > 0 ? $serviceCharge : '' }}" type="number" step="0.01" placeholder="Service charge %" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
    <input name="vat_percentage" value="{{ $vat > 0 ? $vat : '' }}" type="number" step="0.01" placeholder="VAT %" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
@php($paymentMethods = $restaurant->settings['payment_methods'] ?? ['cash', 'telebirr', 'cbe'])
@php($telebirrQrUrl = ! empty($restaurant->settings['telebirr_qr_path']) ? asset($restaurant->settings['telebirr_qr_path']) : null)
@php($cbeQrUrl = ! empty($restaurant->settings['cbe_qr_path']) ? asset($restaurant->settings['cbe_qr_path']) : null)
@php($awashQrUrl = ! empty($restaurant->settings['awash_qr_path']) ? asset($restaurant->settings['awash_qr_path']) : null)
@php($abyssiniaQrUrl = ! empty($restaurant->settings['abyssinia_qr_path']) ? asset($restaurant->settings['abyssinia_qr_path']) : null)
    <h2 class="font-display text-lg font-bold text-zem-gold md:col-span-2 xl:col-span-3">{{ __('Payment methods') }}</h2>
    <fieldset class="rounded-md border border-zem-border bg-zem-bg p-4 md:col-span-2">
        <legend class="px-2 text-sm font-bold text-zem-muted">Accepted customer payment methods</legend>
        <div class="mt-2 flex flex-wrap gap-4">
            <label class="flex items-center gap-2"><input name="payment_methods[]" type="checkbox" value="cash" @checked(in_array('cash', $paymentMethods, true))> Cash</label>
            <label class="flex items-center gap-2"><input name="payment_methods[]" type="checkbox" value="telebirr" @checked(in_array('telebirr', $paymentMethods, true))> Telebirr</label>
            <label class="flex items-center gap-2"><input name="payment_methods[]" type="checkbox" value="cbe" @checked(in_array('cbe', $paymentMethods, true))> CBE</label>
            <label class="flex items-center gap-2"><input name="payment_methods[]" type="checkbox" value="awash" @checked(in_array('awash', $paymentMethods, true))> Awash Bank</label>
            <label class="flex items-center gap-2"><input name="payment_methods[]" type="checkbox" value="abyssinia" @checked(in_array('abyssinia', $paymentMethods, true))> Bank of Abyssinia</label>
        </div>
    </fieldset>
    <h2 class="font-display text-lg font-bold text-zem-gold md:col-span-2 xl:col-span-3">Payment account details</h2>
    <fieldset class="rounded-md border border-zem-border bg-zem-bg p-4 md:col-span-2 xl:col-span-3">
        <legend class="px-2 text-sm font-bold text-zem-muted">Payment account details shown at checkout</legend>
        <div class="mt-2 grid gap-3 md:grid-cols-2">
            <input name="telebirr_number" value="{{ $restaurant->settings['telebirr_number'] ?? '' }}" placeholder="Telebirr phone number" class="rounded-md border border-zem-border bg-zem-card px-3 py-3">
            <input name="cbe_account_number" value="{{ $restaurant->settings['cbe_account_number'] ?? '' }}" placeholder="CBE account number" class="rounded-md border border-zem-border bg-zem-card px-3 py-3">
            <input name="awash_account_number" value="{{ $restaurant->settings['awash_account_number'] ?? '' }}" placeholder="Awash Bank account number" class="rounded-md border border-zem-border bg-zem-card px-3 py-3">
            <input name="abyssinia_account_number" value="{{ $restaurant->settings['abyssinia_account_number'] ?? '' }}" placeholder="Bank of Abyssinia account number" class="rounded-md border border-zem-border bg-zem-card px-3 py-3">
            <label class="grid gap-2 rounded-md border border-zem-border bg-zem-card p-3 text-sm text-zem-muted">
                <span class="font-bold text-zem-cream">Telebirr QR image</span>
                @if($telebirrQrUrl)<img src="{{ $telebirrQrUrl }}" alt="Telebirr QR" class="h-28 w-28 rounded-md bg-white object-contain p-2">@endif
                <input name="telebirr_qr" type="file" accept="image/*" class="text-sm">
            </label>
            <label class="grid gap-2 rounded-md border border-zem-border bg-zem-card p-3 text-sm text-zem-muted">
                <span class="font-bold text-zem-cream">CBE QR image</span>
                @if($cbeQrUrl)<img src="{{ $cbeQrUrl }}" alt="CBE QR" class="h-28 w-28 rounded-md bg-white object-contain p-2">@endif
                <input name="cbe_qr" type="file" accept="image/*" class="text-sm">
            </label>
            <label class="grid gap-2 rounded-md border border-zem-border bg-zem-card p-3 text-sm text-zem-muted">
                <span class="font-bold text-zem-cream">Awash Bank QR image</span>
                @if($awashQrUrl)<img src="{{ $awashQrUrl }}" alt="Awash Bank QR" class="h-28 w-28 rounded-md bg-white object-contain p-2">@endif
                <input name="awash_qr" type="file" accept="image/*" class="text-sm">
            </label>
            <label class="grid gap-2 rounded-md border border-zem-border bg-zem-card p-3 text-sm text-zem-muted">
                <span class="font-bold text-zem-cream">Bank of Abyssinia QR image</span>
                @if($abyssiniaQrUrl)<img src="{{ $abyssiniaQrUrl }}" alt="Bank of Abyssinia QR" class="h-28 w-28 rounded-md bg-white object-contain p-2">@endif
                <input name="abyssinia_qr" type="file" accept="image/*" class="text-sm">
            </label>
        </div>
    </fieldset>
    @endunless
    <button class="rounded-md bg-zem-gold px-4 py-3 font-bold text-white md:col-span-2 xl:col-span-3">{{ __('Save settings') }}</button>
</form>

<script>
    (() => {
        const fields = {
            background_color: document.querySelector('[name="sticker_background_color"]'),
            border_color: document.querySelector('[name="sticker_border_color"]'),
            text_color: document.querySelector('[name="sticker_text_color"]'),
            accent_color: document.querySelector('[name="sticker_accent_color"]'),
            qr_color: document.querySelector('[name="sticker_qr_color"]'),
            qr_background_color: document.querySelector('[name="sticker_qr_background_color"]'),
        };
        const brandColor = @json($primaryColor);
        const presets = {
            clean: { background_color: '#FFFFFF', border_color: '#111111', text_color: '#111111', accent_color: brandColor, qr_color: '#111111', qr_background_color: '#FFFFFF' },
            dark: { background_color: '#111318', border_color: '#FFFFFF', text_color: '#FFFFFF', accent_color: brandColor, qr_color: '#111111', qr_background_color: '#FFFFFF' },
            warm: { background_color: '#FFF8EA', border_color: '#7C4A21', text_color: '#3A2112', accent_color: '#C45A24', qr_color: '#111111', qr_background_color: '#FFFFFF' },
            brand: { background_color: '#FFFFFF', border_color: brandColor, text_color: brandColor, accent_color: brandColor, qr_color: '#111111', qr_background_color: '#FFFFFF' },
        };
        document.querySelectorAll('[data-qr-preset]').forEach((button) => {
            button.addEventListener('click', () => {
                const currentBrand = document.querySelector('[name="primary_color"]').value;
                presets.brand.border_color = currentBrand;
                presets.brand.accent_color = currentBrand;
                presets.brand.text_color = '#111111';
                Object.entries(presets[button.dataset.qrPreset] || {}).forEach(([key, value]) => {
                    if (fields[key]) fields[key].value = value;
                });
            });
        });
    })();
</script>

<div id="logo-crop-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/80 px-4 py-6">
    <div class="w-full max-w-3xl rounded-xl border border-zem-border bg-zem-card p-4 shadow-2xl">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-xl font-bold">Adjust {{ $businessType }} logo</h2>
                <p class="mt-1 text-sm text-zem-muted">Drag the image and use zoom to remove extra space around the logo.</p>
            </div>
            <button type="button" class="rounded-md border border-zem-border px-3 py-2 text-sm font-bold text-zem-muted hover:text-zem-gold" data-logo-crop-cancel>Cancel</button>
        </div>
        <div class="mt-4 max-h-[62vh] overflow-hidden rounded-lg bg-black">
            <img id="logo-crop-target" alt="Logo crop preview" class="max-h-[62vh] w-full object-contain">
        </div>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 md:grid-cols-[auto_auto_auto_auto]">
            <button type="button" class="rounded-md border border-zem-border px-4 py-2 font-bold text-zem-cream hover:border-zem-gold" data-logo-crop-zoom-out>Zoom out</button>
            <button type="button" class="rounded-md border border-zem-border px-4 py-2 font-bold text-zem-cream hover:border-zem-gold" data-logo-crop-zoom-in>Zoom in</button>
            <button type="button" class="rounded-md border border-zem-border px-4 py-2 font-bold text-zem-cream hover:border-zem-gold" data-logo-crop-reset>Reset</button>
            <button type="button" class="rounded-md bg-zem-gold px-4 py-2 font-bold text-white" data-logo-crop-apply>Use cropped logo</button>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>
<script>
    (() => {
        const input = document.querySelector('[data-logo-crop-input]');
        const hidden = document.querySelector('[data-cropped-logo]');
        const modal = document.getElementById('logo-crop-modal');
        const image = document.getElementById('logo-crop-target');
        let cropper = null;

        if (! input || ! hidden || ! modal || ! image) return;

        function openCropper(source) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            if (cropper) cropper.destroy();
            image.onload = () => {
                cropper = new Cropper(image, {
                    aspectRatio: 1,
                    viewMode: 1,
                    dragMode: 'move',
                    autoCropArea: 1,
                    background: false,
                    responsive: true,
                    zoomOnWheel: true,
                });
                image.onload = null;
            };
            image.src = source;
        }

        function closeCropper(clearFile = false) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            if (cropper) {
                cropper.destroy();
                cropper = null;
            }
            image.removeAttribute('src');
            if (clearFile) {
                input.value = '';
                hidden.value = '';
            }
        }

        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (! file) return;

            const reader = new FileReader();
            reader.onload = () => openCropper(reader.result);
            reader.readAsDataURL(file);
        });

        modal.querySelector('[data-logo-crop-zoom-out]').addEventListener('click', () => {
            if (! cropper) return;
            cropper.zoom(-0.1);
        });

        modal.querySelector('[data-logo-crop-zoom-in]').addEventListener('click', () => {
            if (! cropper) return;
            cropper.zoom(0.1);
        });

        modal.querySelector('[data-logo-crop-reset]').addEventListener('click', () => {
            if (! cropper) return;
            cropper.reset();
        });

        modal.querySelector('[data-logo-crop-cancel]').addEventListener('click', () => closeCropper(true));

        modal.querySelector('[data-logo-crop-apply]').addEventListener('click', () => {
            if (! cropper) return;
            hidden.value = cropper.getCroppedCanvas({
                width: 1800,
                height: 1800,
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'high',
            }).toDataURL('image/png');
            closeCropper();
        });
    })();
</script>
@endif
@endsection
