@php($services = \App\Http\Controllers\HotelGuestServiceController::SERVICES)
<section class="border border-zem-border bg-zem-card p-5">
    <div class="flex items-center justify-between gap-3">
        <h2 class="font-semibold">{{ __('Guest requests') }}</h2>
        <a class="text-sm font-semibold text-zem-gold" href="{{ route('restaurant.hotel-services') }}">{{ __('View all') }} →</a>
    </div>
    <p class="mt-1 text-sm text-zem-muted">{{ __('Rooms needing attention') }} · {{ $guestOverview['rooms'] }}</p>
    @forelse($guestOverview['recent'] as $task)
        <div class="room-line">
            <div><strong>{{ $task->room_label }}</strong> · {{ __($task->service_label ?? $services[$task->service][0] ?? $task->service) }}
                <small class="block text-zem-muted" data-order-elapsed data-created-at="{{ \Illuminate\Support\Carbon::parse($task->created_at)->toIso8601String() }}">{{ \Illuminate\Support\Carbon::parse($task->created_at)->diffForHumans() }}</small>
            </div>
            <x-status :status="$task->status"/>
        </div>
    @empty
        <p class="mt-4 text-sm text-zem-muted">{{ __('Room requests will appear here when guests send them.') }}</p>
    @endforelse
    @if($guestOverview['popular']->isNotEmpty())
        <details class="mt-3 text-sm">
            <summary class="cursor-pointer font-semibold">{{ __('Most requested · last 7 days') }}</summary>
            @foreach($guestOverview['popular'] as $task)
                <div class="room-line">{{ __($task->service_label ?? $services[$task->service][0] ?? $task->service) }}<strong>{{ $task->total }}</strong></div>
            @endforeach
        </details>
    @endif
</section>
