@php
    $departments = \App\Http\Controllers\HotelGuestServiceController::DEPARTMENTS;
    $allServices = \App\Http\Controllers\HotelGuestServiceController::SERVICES;
    $canManage = $department === null || $department === 'reception';
@endphp
    <section id="hotel-request-queue" class="space-y-3 rounded-xl border border-zem-border bg-zem-card p-4">
        <h2 class="text-xl font-bold">{{ __('Requests') }}</h2>
        @forelse($requests as $item)
            @php
                $open = in_array($item->status, ['pending', 'in_progress'], true);
                $actionable = !$item->approval_status || $item->approval_status === 'confirmed';
                $deadline = $item->preferred_at ? \Illuminate\Support\Carbon::parse($item->preferred_at) : \Illuminate\Support\Carbon::parse($item->created_at)->addMinutes(30);
                $overdue = $open && $item->approval_status !== 'awaiting_guest' && $deadline->isPast();
            @endphp
            <article data-state="{{ $overdue ? 'overdue' : $item->status }}" @if($open) data-open-request="{{ $item->id }}" @endif class="rounded-lg border border-zem-border p-3">
                <p class="font-bold"><x-ui-icon :name="match($item->department){'housekeeping'=>'linen','maintenance'=>'tools',default=>'bell'}" /> {{ $item->room_label }} · {{ __($item->service_label ?? $allServices[$item->service][0] ?? $item->service) }} @if($item->quantity) × {{ $item->quantity }} @endif</p>
                <small class="text-zem-muted">{{ \Illuminate\Support\Carbon::parse($item->created_at)->diffForHumans() }}</small>
                <p>{{ __(ucfirst($item->department)) }} · {{ __(['pending' => 'Pending', 'in_progress' => 'In progress', 'completed' => 'Completed', 'declined' => 'Declined'][$item->status]) }} @if($item->assigned_name) · {{ $item->assigned_name }} @endif</p>
                @if($overdue)<p class="font-bold text-zem-red">{{ __('Overdue') }}</p>@endif
                @if($item->preferred_at)
                    <p>{{ __('Preferred time') }} · {{ $deadline->copy()->setTimezone('Africa/Addis_Ababa')->format('M j, H:i') }}</p>
                @endif
                @if($item->approval_status)
                    <p>{{ __(['awaiting_hotel'=>'Needs hotel confirmation','awaiting_guest'=>'Waiting for guest to accept the fee','confirmed'=>'Confirmed','declined'=>'Declined by hotel','guest_declined'=>'Fee declined by guest','stay_ended'=>'Guest session ended'][$item->approval_status]) }}
                        @if($item->quoted_fee !== null) · {{ number_format($item->quoted_fee, 2) }} ETB @endif
                    </p>
                @endif
                @if($open && $canManage && $item->approval_status === 'awaiting_hotel')
                    <form method="post" action="{{ route('restaurant.hotel-services.request', $item->id) }}" class="mt-3 flex flex-wrap items-end gap-3">
                        @csrf @method('PATCH')
                        @if($item->stay_key)<label class="grid gap-1">{{ __('Fee (optional, ETB)') }} <input name="fee" type="number" min="0" max="99999999.99" step="0.01" class="rounded-lg border border-zem-border bg-zem-bg p-2"></label>@endif
                        <label class="grid gap-1">{{ __('Message to guest (optional)') }} <input name="decision_note" maxlength="500" class="rounded-lg border border-zem-border bg-zem-bg p-2"></label>
                        <button name="action" value="confirm" class="rounded-lg bg-zem-red px-4 py-2 font-bold text-white">{{ __('Confirm or send fee') }}</button>
                        <button name="action" value="decline" class="rounded-lg border border-zem-border px-4 py-2 font-bold">{{ __('Decline') }}</button>
                    </form>
                @endif
                @if($item->note)<p class="break-words">{{ $item->note }}</p>@endif
                @if($open)
                    @if($actionable && ($canManage || $item->status === 'pending' || ($item->assigned_profile_id && $item->assigned_profile_id == session('staff_profile_id'))))
                        <form method="post" action="{{ route('restaurant.hotel-services.request', $item->id) }}" class="mt-3 task-complete">
                            @csrf @method('PATCH')
                            <button name="action" value="complete" class="rounded-lg bg-zem-red px-4 py-2 font-bold text-white">{{ __('Mark as completed') }}</button>
                        </form>
                    @endif
                    @if($canManage || ($actionable && $item->status === 'pending'))
                        <details class="mt-3">
                            <summary class="cursor-pointer text-sm text-zem-muted">{{ __('More options') }}</summary>
                            <form method="post" action="{{ route('restaurant.hotel-services.request', $item->id) }}" class="mt-2 flex flex-wrap items-center gap-3">
                                @csrf @method('PATCH')
                                @if($actionable && $item->status === 'pending')<button name="action" value="claim" class="font-bold">{{ __('Claim') }}</button>@endif
                                @if($canManage)
                                    <select name="department" aria-label="{{ __('Send to department') }}" class="rounded-lg border border-zem-border bg-zem-bg p-2">
                                        @foreach($departments as $team)
                                            <option value="{{ $team }}" @selected($item->department === $team)>{{ __(ucfirst($team)) }}</option>
                                        @endforeach
                                    </select>
                                    <button name="action" value="route" class="font-bold">{{ __('Send to department') }}</button>
                                @endif
                            </form>
                        </details>
                    @endif
                @endif
            </article>
        @empty
            <div class="empty-queue"><x-ui-icon name="bell" /><p>{{ __('No requests yet.') }}</p></div>
        @endforelse
        {{ $requests->links() }}
    </section>
