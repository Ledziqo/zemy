@if($choices)
<label class="grid gap-2 text-sm font-bold">Link to QR
    <select name="link_qr" @required(isset($linked)) class="rounded-lg border border-zem-border bg-zem-bg px-3 py-3">
        <option value="">{{ !isset($linked) ? 'Link later' : (count($linked) > 1 ? implode(' + ', $linked) : 'Choose a card') }}</option>
        @foreach($choices as $key => $label)
            <option value="{{ $key }}" @selected(isset($linked[$key]) && count($linked) === 1)>{{ $label }} · {{ isset($linked[$key]) ? 'Linked' : ($menus->find($targets[$key])?->name ?? 'Unlinked') }}</option>
        @endforeach
    </select>
</label>
@endif
