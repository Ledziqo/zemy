<fieldset data-payment-method class="grid gap-3 rounded-xl border border-zem-border bg-zem-bg p-4">
    <input type="hidden" name="methods[{{ $index }}][id]" value="{{ $method['id'] ?? '' }}">
    <label class="grid gap-2 text-sm font-bold">Payment method name<input name="methods[{{ $index }}][name]" value="{{ $method['name'] ?? '' }}" required maxlength="100" placeholder="e.g. Telebirr or CBE" class="rounded-lg border border-zem-border px-4 py-3"></label>
    <label class="grid gap-2 text-sm font-bold">Account number / payment details<input name="methods[{{ $index }}][account]" value="{{ $method['account'] ?? '' }}" required maxlength="255" class="rounded-lg border border-zem-border px-4 py-3"></label>
    <label class="grid gap-2 text-sm font-bold">Account holder name (optional)<input name="methods[{{ $index }}][account_name]" value="{{ $method['account_name'] ?? '' }}" maxlength="255" placeholder="Name shown when making the payment" class="rounded-lg border border-zem-border px-4 py-3"></label>
    <div data-image-preview-panel @if(empty($method['image_path'])) hidden @endif class="rounded-lg border border-zem-border p-3">
        <p class="mb-3 text-sm font-bold">Image preview</p>
        <img data-image-preview data-saved-src="{{ !empty($method['image_path']) ? asset($method['image_path']) : '' }}" @if(!empty($method['image_path'])) src="{{ asset($method['image_path']) }}" @endif alt="Payment method image preview" style="width:{{ (int)($method['image_size'] ?? 64) }}px;height:{{ (int)($method['image_size'] ?? 64) }}px;object-fit:contain;max-width:100%" class="rounded bg-white">
        <label class="mt-4 grid gap-2 text-sm font-bold">Image size <output data-image-size-label>{{ (int)($method['image_size'] ?? 64) }} px</output><input data-image-size type="range" name="methods[{{ $index }}][image_size]" min="32" max="160" value="{{ (int)($method['image_size'] ?? 64) }}"></label>
        <p class="mt-2 text-xs text-zem-muted">Adjust the image size shown in payment instructions. The full image keeps its proportions.</p>
    </div>
    @if(!empty($method['image_path']))<label class="text-sm"><input data-remove-image type="checkbox" name="methods[{{ $index }}][remove_image]" value="1"> Remove current image</label>@endif
    <label class="grid gap-2 text-sm font-bold">Image (optional)<input type="file" name="methods[{{ $index }}][image]" accept="image/png,image/jpeg,image/webp" class="rounded-lg border border-zem-border px-3 py-2"><span class="text-xs font-normal text-zem-muted">PNG, JPG or WEBP, up to 2 MB.</span></label>
    <button type="button" data-remove-payment class="justify-self-start rounded-lg border border-red-400/50 px-4 py-2 text-sm font-bold text-red-500">Remove method</button>
</fieldset>
