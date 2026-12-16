<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\PaymentLog;
use App\Models\PriceSetting;
use App\Models\Room;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StayExtensionService
{
    /**
     * Đánh giá trước khả năng gia hạn lưu trú của một booking đang ở.
     * Giúp giao diện khóa chọn/nhập và hiển thị ngay lý do khi phòng đã có lịch đặt kế tiếp.
     */
    public function inspectEligibility(Booking $booking, bool $isStaff = false): array
    {
        if ($booking->status !== 'checked_in') {
            return [
                'can_extend' => false,
                'max_days' => 0,
                'max_hours' => 0,
                'reason' => 'Chỉ booking đã nhận phòng mới được gia hạn.',
                'limit_note' => null,
                'next_booking_check_in' => null,
            ];
        }

        $allRooms = $booking->relationLoaded('rooms')
            ? $booking->rooms
            : $booking->rooms()->get();
        $rooms = $allRooms->filter(
            fn (Room $room) => in_array($room->status, [Room::STATUS_OCCUPIED, Room::STATUS_OVERDUE], true)
        )->values();

        if ($rooms->isEmpty()) {
            return [
                'can_extend' => false,
                'max_days' => 0,
                'max_hours' => 0,
                'reason' => 'Phòng chưa ở trạng thái lưu trú để gia hạn.',
                'limit_note' => null,
                'next_booking_check_in' => null,
            ];
        }

        $checkoutDate = $booking->check_out->toDateString();
        $checkoutNoon = Carbon::parse($checkoutDate, 'Asia/Ho_Chi_Minh')->setTime(12, 0);
        $currentDue = $booking->scheduledCheckoutAt();

        if (! $isStaff && now('Asia/Ho_Chi_Minh')->gt($currentDue)) {
            return [
                'can_extend' => false,
                'max_days' => 0,
                'max_hours' => 0,
                'reason' => 'Đã quá thời điểm trả phòng ('.$currentDue->format('H:i d/m/Y').'); vui lòng liên hệ lễ tân để được hỗ trợ.',
                'limit_note' => null,
                'next_booking_check_in' => null,
            ];
        }

        $roomIds = $rooms->pluck('id')->map(fn ($id) => (int) $id)->all();
        $earliestNextCheckIn = $this->findEarliestFollowingCheckIn($roomIds, $checkoutDate, (int) $booking->id);

        if ($earliestNextCheckIn !== null && $earliestNextCheckIn <= $checkoutDate) {
            $formattedDate = $checkoutNoon->format('d/m/Y');

            return [
                'can_extend' => false,
                'max_days' => 0,
                'max_hours' => 0,
                'reason' => "Phòng đã có lịch đặt kế tiếp nhận vào ngày {$formattedDate} nên không thể gia hạn theo giờ hay theo ngày. Vui lòng trả phòng trước 12:00 ngày {$formattedDate}.",
                'limit_note' => null,
                'next_booking_check_in' => $earliestNextCheckIn,
            ];
        }

        $nextDay = $checkoutNoon->copy()->addDay()->toDateString();
        $immediateReserved = Booking::reservedRoomIds($checkoutDate, $nextDay, (int) $booking->id);
        if ($immediateReserved->intersect($roomIds)->isNotEmpty()) {
            $formattedDate = $checkoutNoon->format('d/m/Y');

            return [
                'can_extend' => false,
                'max_days' => 0,
                'max_hours' => 0,
                'reason' => "Phòng đã có lịch đặt kế tiếp nhận vào ngày {$formattedDate} nên không thể gia hạn theo giờ hay theo ngày. Vui lòng trả phòng trước 12:00 ngày {$formattedDate}.",
                'limit_note' => null,
                'next_booking_check_in' => $checkoutDate,
            ];
        }

        if ($earliestNextCheckIn !== null && $earliestNextCheckIn > $checkoutDate) {
            $daysUntilNext = (int) Carbon::parse($checkoutDate)->diffInDays(Carbon::parse($earliestNextCheckIn));
            $maxDays = min(30, max(1, $daysUntilNext));
            $formattedNext = Carbon::parse($earliestNextCheckIn)->format('d/m/Y');

            return [
                'can_extend' => true,
                'max_days' => $maxDays,
                'max_hours' => 12,
                'reason' => null,
                'limit_note' => "Phòng đã có lịch đặt kế tiếp từ ngày {$formattedNext}, chỉ hỗ trợ gia hạn theo ngày tối đa {$maxDays} ngày (trả phòng trước 12:00 ngày {$formattedNext}).",
                'next_booking_check_in' => $earliestNextCheckIn,
                'pricing' => $this->buildPricingPreview($booking, $rooms, $checkoutDate, $checkoutNoon, $currentDue, $maxDays, 12),
            ];
        }

        return [
            'can_extend' => true,
            'max_days' => 30,
            'max_hours' => 12,
            'reason' => null,
            'limit_note' => null,
            'next_booking_check_in' => null,
            'pricing' => $this->buildPricingPreview($booking, $rooms, $checkoutDate, $checkoutNoon, $currentDue, 30, 12),
        ];
    }

    /**
     * Tính trước bảng giá gia hạn chính xác (khớp 100% logic cộng giá cuối tuần/ngày lễ và quy đổi mốc 18:00).
     */
    private function buildPricingPreview(
        Booking $booking,
        $rooms,
        string $checkoutDate,
        Carbon $checkoutNoon,
        Carbon $currentDue,
        int $maxDays,
        int $maxHours
    ): array {
        $rooms->loadMissing('roomType');

        $hourlyRate = round($rooms->sum(fn (Room $room) => (float) ($room->roomType?->price ?? 0) * 0.1), 2);
        $previousHourlyCharge = round($booking->currentHourlyExtensionCharge(), 2);
        $currentTotalPrice = round((float) $booking->total_price, 2);
        $paidAmount = round($booking->successfulPaymentAmount(), 2);
        $lateCheckoutFee = round((float) ($booking->late_checkout_fee ?? 0), 2);
        $nextDay = $checkoutNoon->copy()->addDay()->toDateString();
        $checkout18h = $checkoutNoon->copy()->setTime(18, 0);

        $activeSettings = PriceSetting::where('status', 1)->orderBy('start_date')->orderBy('id')->get();
        $roomBasePrices = $rooms->map(fn (Room $room) => (float) ($room->roomType?->price ?? 0))->all();

        $dailyOptions = [];
        $cumulativeNightPrice = 0.0;
        $cursorDate = Carbon::parse($checkoutDate, 'Asia/Ho_Chi_Minh');
        for ($day = 1; $day <= $maxDays; $day++) {
            $nightDateString = $cursorDate->toDateString();
            foreach ($roomBasePrices as $basePrice) {
                $cumulativeNightPrice += PriceSetting::priceForNight($basePrice, $nightDateString, $activeSettings);
            }
            $cursorDate->addDay();

            $dailyOptions[(string) $day] = [
                'added_amount' => max(0, round($cumulativeNightPrice - $previousHourlyCharge, 2)),
                'new_checkout' => '12:00 '.$cursorDate->format('d/m/Y'),
            ];
        }

        $oneNightAdded = $dailyOptions['1']['added_amount'] ?? max(0, round(
            array_sum(array_map(
                fn (float $basePrice) => PriceSetting::priceForNight($basePrice, $checkoutDate, $activeSettings),
                $roomBasePrices
            )) - $previousHourlyCharge,
            2
        ));

        $hourlyOptions = [];
        for ($hour = 1; $hour <= $maxHours; $hour++) {
            $candidateDue = $currentDue->copy()->addHours($hour);
            $convertsToNight = $candidateDue->gt($checkout18h);
            $addedAmount = $convertsToNight
                ? $oneNightAdded
                : round($hourlyRate * $hour, 2);

            $hourlyOptions[(string) $hour] = [
                'added_amount' => $addedAmount,
                'converts_to_night' => $convertsToNight,
                'new_checkout' => $convertsToNight
                    ? '12:00 '.Carbon::parse($nextDay)->format('d/m/Y')
                    : $candidateDue->format('H:i d/m/Y'),
            ];
        }

        return [
            'hourly_rate' => $hourlyRate,
            'previous_hourly_charge' => $previousHourlyCharge,
            'current_total_price' => $currentTotalPrice,
            'paid_amount' => $paidAmount,
            'late_checkout_fee' => $lateCheckoutFee,
            'hourly' => $hourlyOptions,
            'daily' => $dailyOptions,
        ];
    }

    /**
     * Tìm ngày nhận phòng sớm nhất của các đơn đặt phòng kế tiếp trên cùng phòng.
     */
    private function findEarliestFollowingCheckIn(array $roomIds, string $checkoutDate, int $excludeBookingId): ?string
    {
        if ($roomIds === []) {
            return null;
        }

        $bookingModel = new Booking;
        $holdColumn = 'bookings.'.($bookingModel->getUpdatedAtColumn() ?: $bookingModel->getCreatedAtColumn());

        $earliest = DB::table('booking_rooms')
            ->join('bookings', 'bookings.id', '=', 'booking_rooms.booking_id')
            ->whereIn('booking_rooms.room_id', $roomIds)
            ->where('bookings.id', '!=', $excludeBookingId)
            ->whereNotIn('bookings.status', ['cancelled', 'completed'])
            ->whereDate('bookings.check_out', '>', $checkoutDate)
            ->where(function ($query) use ($holdColumn) {
                $query->whereIn('bookings.status', ['confirmed', 'checked_in'])
                    ->orWhere('bookings.payment_status', 'paid')
                    ->orWhere(fn ($pending) => $pending
                        ->where('bookings.status', 'pending')
                        ->where($holdColumn, '>', now()->subMinutes(Booking::PAYMENT_HOLD_MINUTES)));
            })
            ->min('bookings.check_in');

        return $earliest ? Carbon::parse($earliest)->toDateString() : null;
    }

    public function extend(int $bookingId, string $mode, int $amount, bool $isStaff = false): array
    {
        if (! in_array($mode, ['hours', 'days'], true) || $amount < 1 || $amount > ($mode === 'hours' ? 12 : 30)) {
            throw new DomainException('Thời lượng gia hạn không hợp lệ.');
        }

        return DB::transaction(function () use ($bookingId, $mode, $amount, $isStaff): array {
            $booking = Booking::query()->lockForUpdate()->findOrFail($bookingId);
            if ($booking->status !== 'checked_in') {
                throw new DomainException('Chỉ booking đã nhận phòng mới được gia hạn.');
            }

            $allRooms = Room::with('roomType')->whereIn('id', $booking->rooms()->pluck('rooms.id'))
                ->orderBy('id')->lockForUpdate()->get();
            $rooms = $allRooms->filter(
                fn (Room $room) => in_array($room->status, [Room::STATUS_OCCUPIED, Room::STATUS_OVERDUE], true)
            )->values();
            if ($rooms->isEmpty()) {
                throw new DomainException('Phòng chưa ở trạng thái lưu trú để gia hạn.');
            }

            $checkoutDate = $booking->check_out->toDateString();
            $checkoutNoon = Carbon::parse($checkoutDate, 'Asia/Ho_Chi_Minh')->setTime(12, 0);
            $hourlyLogs = $booking->stayExtensionLogs()->lockForUpdate()->get()->filter(fn (PaymentLog $log) =>
                ($log->raw_response['mode'] ?? null) === 'hours'
                    && ($log->raw_response['checkout_date'] ?? null) === $checkoutDate
            );
            $currentDue = $hourlyLogs->last()
                ? Carbon::parse($hourlyLogs->last()->raw_response['due_at'], 'Asia/Ho_Chi_Minh')
                : $checkoutNoon;
            if (! $isStaff && now('Asia/Ho_Chi_Minh')->gt($currentDue)) {
                throw new DomainException('Đã quá thời điểm trả phòng; vui lòng liên hệ lễ tân.');
            }

            $nextDay = $checkoutNoon->copy()->addDay()->toDateString();
            $newDue = $mode === 'hours' ? $currentDue->copy()->addHours($amount) : null;
            $convertToNight = $mode === 'hours' && $newDue->gt($checkoutNoon->copy()->setTime(18, 0));
            $newCheckout = $mode === 'days'
                ? $booking->check_out->copy()->addDays($amount)->toDateString()
                : ($convertToNight ? $nextDay : $checkoutDate);
            $proposedDueAt = ($mode === 'hours' && ! $convertToNight && $newDue)
                ? $newDue
                : Carbon::parse($newCheckout, 'Asia/Ho_Chi_Minh')->setTime(12, 0);
            if ($isStaff && ! $proposedDueAt->gt(now('Asia/Ho_Chi_Minh'))) {
                throw new DomainException('Thời lượng gia hạn chưa vượt quá thời điểm hiện tại. Vui lòng chọn số giờ hoặc số ngày dài hơn.');
            }
            $requiresOvernight = $mode === 'days' || $convertToNight;
            $conflictEnd = $requiresOvernight
                ? $newCheckout
                : $nextDay;

            $reserved = Booking::reservedRoomIds($checkoutDate, $conflictEnd, $booking->id);
            if ($reserved->intersect($rooms->pluck('id'))->isNotEmpty()) {
                $immediateReserved = Booking::reservedRoomIds($checkoutDate, $nextDay, $booking->id);
                if ($immediateReserved->intersect($rooms->pluck('id'))->isNotEmpty()) {
                    $formattedDate = $checkoutNoon->format('d/m/Y');
                    throw new DomainException("Phòng đã có lịch đặt kế tiếp nhận vào ngày {$formattedDate} nên không thể gia hạn theo giờ hay theo ngày. Vui lòng trả phòng trước 12:00 ngày {$formattedDate}.");
                }

                throw new DomainException('Phòng đã có lịch đặt trong khoảng ngày gia hạn; vui lòng chọn số ngày ngắn hơn.');
            }

            $previousHourlyCharge = round((float) $hourlyLogs->sum('amount'), 2);
            if ($mode === 'hours' && ! $convertToNight) {
                $hourlyRate = round($rooms->sum(fn (Room $room) => (float) $room->roomType->price * .1), 2);
                $addedAmount = round($hourlyRate * $amount, 2);
                $booking->update(['total_price' => round((float) $booking->total_price + $addedAmount, 2)]);

                PaymentLog::create([
                    'booking_id' => $booking->id,
                    'gateway' => in_array($booking->payment_method, ['cash', 'vietqr', 'momo', 'zalopay', 'vnpay'], true)
                        ? $booking->payment_method : 'cash',
                    'reference_code' => 'EXT'.$booking->id.Str::upper(Str::random(16)),
                    'amount' => $addedAmount,
                    'purpose' => 'stay_extension',
                    'status' => 'pending',
                    'raw_response' => [
                        'mode' => 'hours',
                        'checkout_date' => $checkoutDate,
                        'due_at' => $newDue->toIso8601String(),
                        'hours' => $amount,
                    ],
                ]);

                $message = 'Đã gia hạn đến '.$newDue->format('H:i d/m/Y').'.';
            } else {
                $nightPrice = round($rooms->sum(fn (Room $room) => PriceSetting::calculateTotalPrice(
                    (float) $room->roomType->price, $checkoutDate, $newCheckout, false
                )), 2);
                $addedAmount = max(0, round($nightPrice - $previousHourlyCharge, 2));
                $booking->update([
                    'check_out' => $newCheckout,
                    'total_price' => round((float) $booking->total_price + $addedAmount, 2),
                ]);
                $message = $mode === 'days'
                    ? 'Đã gia hạn lưu trú đến '.Carbon::parse($newCheckout)->format('d/m/Y').'.'
                    : 'Gia hạn vượt 18:00 được tính thành một đêm, trả phòng trước 12:00 ngày '.Carbon::parse($newCheckout)->format('d/m/Y').'.';
            }

            $effectiveDueAt = ($mode === 'hours' && ! $convertToNight && $newDue)
                ? $newDue
                : Carbon::parse($newCheckout, 'Asia/Ho_Chi_Minh')->setTime(12, 0);

            if ($effectiveDueAt->gt(now('Asia/Ho_Chi_Minh'))) {
                Room::query()
                    ->whereIn('id', $rooms->pluck('id'))
                    ->where('status', Room::STATUS_OVERDUE)
                    ->update(['status' => Room::STATUS_OCCUPIED]);
            }

            return [
                'message' => $message,
                'added_amount' => $addedAmount,
                'hourly_rate' => round($rooms->sum(fn (Room $room) => (float) $room->roomType->price * .1), 2),
                'booking' => $booking->fresh(),
            ];
        });
    }
}
