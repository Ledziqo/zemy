<div class="mb-6 flex flex-wrap items-end justify-between gap-4 rounded-xl border border-zem-border bg-zem-card p-5">
    <form method="get" class="grid gap-2">
        <label for="active-menu" class="text-xs font-bold uppercase tracking-widest text-zem-muted">Editing menu</label>
        <select id="active-menu" name="menu_id" onchange="this.form.submit()" class="min-w-56 rounded-lg border border-zem-border bg-zem-bg px-4 py-3 font-bold">
            @foreach($restaurant->menus()->get() as $menuOption)<option value="{{ $menuOption->id }}" @selected($selectedMenu->id === $menuOption->id)>{{ $menuOption->name }}</option>@endforeach
        </select>
    </form>
    <div class="flex flex-wrap gap-3 text-sm font-bold">
        <a class="rounded-lg border border-zem-border px-4 py-3" href="{{ route('restaurant.menus.index') }}">Manage menus</a>
        <a class="rounded-lg border border-zem-border px-4 py-3" href="{{ route('restaurant.categories.index', ['menu_id'=>$selectedMenu->id]) }}">Categories</a>
        <a class="rounded-lg border border-zem-border px-4 py-3" href="{{ route('restaurant.menu-items.index', ['menu_id'=>$selectedMenu->id]) }}">Items</a>
        <a class="rounded-lg bg-zem-gold px-4 py-3 text-white" href="{{ route('restaurant.tables.index', ['menu_id'=>$selectedMenu->id]) }}">QR Studio</a>
    </div>
</div>
