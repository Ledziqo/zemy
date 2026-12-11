@extends('layouts.dashboard', ['heading' => 'Platform admins'])

@section('content')
<div class="mb-6 rounded-md border border-zem-border bg-zem-card p-4">
    <h2 class="mb-3 font-display text-lg font-bold">Add platform admin</h2>
    <form method="post" action="{{ route('admin.users.store') }}" class="grid gap-3 md:grid-cols-4">
        @csrf
        <input type="hidden" name="role" value="admin">
        <input name="name" required aria-label="Name" placeholder="Name" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
        <input name="email" type="email" required aria-label="Email" placeholder="Email" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
        <input name="password" type="password" required aria-label="Password" placeholder="Password" class="rounded-md border border-zem-border bg-zem-bg px-3 py-2">
        <button class="rounded-md bg-zem-gold px-4 py-2 font-bold text-white">Create admin</button>
    </form>
</div>
<div class="grid gap-3">
    @foreach($platformUsers as $user)
        @include('admin.users._card')
    @endforeach
</div>
@endsection
