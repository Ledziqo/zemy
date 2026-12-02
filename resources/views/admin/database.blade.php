@extends('layouts.dashboard', ['heading' => 'Database', 'eyebrow' => 'Admin Maintenance'])

@section('content')


<div class="max-w-3xl rounded-md border border-zem-border bg-zem-card p-5">
    <h2 class="font-display text-xl font-bold">Database maintenance</h2>
    <p class="mt-1 text-sm text-zem-muted">Apply pending migrations and rebuild the production config, route, and view caches after deploying code updates. Database credentials are only needed when they have changed.</p>

    <form method="post" action="{{ route('admin.setup.run') }}" class="mt-5" data-maintenance-form>
        @csrf
        <div class="grid gap-3 md:grid-cols-2">
            <label class="grid gap-1 text-sm">
                <span class="font-bold text-zem-muted">DB Host</span>
                <input name="db_host" value="{{ old('db_host', 'localhost') }}" placeholder="localhost" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
                <span class="text-xs text-zem-muted">Hostinger recommends localhost when this website and its database are on the same hosting server.</span>
            </label>
            <label class="grid gap-1 text-sm">
                <span class="font-bold text-zem-muted">DB Name</span>
                <input name="db_database" value="{{ old('db_database', config('database.connections.mysql.database')) }}" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
            </label>
            <label class="grid gap-1 text-sm">
                <span class="font-bold text-zem-muted">DB Username</span>
                <input name="db_username" value="{{ old('db_username', config('database.connections.mysql.username')) }}" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
            </label>
            <label class="grid gap-1 text-sm">
                <span class="font-bold text-zem-muted">DB Password</span>
                <input name="db_password" type="password" placeholder="Enter database password" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
            </label>
        </div>
        <label class="mt-4 flex items-start gap-2 text-sm text-zem-muted">
            <input type="checkbox" name="seed_demo_data" value="1" class="mt-1 rounded border-zem-border">
            <span>Also refresh demo/admin seed data (normally leave this unchecked in production).</span>
        </label>
        <div class="mt-4 flex flex-wrap gap-3">
            <button name="maintenance" value="1" class="rounded-md bg-zem-gold px-5 py-3 font-bold text-white" data-maintenance-button>Run database maintenance</button>
            <span class="self-center text-sm text-zem-muted" data-maintenance-status aria-live="polite"></span>
        </div>
    </form>

    <p class="mt-3 text-xs text-zem-muted">This performs the server-side steps needed after a GitHub deployment. For a complete menu replacement, use the import package below.</p>

    @if(session('setup_output'))
        <div class="mt-4 rounded-md border border-zem-border bg-zem-bg p-4">
            <pre class="whitespace-pre-wrap text-sm text-zem-muted">{{ session('setup_output') }}</pre>
        </div>
    @endif
</div>



@if(session('workboard_reset_result'))
    @php($resetResult = session('workboard_reset_result'))
    <div class="mt-6 max-w-3xl rounded-md border border-emerald-400/40 bg-zem-card p-5">
        <h2 class="font-display text-xl font-bold text-emerald-200">Clean start completed: {{ $resetResult['restaurant'] }}</h2>
        <p class="mt-1 text-sm text-zem-muted">Deleted {{ number_format($resetResult['deleted']['orders']) }} orders, {{ number_format($resetResult['deleted']['order_items']) }} items, {{ number_format($resetResult['deleted']['payments']) }} related payments, {{ number_format($resetResult['deleted']['service_requests']) }} requests, and {{ number_format($resetResult['deleted']['guest_sessions']) }} guest sessions.</p>
    </div>
@endif

<div class="mt-6 max-w-3xl rounded-md border border-red-400/40 bg-zem-card p-5">
    <h2 class="font-display text-xl font-bold">Clear a venue workboard</h2>
    <p class="mt-1 text-sm text-zem-muted">Prepare a clean start for one venue. This removes its orders, order items, related payments, service requests, guest sessions, and derived cashier-report history. It preserves the menu, staff, rooms/tables, QR codes, QR design, subscriptions, and subscription payment history.</p>
    <form method="get" action="{{ url('/admin/database/workboard-reset/preview') }}" class="mt-4 flex flex-wrap gap-3">
        <select name="restaurant_id" required class="min-w-64 flex-1 rounded-md border border-zem-border bg-zem-bg px-3 py-3">
            <option value="">Choose venue to review</option>
            @foreach($restaurants as $restaurant)
                <option value="{{ $restaurant->id }}">{{ $restaurant->name }} ({{ $restaurant->slug }})</option>
            @endforeach
        </select>
        <button class="rounded-md bg-red-600 px-5 py-3 font-bold text-white">Review reset</button>
    </form>
</div>

@if(app()->environment('staging'))
<div class="mt-6 max-w-3xl rounded-md border border-zem-gold/40 bg-zem-card p-5">
        <h2 class="font-display text-xl font-bold">Complete release test</h2>
        <p class="mt-1 text-sm text-zem-muted">One-button staging orchestration. The connected external runner will seed test batches, run the full test phases, run stress last, clean up, and report progress here.</p>
        <form method="post" action="{{ route('admin.database.complete-test.start') }}" class="mt-4" onsubmit="return confirm('Start the complete staging release test? It will create disposable test data and run the final load test.');">
            @csrf
            <button class="rounded-md bg-zem-gold px-5 py-3 font-bold text-white">Start complete release test</button>
        </form>
</div>

<div class="mt-6 max-w-3xl rounded-md border border-zem-gold/40 bg-zem-card p-5">
    <h2 class="font-display text-xl font-bold">Full release scan</h2>
    <p class="mt-1 text-sm text-zem-muted">Check database health, routes, templates, assets and logs, then exercise payment methods, credits, order confirmation, kitchen transitions, cancellation, tenant isolation and QR labels using private temporary records. Test records are rolled back and cleanup is checked.</p>
    <p class="mt-2 text-sm text-amber-200">The one-button run checks app health and rollback-safe workflows, then runs desktop/mobile browser smoke tests and a staged virtual-user ramp from 10 to 500 hotels. It spaces staff sign-ins to respect rate limits, records latency/errors, and removes seeded test data at the end. This is a staging load signal—not proof of 500 live hotels or an exact MySQL connection count.</p>
    <form method="post" action="{{ url('/admin/database/full-scan') }}" class="mt-4" onsubmit="this.querySelector('button').disabled=true; this.querySelector('button').textContent='Testing workflows and preparing report…';">
        @csrf
        <button class="rounded-md bg-zem-gold px-5 py-3 font-bold text-white">Run release scan + workflow tests</button>
    </form>
</div>
@endif

<div class="mt-6 max-w-3xl rounded-md border border-emerald-400/40 bg-zem-card p-5">
    <h2 class="font-display text-xl font-bold">Replace menu from import package</h2>
    <p class="mt-1 text-sm text-zem-muted">Choose a restaurant and target menu, then upload its ZemTab ZIP package. Only that menu's categories and items are replaced. Other menus, orders, tables and users are preserved.</p>

    <form method="post" action="{{ route('admin.menu-import.store') }}" enctype="multipart/form-data" class="mt-5 grid gap-3 md:grid-cols-2" onsubmit="return confirm('Replace the selected menu from this package? Its categories and items will be replaced. Other menus are preserved.');">
        @csrf
        <label class="grid gap-1 text-sm">
            <span class="font-bold text-zem-muted">1. Restaurant / hotel</span>
            <select name="restaurant_id" required class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
                <option value="">Choose restaurant</option>
                @foreach($restaurants as $restaurant)
                    <option value="{{ $restaurant->id }}">{{ $restaurant->name }} ({{ $restaurant->slug }})</option>
                @endforeach
            </select>
        </label>
        <label class="grid gap-2 text-sm font-bold">2. Menu<select name="menu_id" id="import-target-menu" required disabled class="rounded-lg border border-zem-border bg-zem-bg px-3 py-3"><option value="">Choose a restaurant / hotel first</option>@foreach($restaurants as $importRestaurant)@foreach($importRestaurant->menus as $importMenu)<option value="{{ $importMenu->id }}" data-restaurant="{{ $importRestaurant->id }}">{{ $importMenu->name }}</option>@endforeach @endforeach</select></label>
        <label class="grid gap-1 text-sm">
            <span class="font-bold text-zem-muted">3. Menu package ZIP</span>
            <input name="menu_package" type="file" accept=".zip,application/zip" required disabled class="rounded-md border border-zem-border bg-zem-bg px-3 py-2 text-sm">
        </label>
        <button disabled class="rounded-md bg-emerald-500 px-5 py-3 font-bold text-black disabled:opacity-50 md:col-span-2">Import and replace menu</button>
    </form>
    <script>
    (()=>{
        const target=document.getElementById('import-target-menu'),form=target.form,restaurant=form.querySelector('[name="restaurant_id"]'),file=form.querySelector('[name="menu_package"]'),submit=form.querySelector('button[type="submit"],button:not([type])');
        const menus=[...target.options].filter(option=>option.value).map(option=>({id:option.value,name:option.textContent,restaurant:option.dataset.restaurant}));
        function updateUpload(){file.disabled=!target.value;submit.disabled=!target.value||!file.files.length;}
        function updateMenus(){
            const available=menus.filter(menu=>menu.restaurant===restaurant.value);
            target.replaceChildren(new Option(!restaurant.value?'Choose a restaurant / hotel first':available.length?'Choose menu':'No menus yet — create a menu for this venue',''));
            available.forEach(menu=>target.add(new Option(menu.name,menu.id)));
            target.disabled=!restaurant.value||!available.length;
            file.value='';updateUpload();
        }
        restaurant.addEventListener('change',updateMenus);target.addEventListener('change',updateUpload);file.addEventListener('change',updateUpload);updateMenus();
    })();
    </script>

    @if(session('menu_import_output'))
        <div class="mt-4 rounded-md border border-emerald-400/40 bg-emerald-400/10 p-4">
            <pre class="whitespace-pre-wrap text-sm text-emerald-100">{{ session('menu_import_output') }}</pre>
        </div>
    @endif
</div>

<div class="mt-6 max-w-3xl rounded-md border border-emerald-400/40 bg-zem-card p-5">
    <h2 class="font-display text-xl font-bold">Replace information board from import file</h2>
    <p class="mt-1 text-sm text-zem-muted">Upload a ZemTab information JSON file for the selected restaurant. Its information QR will show the imported hotel guide.</p>
    <form method="post" action="{{ \Illuminate\Support\Facades\Route::has('admin.information-import.store') ? route('admin.information-import.store') : route('admin.menu-import.store') }}" enctype="multipart/form-data" class="mt-5 grid gap-3 md:grid-cols-2" onsubmit="return confirm('Replace the selected restaurant information board?');">
        @csrf
        <input type="hidden" name="import_type" value="information">
        <label class="grid gap-1 text-sm"><span class="font-bold text-zem-muted">Restaurant</span>
            <select name="restaurant_id" required class="rounded-md border border-zem-border bg-zem-bg px-3 py-2"><option value="">Choose restaurant</option>
                @foreach($restaurants as $restaurant)<option value="{{ $restaurant->id }}">{{ $restaurant->name }} ({{ $restaurant->slug }})</option>@endforeach
            </select>
        </label>
        <label class="grid gap-1 text-sm"><span class="font-bold text-zem-muted">Information JSON</span><input name="information_package" type="file" accept=".json,application/json" required class="rounded-md border border-zem-border bg-zem-bg px-3 py-2 text-sm"></label>
        <button class="rounded-md bg-emerald-500 px-5 py-3 font-bold text-black md:col-span-2">Import and replace information board</button>
    </form>
    @if(session('information_import_output'))<p class="mt-4 text-sm">{{ session('information_import_output') }}</p>@endif
</div>

<div class="mt-6 max-w-3xl rounded-md border border-emerald-400/40 bg-zem-card p-5">
<h2 class="font-display text-xl font-bold">Replace review form from import file</h2>
<p class="mt-1 text-sm text-zem-muted">Choose a restaurant or hotel and upload its review-form JSON. Its existing review QR opens the new form. Previous responses are preserved.</p>
<form method="post" action="{{ route('admin.review-import.store') }}" enctype="multipart/form-data" class="mt-5 grid gap-3 md:grid-cols-2" onsubmit="return confirm('Replace the selected venue review form? Existing reviews will be kept.');">
@csrf
<label class="grid gap-1 text-sm"><span class="font-bold text-zem-muted">Restaurant / hotel</span><select name="restaurant_id" required class="rounded-md border border-zem-border bg-zem-bg px-3 py-2"><option value="">Choose restaurant or hotel</option>@foreach($restaurants as $restaurant)<option value="{{ $restaurant->id }}">{{ $restaurant->name }} ({{ $restaurant->slug }})</option>@endforeach</select></label>
<label class="grid gap-1 text-sm"><span class="font-bold text-zem-muted">Review form JSON</span><input type="file" name="review_package" accept=".json,application/json" required class="rounded-md border border-zem-border bg-zem-bg px-3 py-2 text-sm"></label>
<button class="rounded-md bg-emerald-500 px-5 py-3 font-bold text-black md:col-span-2">Import and replace review form</button>
</form>
@if(session('review_import_output'))<p role="status" class="mt-4 text-sm">{{ session('review_import_output') }}</p>@endif
</div>

<div class="mt-6 max-w-3xl rounded-md border border-emerald-400/40 bg-zem-card p-5">
    <h2 class="font-display text-xl font-bold">Import rooms and tables</h2>
    <p class="mt-1 text-sm text-zem-muted">Upload a CSV to add or update a venue’s rooms, restaurant tables, and lobby tables in one go. Matching is by exact number within the selected venue. Existing QR codes and orders are preserved; omitted locations are not deleted.</p>
    <p class="mt-2 text-sm text-zem-muted">Columns: <code>number,type,name,is_active</code>. Type is <code>room</code> or <code>table</code>. Keep numbers exactly as the venue uses them, including leading zeroes. <a class="text-emerald-300 underline" href="{{ route('admin.location-import.template') }}">Download example CSV</a>.</p>

    <form method="post" action="{{ route('admin.location-import.store') }}" enctype="multipart/form-data" class="mt-5 grid gap-3 md:grid-cols-2" onsubmit="return confirm('Import these rooms and tables for the selected venue? Existing records matching the same number will be updated without deleting QR codes or orders.');">
        @csrf
        <label class="grid gap-1 text-sm">
            <span class="font-bold text-zem-muted">Restaurant</span>
            <select name="restaurant_id" required class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
                <option value="">Choose restaurant</option>
                @foreach($restaurants as $restaurant)
                    <option value="{{ $restaurant->id }}">{{ $restaurant->name }} ({{ $restaurant->slug }})</option>
                @endforeach
            </select>
        </label>
        <label class="grid gap-1 text-sm">
            <span class="font-bold text-zem-muted">Rooms/tables CSV</span>
            <input name="locations_file" type="file" accept=".csv,text/csv" required class="rounded-md border border-zem-border bg-zem-bg px-3 py-2 text-sm">
        </label>
        <button class="rounded-md bg-emerald-500 px-5 py-3 font-bold text-black md:col-span-2">Import rooms and tables</button>
    </form>

    @if(session('location_import_output'))
        <div class="mt-4 rounded-md border border-emerald-400/40 bg-emerald-400/10 p-4">
            <pre class="whitespace-pre-wrap text-sm text-emerald-100">{{ session('location_import_output') }}</pre>
        </div>
    @endif
</div>

@if(app()->environment('staging'))
<div class="mt-6 max-w-3xl rounded-md border border-zem-border bg-zem-card p-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="font-display text-xl font-bold">Staging stress-test tools</h2>
            <p class="mt-1 text-sm text-zem-muted">Add disposable restaurants in small batches, run the staged browser simulation, then remove only the stress data.</p>
        </div>
        <span class="rounded-full border border-amber-400/40 bg-amber-400/10 px-3 py-1 text-xs font-bold text-amber-200">Temporary data only</span>
    </div>

    <div class="mt-4 rounded-md border border-red-400/40 bg-red-400/5 p-4">
        <h3 class="font-bold text-red-200">Remove the stress-test restaurants</h3>
        <p class="mt-1 text-sm text-zem-muted">Deletes all synthetic stress-test venues (including the 500 seeded restaurants) and their associated test orders, accounts, menus, tables, subscriptions, payments, and guest sessions. Regular restaurants are not included.</p>
        <form method="post" action="{{ route('admin.setup.run') }}" class="mt-3" onsubmit="return confirm('Delete all synthetic stress-test restaurants and their related test data? Regular restaurant records will not be touched. This cannot be undone.');">
            @csrf
            <input type="hidden" name="cleanup_stress_data" value="1">
            <input type="hidden" name="stress_mode" value="disable">
            <button class="rounded-md border border-red-400/60 bg-red-500 px-4 py-2 text-sm font-bold text-white hover:bg-red-600">Clear all stress-test restaurants and data</button>
        </form>
    </div>

    @if(! $stressTestEnabled)
        <div class="mt-4 rounded-md border border-amber-400/40 bg-amber-400/10 p-4 text-sm text-amber-100">
            Production stress controls are locked until you enable temporary stress mode.
            <form method="post" action="{{ route('admin.setup.run') }}" class="mt-3">
                @csrf
                <input type="hidden" name="stress_mode" value="enable">
                <button class="rounded-md bg-amber-500 px-4 py-2 text-sm font-bold text-black hover:bg-amber-400">Enable temporary stress mode</button>
            </form>
        </div>
    @else
        <p class="mt-4 text-sm text-zem-muted">Create one batch at a time. The simulator polls each restaurant's Work Board like an open screen while guests scan menus and place test orders. Maximum: {{ $stressMaxRestaurants }} restaurants.</p>
        <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-5">
            @for($batch = 1; $batch <= intdiv($stressMaxRestaurants + $stressBatchSize - 1, $stressBatchSize); $batch++)
                @php($start = (($batch - 1) * $stressBatchSize) + 1)
                @php($end = min($batch * $stressBatchSize, $stressMaxRestaurants))
                <form method="post" action="{{ route('admin.setup.run') }}">
                    @csrf
                    <input type="hidden" name="seed_stress_data" value="1">
                    <input type="hidden" name="stress_batch" value="{{ $batch }}">
                    <button class="w-full rounded-md border border-zem-border bg-zem-bg px-3 py-2 text-sm font-bold hover:border-zem-gold">Add {{ $start }}–{{ $end }}</button>
                </form>
            @endfor
        </div>
    @endif
</div>
@endif
@endsection
