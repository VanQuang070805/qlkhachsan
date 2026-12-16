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
            if ($booking->check_in->toDateString() !== $now->toDateString()) {
                throw new DomainException('Booking chưa đến ngày nhận phòng.');
            }
            if ($allowEarlyCheckIn && $now->hour < 12) {
                throw new DomainException('Chỉ hỗ trợ check-in sớm từ 12:00 đến 13:59 ngày nhận phòng.');
            }
            if (! $allowEarlyCheckIn && $now->hour < 14) {
                throw new DomainException('Chưa đến giờ nhận phòng (14:00).');
            }
            if ($now->hour >= 18) {
                throw new DomainException('Đã quá 18:00, booking chưa nhận phòng đã tự hủy.');
            }
            if ($booking->payment_method !== 'cash' && !$booking->isPaid()) {
                throw new DomainException('Booking trực tuyến chưa thanh toán tiền cọc.');
            }

            $roomIds = $booking->rooms->pluck('id');
            if ($roomIds->isEmpty()) {
                throw new DomainException('Booking chưa được gán phòng để nhận khách.');
            }
            $rooms = Room::whereIn('id', $roomIds)->orderBy('id')->lockForUpdate()->get();
            if ($rooms->count() !== $roomIds->count() || $rooms->contains(fn ($room) => $room->status !== Room::STATUS_AVAILABLE)) {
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
