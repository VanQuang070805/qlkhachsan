<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Room;
use DomainException;
use Illuminate\Support\Facades\DB;

class BookingTransitionService
{
    public function checkIn(int $bookingId, bool $allowEarlyCheckIn = false): Booking
    {
        app(ExpireNoShowBookings::class)->cancelIfDue($bookingId);
        return DB::transaction(function () use ($bookingId, $allowEarlyCheckIn) {
            $booking = Booking::with('rooms')->lockForUpdate()->findOrFail($bookingId);
            if ($booking->status !== 'confirmed') throw new DomainException('Booking phải ở trạng thái đã xác nhận.');
            $now = now('Asia/Ho_Chi_Minh');
            $earlyHour = CheckInConfig::earlyCheckInHour();
            $checkInHour = CheckInConfig::checkInHour();
            $cutoffHour = CheckInConfig::cutoffHour();
            $earlyLabel = CheckInConfig::earlyCheckInTimeLabel();
            $checkInLabel = CheckInConfig::checkInTimeLabel();
            $cutoffLabel = CheckInConfig::cutoffTimeLabel();

            if ($booking->check_in->toDateString() !== $now->toDateString()) {
                throw new DomainException('Booking chưa đến ngày nhận phòng.');
            }
            if ($allowEarlyCheckIn && $now->hour < $earlyHour) {
                $earlyEnd = sprintf('%02d:59', max($earlyHour, $checkInHour - 1));
                throw new DomainException("Chỉ hỗ trợ check-in sớm từ {$earlyLabel} đến {$earlyEnd} ngày nhận phòng.");
            }
            if (! $allowEarlyCheckIn && $now->hour < $checkInHour) {
                throw new DomainException("Chưa đến giờ nhận phòng ({$checkInLabel}).");
            }
            if ($now->hour >= $cutoffHour) {
                throw new DomainException("Đã quá {$cutoffLabel}, booking chưa nhận phòng đã tự hủy.");
            }
            if ($booking->payment_method !== 'cash' && !$booking->isPaid()) {
                throw new DomainException('Booking trực tuyến chưa thanh toán tiền cọc.');
            }

            $roomIds = $booking->rooms->pluck('id');
            if ($roomIds->isEmpty()) {
                throw new DomainException('Booking chưa được gán phòng để nhận khách.');
            }
            $rooms = Room::whereIn('id', $roomIds)->orderBy('id')->lockForUpdate()->get();
            if ($rooms->count() !== $roomIds->count()) {
                throw new DomainException('Một hoặc nhiều phòng không còn tồn tại.');
            }
            $occupiedRooms = $rooms->filter(fn ($room) => in_array($room->status, [Room::STATUS_OCCUPIED, Room::STATUS_OVERDUE], true));
            if ($occupiedRooms->isNotEmpty()) {
                $numbers = $occupiedRooms->pluck('room_number')->implode(', ');
                throw new DomainException($allowEarlyCheckIn
                    ? "Không thể check-in sớm vì phòng {$numbers} hiện đang có khách lưu trú."
                    : "Không thể nhận phòng vì phòng {$numbers} hiện đang có khách lưu trú.");
            }
            $cleaningRooms = $rooms->filter(fn ($room) => $room->status === Room::STATUS_CLEANING);
            if ($cleaningRooms->isNotEmpty()) {
                $numbers = $cleaningRooms->pluck('room_number')->implode(', ');
                throw new DomainException("Phòng {$numbers} đang dọn dẹp, vui lòng đánh dấu đã dọn xong trước khi nhận phòng.");
            }
            if ($rooms->contains(fn ($room) => $room->status !== Room::STATUS_AVAILABLE)) {
                throw new DomainException('Một hoặc nhiều phòng chưa sẵn sàng để nhận khách.');
            }
            if (Booking::reservedRoomIds($booking->check_in->toDateString(), $booking->check_out->toDateString(), $booking->id)
                ->intersect($roomIds)->isNotEmpty()) {
                throw new DomainException('Một hoặc nhiều phòng đang có booking khác.');
            }

            $booking->update(['status' => 'checked_in', 'actual_check_in' => now()]);
            Room::whereIn('id', $roomIds)->update([
                'status' => Room::STATUS_OCCUPIED,
                'needs_cleaning' => false,
                'cleaning_requested_at' => null,
            ]);
            return $booking->fresh('rooms');
        });
    }
}
