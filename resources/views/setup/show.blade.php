<!doctype html>
<html lang="en" data-zem-palette="plain">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>ZemTab Setup</title>
    @include('components.frontend-assets')
</head>
<body class="bg-[#F8FAFC] text-[#000000]">
<main class="mx-auto grid min-h-screen max-w-3xl place-items-center px-5 py-10">
    <section class="w-full rounded-2xl border border-[#D8E0E7] bg-white p-6">
        <h1 class="text-2xl font-extrabold">ZemTab database setup & updates</h1>
        <p class="mt-3 text-sm text-neutral-400">Use this when you cannot run server commands. It applies database updates and clears cached files.</p>

        @if($stagingBootstrap ?? false)
            <div class="mt-4 rounded-lg border border-amber-500/40 bg-amber-950/30 p-4 text-sm text-amber-100">
                This is the one-time staging bootstrap. It will create the database tables and seed the staging admin account automatically. This page locks again as soon as the <code>users</code> table exists.
            </div>
        @endif

        @unless($stagingBootstrap ?? false)
        <div class="mt-6 rounded-xl border border-[#D8E0E7] p-4">
            <h2 class="text-lg font-extrabold">Refresh website routes</h2>
            <p class="mt-2 text-sm text-neutral-600">Use this after deploying updates if new pages return 404. Clears only the route cache; your data and database settings stay unchanged.</p>
            <form method="post" action="/setup/run" class="mt-4">
                @csrf
                <input type="hidden" name="clear_route_cache" value="1">
                <button class="rounded-lg bg-[#D22630] px-5 py-3 font-extrabold text-white">Clear route cache</button>
            </form>
        </div>
        @endunless

        <form method="post" action="/setup/run" class="mt-6">
            @csrf
            @php($db = $db ?? ['host' => 'srv2081.hstgr.io', 'database' => 'u409029281_zemtab', 'username' => 'u409029281_zemtab'])
            <div class="mb-5 grid gap-3 md:grid-cols-2">
                <label class="grid gap-1 text-sm">
                    <span class="font-bold">DB Host</span>
                    <input name="db_host" value="{{ old('db_host', $db['host'] ?? 'srv2081.hstgr.io') }}" placeholder="srv2081.hstgr.io" class="rounded-lg border border-[#D8E0E7] bg-white px-3 py-2">
                </label>
                <label class="grid gap-1 text-sm">
                    <span class="font-bold">DB Name</span>
                    <input name="db_database" value="{{ old('db_database', $db['database'] ?? 'u409029281_zemtab') }}" class="rounded-lg border border-[#D8E0E7] bg-white px-3 py-2">
                </label>
                <label class="grid gap-1 text-sm">
                    <span class="font-bold">DB Username</span>
                    <input name="db_username" value="{{ old('db_username', $db['username'] ?? 'u409029281_zemtab') }}" class="rounded-lg border border-[#D8E0E7] bg-white px-3 py-2">
                </label>
                <label class="grid gap-1 text-sm">
                    <span class="font-bold">DB Password</span>
                    <input name="db_password" type="password" placeholder="Enter exact database password" class="rounded-lg border border-[#D8E0E7] bg-white px-3 py-2">
                </label>
            </div>
            <label class="mb-5 flex items-start gap-2 text-sm text-neutral-500">
                <input type="checkbox" name="seed_demo_data" value="1" class="mt-1" @checked($stagingBootstrap ?? false)>
                <span>Also refresh demo/admin seed data (required automatically for a new staging database).</span>
            </label>
            <button class="rounded-lg bg-[#D22630] px-5 py-3 font-extrabold text-white">Run setup / updates now</button>
            <a href="/login" class="ml-3 text-sm font-bold text-neutral-300">Back to login</a>
        </form>

        <div class="mt-8 border-t border-[#D8E0E7] pt-6">
            <h2 class="text-lg font-extrabold">Stress test tools</h2>
            <p class="mt-2 text-sm text-neutral-400">Click each batch button below to create 10 disposable restaurants at a time. Click batches 1–10 to get 100 total. Wait for each one to finish before clicking the next.</p>

            <div class="mt-4 flex flex-wrap gap-3">
                @for ($b = 1; $b <= 10; $b++)
                    <form method="post" action="/setup/run" class="inline">
                        @csrf
                        <input type="hidden" name="seed_stress_data" value="1">
                        <input type="hidden" name="stress_batch" value="{{ $b }}">
                        <button class="rounded-lg bg-[#D22630] px-4 py-3 text-sm font-extrabold text-white">Batch {{ $b }} ({{ ($b - 1) * 10 + 1 }}-{{ $b * 10 }})</button>
                    </form>
                @endfor
            </div>

            <form method="post" action="/setup/run" class="mt-4">
                @csrf
                <input type="hidden" name="cleanup_stress_data" value="1">
                <button class="rounded-lg border border-[#D22630] px-5 py-3 font-extrabold text-[#D22630]">Clean up all stress test data</button>
            </form>
        </div>

        @isset($success)
            <div class="mt-6 rounded-lg border {{ $success ? 'border-green-500/40 bg-green-950/50' : 'border-red-500/40 bg-red-950/50' }} p-4">
                <p class="font-bold">{{ $success ? 'Setup completed.' : 'Setup failed.' }}</p>
                <pre class="mt-3 max-h-96 overflow-auto whitespace-pre-wrap text-xs text-neutral-200">{{ $output }}</pre>
            </div>
        @endisset
    </section>
</main>
</body>
</html>
