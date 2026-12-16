@php
    $routePrefix = request()->is('admin*') ? 'admin' : 'staff';
    $today = now('Asia/Ho_Chi_Minh');
    $isArrivalDay = $booking->check_in?->toDateString() === $today->toDateString();
    $roomsReady = $booking->rooms->isNotEmpty()
        && $booking->rooms->every(fn ($room) => $room->status === \App\Models\Room::STATUS_AVAILABLE);
    $paymentReady = $booking->payment_method === 'cash' || $booking->isPaid();
    $isBeforeEarlyWindow = $today->hour < 12;
    $isEarly = $today->hour >= 12 && $today->hour < 14;
    $canAct = $canCheckIn && $booking->status === 'confirmed' && $isArrivalDay && $roomsReady && $paymentReady && $today->hour >= 12 && $today->hour < 18;
@endphp

@if($canAct)
    <form method="POST" action="{{ $isEarly ? route($routePrefix.'.bookings.early-checkin', $booking->id) : route($routePrefix.'.bookings.checkin', $booking->id) }}">
        @csrf
        @method('PATCH')
        <button class="schedule-checkin-button" type="submit">
            <i class="bi {{ $isEarly ? 'bi-sunrise' : 'bi-box-arrow-in-right' }}" aria-hidden="true"></i>
            {{ $isEarly ? 'Check-in sớm' : 'Check-in' }}
        </button>
    </form>
@elseif($booking->status === 'confirmed' && $isArrivalDay && ! $roomsReady)
    <span class="schedule-action-note">Phòng chưa trống</span>
@elseif($booking->status === 'confirmed' && $isArrivalDay && ! $paymentReady)
    <span class="schedule-action-note">Chưa đủ thanh toán</span>
@elseif($booking->status === 'confirmed' && $isArrivalDay && $isBeforeEarlyWindow)
    <span class="schedule-action-note">Check-in sớm từ 12:00</span>
@elseif($booking->status === 'confirmed' && $isArrivalDay && $today->hour >= 18)
    <span class="schedule-action-note">Quá giờ nhận (18:00)</span>
@else
    <span class="schedule-action-note">-</span>
@endif
