@php
    $routePrefix = request()->is('admin*') ? 'admin' : 'staff';
    $today = now('Asia/Ho_Chi_Minh');
    $earlyHour = \App\Services\CheckInConfig::earlyCheckInHour();
    $checkInHour = \App\Services\CheckInConfig::checkInHour();
    $cutoffHour = \App\Services\CheckInConfig::cutoffHour();
    $earlyLabel = \App\Services\CheckInConfig::earlyCheckInTimeLabel();
    $cutoffLabel = \App\Services\CheckInConfig::cutoffTimeLabel();

    $isArrivalDay = $booking->check_in?->toDateString() === $today->toDateString();
    $occupiedRooms = $booking->rooms->filter(fn ($room) => in_array($room->status, [\App\Models\Room::STATUS_OCCUPIED, \App\Models\Room::STATUS_OVERDUE], true));
    $cleaningRooms = $booking->rooms->filter(fn ($room) => $room->status === \App\Models\Room::STATUS_CLEANING);
    $maintenanceRooms = $booking->rooms->filter(fn ($room) => $room->status === \App\Models\Room::STATUS_MAINTENANCE);
    $roomsReady = $booking->rooms->isNotEmpty()
        && $booking->rooms->every(fn ($room) => $room->status === \App\Models\Room::STATUS_AVAILABLE);
    $paymentReady = $booking->payment_method === 'cash' || $booking->isPaid();
    $isBeforeEarlyWindow = $today->hour < $earlyHour;
    $isEarly = $today->hour >= $earlyHour && $today->hour < $checkInHour;
    $canAct = $canCheckIn && $booking->status === 'confirmed' && $isArrivalDay && $roomsReady && $paymentReady && $today->hour >= $earlyHour && $today->hour < $cutoffHour;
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
    @if($occupiedRooms->isNotEmpty())
        <span class="schedule-action-note text-danger">{{ $isEarly ? 'Phòng đang có khách · Không thể check-in sớm' : 'Phòng đang có khách' }}</span>
    @elseif($cleaningRooms->isNotEmpty())
        <span class="schedule-action-note">Phòng đang dọn dẹp</span>
    @elseif($maintenanceRooms->isNotEmpty())
        <span class="schedule-action-note">Phòng đang bảo trì</span>
    @else
        <span class="schedule-action-note">Phòng chưa trống</span>
    @endif
@elseif($booking->status === 'confirmed' && $isArrivalDay && ! $paymentReady)
    <span class="schedule-action-note">Chưa đủ thanh toán</span>
@elseif($booking->status === 'confirmed' && $isArrivalDay && $isBeforeEarlyWindow)
    <span class="schedule-action-note">Check-in sớm từ {{ $earlyLabel }}</span>
@elseif($booking->status === 'confirmed' && $isArrivalDay && $today->hour >= $cutoffHour)
    <span class="schedule-action-note">Quá giờ nhận ({{ $cutoffLabel }})</span>
@else
    <span class="schedule-action-note">-</span>
@endif
