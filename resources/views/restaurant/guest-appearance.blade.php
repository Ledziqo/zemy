@php($appearance = \App\Support\GuestAppearance::colors($restaurant))
<fieldset class="rounded-xl border border-zem-border bg-zem-bg p-4 md:col-span-2 xl:col-span-3" data-guest-appearance>
    <legend class="px-2 text-sm font-bold text-zem-gold">{{ __('Guest appearance') }}</legend>
    <p class="text-sm text-zem-muted">{{ __('Choose the colors guests see on the menu and room services page.') }}</p>
    <div class="mt-4 grid gap-4 md:grid-cols-2">
        <div class="grid gap-3">
            @foreach(['background' => 'Page background', 'surface' => 'Cards and panels', 'accent' => 'Buttons and highlights'] as $key => $label)
                <label class="flex items-center justify-between gap-3 rounded-lg border border-zem-border bg-zem-card p-2 text-sm font-semibold">
                    {{ __($label) }}
                    <input name="guest_appearance[{{ $key }}]" data-color="{{ $key }}" value="{{ old('guest_appearance.'.$key, $appearance[$key]) }}" type="color" class="h-10 w-20 cursor-pointer rounded border border-zem-border bg-zem-card p-1">
                </label>
            @endforeach
            <button type="button" data-reset-colors class="w-fit rounded-lg border border-zem-border px-3 py-2 text-sm font-semibold">{{ __('Reset colors') }}</button>
        </div>
        <div data-color-preview class="guest-appearance guest-appearance-preview rounded-xl border border-zem-border p-4" style="{{ \App\Support\GuestAppearance::style($appearance) }}">
            <p class="font-bold">{{ __('Guest preview') }}</p>
            <div class="mt-3 rounded-lg bg-zem-card p-4">
                <p class="font-bold">{{ __('Room service menu') }}</p>
                <p class="mt-1 text-sm text-zem-muted">{{ __('Browse the menu and request service.') }}</p>
                <span class="mt-3 inline-block rounded-lg bg-zem-red px-3 py-2 text-sm font-bold text-white">{{ __('View menu') }}</span>
            </div>
        </div>
    </div>
</fieldset>
<script>
(() => {
    const panel = document.querySelector('[data-guest-appearance]');
    const fields = [...panel.querySelectorAll('[data-color]')];
    const preview = panel.querySelector('[data-color-preview]');
    const defaults = @js(\App\Support\GuestAppearance::DEFAULTS);
    function update() {
        fields.forEach(input => {
            const channels = input.value.slice(1).match(/../g).map(hex => parseInt(hex, 16) / 255);
            const [r, g, b] = channels.map(v => v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4);
            const foreground = 0.2126*r + 0.7152*g + 0.0722*b > 0.179 ? '#000000' : '#FFFFFF';
            preview.style.setProperty('--guest-' + input.dataset.color, input.value);
            preview.style.setProperty('--guest-' + input.dataset.color + '-ink', foreground);
        });
    }
    fields.forEach(input => input.addEventListener('input', update));
    panel.querySelector('[data-reset-colors]').addEventListener('click', () => {
        fields.forEach(input => { input.value = defaults[input.dataset.color]; });
        update();
    });
    update();
})();
</script>
