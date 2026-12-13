@extends('layouts.dashboard', ['heading' => 'Menus'])
@section('content')
@php
    $choices = $restaurant->menuQrChoices();
    $defaultId = $menus->firstWhere('is_default', true)?->id;
    $targets = [];
    foreach ($choices as $key => $label) {
        $targets[$key] = $restaurant->settings['qr_menu_links'][$key] ?? $defaultId;
    }
@endphp
@if($choices)
<p class="mb-4 text-sm text-zem-muted">Each QR opens one menu. Linking it here replaces its current menu without changing the printed code. Room cards keep guest services.</p>
@endif
<form method="post" action="{{ route('restaurant.menus.store') }}" class="mb-6 flex flex-wrap items-end gap-3 rounded-xl border border-zem-border bg-zem-card p-5">
    @csrf
    <label class="grid flex-1 gap-2 text-sm font-bold">New menu name<input name="name" required maxlength="100" placeholder="e.g. All Day, Room Service or Drinks" class="rounded-lg border border-zem-border bg-zem-bg px-4 py-3"></label>
    @include('restaurant.menus.link-qr')
    <button class="rounded-lg bg-zem-gold px-5 py-3 font-bold text-white">Create menu</button>
</form>
<div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
@foreach($menus as $menu)
@php($linked = array_filter($choices, fn ($label, $key) => $targets[$key] == $menu->id, ARRAY_FILTER_USE_BOTH))
<article class="rounded-xl border border-zem-border bg-zem-card p-6">
    <div class="mb-5 flex items-start justify-between gap-3"><div><h2 class="text-xl font-bold">{{ $menu->name }}</h2><p class="mt-2 text-sm text-zem-muted">{{ $menu->categories_count }} {{ $menu->categories_count === 1 ? 'category' : 'categories' }} · {{ $menu->is_active ? 'Published' : 'Hidden' }}</p></div><x-ui-icon name="menu" /></div>
    @if($choices)
    <p class="mb-4 text-sm">Linked QR · {{ implode(', ', $linked) ?: 'None' }}</p>
    @endif
    <div class="flex flex-wrap gap-2 text-sm font-bold"><a class="rounded-lg bg-zem-gold px-4 py-3 text-white" href="{{ route('restaurant.menu-items.index', ['menu_id'=>$menu->id]) }}">Edit menu</a><a class="rounded-lg border border-zem-border px-4 py-3" href="{{ route('restaurant.tables.index', $restaurant->isMenuOnly() ? ['menu_id'=>$menu->id] : ['card'=>array_key_first($linked)]) }}">QR Studio</a><a class="rounded-lg border border-zem-border px-4 py-3" href="{{ $menu->publicUrl() }}" target="_blank" rel="noopener">Preview</a></div>
    @if($choices && $menu->is_active)
    <form method="post" action="{{ route('restaurant.menus.update', $menu) }}" class="mt-4 flex flex-wrap items-end gap-2">
        @csrf @method('PATCH')
        <input type="hidden" name="link_only" value="1">
        @include('restaurant.menus.link-qr')
        <button class="rounded-lg border border-zem-border px-4 py-3 text-sm font-bold">Link</button>
    </form>
    @endif
    <details class="mt-5 border-t border-zem-border pt-4"><summary class="cursor-pointer text-sm text-zem-muted">Menu settings</summary><form method="post" action="{{ route('restaurant.menus.update', $menu) }}" class="mt-4 grid gap-3">@csrf @method('PATCH')<label class="grid gap-2 text-sm">Menu name<input name="name" value="{{ $menu->name }}" required maxlength="100" class="rounded-lg border border-zem-border bg-zem-bg px-3 py-2"></label><label class="grid gap-2 text-sm">Visibility<select name="is_active" class="rounded-lg border border-zem-border bg-zem-bg px-3 py-2"><option value="1" @selected($menu->is_active)>Published</option><option value="0" @selected(!$menu->is_active)>Hidden — QR unavailable</option></select></label>
    <button class="rounded-lg border border-zem-border px-4 py-2 font-bold">Save</button></form></details>
    @if($menus->count() > 1)
    <form method="post" action="{{ route('restaurant.menus.destroy', $menu) }}" class="mt-5" data-confirm="Delete {{ $menu->name }} and all of its categories and items? This cannot be undone. Other menus and past orders will be kept.{{ $menu->is_default ? ' The shared menu QR will open another remaining menu.' : ' Its printed QR will stop working.' }}" onsubmit="return confirm(this.dataset.confirm)">
        @csrf @method('DELETE')
        <button class="rounded-lg border border-red-400/50 px-4 py-2 text-sm font-bold text-red-500">Delete menu</button>
    </form>
    @else
    <p class="mt-5 text-xs text-zem-muted">Keep at least one menu. You can rename or hide this one.</p>
    @endif
</article>
@endforeach
</div>
@endsection
