<fieldset data-payment-method class="grid gap-3 rounded-xl border border-zem-border bg-zem-bg p-4">
    <input type="hidden" name="methods[{{ $index }}][id]" value="{{ $method['id'] ?? '' }}">
    <label class="grid gap-2 text-sm font-bold">Payment method name<input name="methods[{{ $index }}][name]" value="{{ $method['name'] ?? '' }}" required maxlength="100" placeholder="e.g. Telebirr or CBE" class="rounded-lg border border-zem-border px-4 py-3"></label>
    <label class="grid gap-2 text-sm font-bold">Account number / payment details<input name="methods[{{ $index }}][account]" value="{{ $method['account'] ?? '' }}" required maxlength="255" class="rounded-lg border border-zem-border px-4 py-3"></label>
    @if(!empty($method['image_path']))<img src="{{ asset($method['image_path']) }}" alt="{{ $method['name'] }}" class="h-20 w-32 rounded-lg bg-white object-contain p-2"><label class="text-sm"><input type="checkbox" name="methods[{{ $index }}][remove_image]" value="1"> Remove current image</label>@endif
    <label class="grid gap-2 text-sm font-bold">Image (optional)<input type="file" name="methods[{{ $index }}][image]" accept="image/png,image/jpeg,image/webp" class="rounded-lg border border-zem-border px-3 py-2"><span class="text-xs font-normal text-zem-muted">PNG, JPG or WEBP, up to 2 MB.</span></label>
    <button type="button" data-remove-payment class="justify-self-start rounded-lg border border-red-400/50 px-4 py-2 text-sm font-bold text-red-500">Remove method</button>
</fieldset>
