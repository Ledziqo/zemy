@if($choices)
<label class="grid gap-2 text-sm font-bold">Link to QR
    <select name="link_qr" @required(isset($linked)) class="rounded-lg border border-zem-border bg-zem-bg px-3 py-3">
        <option value="">{{ isset($linked) ? 'Choose a card' : 'Link later' }}</option>
        @foreach($choices as $key => $label)
            <option value="{{ $key }}">{{ $label }} · {{ $menus->find($targets[$key])?->name ?? 'Unlinked' }}</option>
        @endforeach
    </select>
</label>
@endif
