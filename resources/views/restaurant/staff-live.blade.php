@if(\App\Support\StaffLive::enabled() && \Illuminate\Support\Facades\Route::has('restaurant.staff.live'))
    <script defer src="/assets/pusher-8.3.0.min.js"></script>
    <script defer src="/assets/staff-live.js?v=3"
        data-channel="{{ \App\Support\StaffLive::channel($liveHotelId) }}"
        data-key="{{ config('services.pusher.key') }}" data-cluster="{{ config('services.pusher.cluster') }}"
        data-auth="{{ route('restaurant.staff.live', [], false) }}" data-token="{{ csrf_token() }}"></script>
@endif
