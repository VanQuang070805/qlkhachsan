<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Booking extends Model
{
    public const PAYMENT_HOLD_MINUTES = 10;

    public static function boot()
    {
        parent::boot();

        static::updated(function ($booking) {
            if ($booking->wasChanged('status') && in_array($booking->status, ['completed', 'cancelled'], true)) {
                try {
                    app(\App\Services\FaceId\FaceIdService::class)->deactivateForBooking((int) $booking->id);
                } catch (\Throwable $e) {
                    // Booking transitions must remain available if the optional Face ID tables are not installed.
                    \Illuminate\Support\Facades\Log::warning('Face ID cleanup deferred', [
                        'booking_id' => $booking->id,
                        'exception' => get_class($e),
                    ]);
                }
            }

            if ($booking->wasChanged('status') && $booking->status === 'completed') {
                \Illuminate\Support\Facades\DB::afterCommit(function () use ($booking) {
                try {
                    $booking->loadMissing('rooms.roomType');
                    $roomTypes = $booking->rooms->map(fn($r) => $r->roomType)->unique('id');

                    if ($roomTypes->isNotEmpty() && $booking->customer_email) {
                        \Illuminate\Support\Facades\Mail::send('emails.review_request', compact('booking', 'roomTypes'), function ($message) use ($booking) {
                            $message->to($booking->customer_email)
                                    ->subject('Cảm ơn quý khách và Đánh giá phòng tại Rosaliza Hotel');
                        });
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Review request delivery failed', ['booking_id' => $booking->id, 'exception' => get_class($e)]);
                }
                });
            }
        });
    }

    public function getCreatedAtColumn()
    {
        static $column = null;
        if ($column === null) {
            try {
                if (\Illuminate\Support\Facades\Schema::hasColumn($this->getTable(), 'booking_date')) {
                    $column = 'booking_date';
                } else {
                    $column = 'created_at';
                }
            } catch (\Throwable $e) {
                $column = 'created_at';
            }
        }
        return $column;
    }

    public function getUpdatedAtColumn()
    {
        static $column = null;
        if ($column === null) {
            try {
                if (\Illuminate\Support\Facades\Schema::hasColumn($this->getTable(), 'updated_at')) {
                    $column = 'updated_at';
                } else {
                    $column = null;
                }
            } catch (\Throwable $e) {
                $column = null;
            }
        }
        return $column;
    }

    public function paymentHoldTimestamp(): ?Carbon
    {
        $column = $this->getUpdatedAtColumn() ?: $this->getCreatedAtColumn();
        $value = $this->getAttribute($column);

        return $value ? Carbon::parse($value) : null;
    }

    public function paymentHoldExpired(): bool
    {
        $updatedAt = $this->paymentHoldTimestamp();

        return $updatedAt !== null && $updatedAt->lte(now()->subMinutes(self::PAYMENT_HOLD_MINUTES));
    }
    
    protected $fillable = [
        'user_id', 'customer_name', 'customer_email', 'customer_phone',
        'check_in', 'check_out', 'actual_check_in', 'actual_check_out',
        'adult_count', 'child_count', 'total_price',
        'payment_method', 'payment_status', 'status', 'late_checkout_fee',
        'deposit_amount', 'waive_late_fee',
        'cancelled_at', 'cancellation_reason',
        'refund_status', 'refund_amount', 'refund_bank_name', 'refund_account_number', 'refund_account_holder',
    ];

    protected $casts = [
        'check_in'        => 'date',
        'check_out'       => 'date',
        'actual_check_in' => 'datetime',
        'actual_check_out'=> 'datetime',
        'cancelled_at'    => 'datetime',
        'total_price'     => 'decimal:2',
        'late_checkout_fee'  => 'decimal:2',
        'refund_amount'   => 'decimal:2',
        'deposit_amount'  => 'decimal:2',
        'waive_late_fee'  => 'boolean',
    ];

    /** Shared reservation window for search, booking and payment. */
    public static function reservedRoomIds(string $checkIn, string $checkOut, ?int $excludeId = null)
    {
        $bookingModel = new static;
        $holdColumn = 'bookings.'.($bookingModel->getUpdatedAtColumn() ?: $bookingModel->getCreatedAtColumn());
        $roomIds = \Illuminate\Support\Facades\DB::table('booking_rooms')
            ->join('bookings', 'bookings.id', '=', 'booking_rooms.booking_id')
            ->join('rooms', 'rooms.id', '=', 'booking_rooms.room_id')
            ->whereNotIn('bookings.status', ['cancelled', 'completed'])
            ->when($excludeId, fn ($query) => $query->where('bookings.id', '!=', $excludeId))
            ->whereDate('bookings.check_in', '<', $checkOut)
            ->whereDate('bookings.check_out', '>', $checkIn)
            ->where(function ($query) {
                $query->where('bookings.status', '!=', 'checked_in')
                    ->orWhereIn('rooms.status', [Room::STATUS_OCCUPIED, Room::STATUS_OVERDUE]);
            })
            ->where(function ($query) use ($holdColumn) {
                $query->whereIn('bookings.status', ['confirmed', 'checked_in'])
                    ->orWhere('bookings.payment_status', 'paid')
                    ->orWhere(fn ($pending) => $pending->where('bookings.status', 'pending')->where($holdColumn, '>', now()->subMinutes(self::PAYMENT_HOLD_MINUTES)));
            })->pluck('booking_rooms.room_id');

        // Hourly extensions use the existing payment log JSON; no booking columns are added.
        $hourlyExtensions = \Illuminate\Support\Facades\DB::table('payment_logs')
            ->join('bookings', 'bookings.id', '=', 'payment_logs.booking_id')
            ->where('bookings.status', 'checked_in')
            ->when($excludeId, fn ($query) => $query->where('bookings.id', '!=', $excludeId))
            ->whereDate('bookings.check_out', '>=', $checkIn)
            ->whereDate('bookings.check_out', '<', $checkOut)
            ->where('payment_logs.purpose', 'stay_extension')
            ->where('payment_logs.status', 'pending')
            ->where('payment_logs.raw_response->mode', 'hours')
            ->get(['bookings.id as booking_id', 'bookings.check_out', 'payment_logs.raw_response'])
            ->filter(function ($row) {
                $metadata = is_array($row->raw_response) ? $row->raw_response : json_decode($row->raw_response ?? '[]', true);
                return ($metadata['checkout_date'] ?? null) === Carbon::parse($row->check_out)->toDateString();
            })
            ->pluck('booking_id');

        return $hourlyExtensions->isEmpty()
            ? $roomIds
            : $roomIds->merge(\Illuminate\Support\Facades\DB::table('booking_rooms')->whereIn('booking_id', $hourlyExtensions)->pluck('room_id'))->unique()->values();
    }

    public function stayExtensionLogs()
    {
        return $this->hasMany(PaymentLog::class)->where('purpose', 'stay_extension')->where('status', 'pending')->orderBy('id');
    }

    public function currentHourlyExtensionLogs()
    {
        $checkoutDate = $this->check_out->toDateString();
        $logs = $this->relationLoaded('stayExtensionLogs')
            ? $this->stayExtensionLogs
            : $this->stayExtensionLogs()->get();

        return $logs->filter(fn (PaymentLog $log) => ($log->raw_response['mode'] ?? null) === 'hours'
            && ($log->raw_response['checkout_date'] ?? null) === $checkoutDate);
    }

    public function scheduledCheckoutAt(): Carbon
    {
        $latest = $this->currentHourlyExtensionLogs()->last();
        $dueAt = $latest?->raw_response['due_at'] ?? null;

        return $dueAt
            ? Carbon::parse($dueAt, 'Asia/Ho_Chi_Minh')
            : Carbon::parse($this->check_out->toDateString(), 'Asia/Ho_Chi_Minh')->setTime(12, 0);
    }

    public function currentHourlyExtensionCharge(): float
    {
        return (float) $this->currentHourlyExtensionLogs()->sum('amount');
    }

    // ── Relations ──────────────────────────────────────────
    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function rooms()
    {
        return $this->belongsToMany(Room::class, 'booking_rooms');
    }

    public function paymentLogs()
    {
        return $this->hasMany(PaymentLog::class);
    }

    public function refundTransaction()
    {
        return $this->hasOne(RefundTransaction::class);
    }

    public function faceProfiles()
    {
        return $this->hasMany(FaceProfile::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    // ── Status Helpers ─────────────────────────────────────
    public function isPaid(): bool      { return $this->payment_status === 'paid'; }
    public function isPending(): bool   { return $this->status === 'pending'; }
    public function isCancelled(): bool { return $this->status === 'cancelled'; }
    public function isCompleted(): bool { return $this->status === 'completed'; }

    public function successfulPaymentAmount(): float
    {
        $logged = $this->relationLoaded('paymentLogs')
            ? (float) $this->paymentLogs->where('status', 'success')->sum('amount')
            : (float) $this->paymentLogs()->where('status', 'success')->sum('amount');

        return $logged > 0 ? $logged : (in_array($this->payment_status, ['paid', 'refunded'], true) ? (float) $this->deposit_amount : 0.0);
    }

    public function outstandingAmount(): float
    {
        return max(0, round((float) $this->total_price + (float) $this->late_checkout_fee - $this->successfulPaymentAmount(), 2));
    }

    public function isFullyPaid(): bool
    {
        return $this->outstandingAmount() < 0.01;
    }

    // ── Refund Rule ────────────────────────────────────────
    /**
     * Tính số ngày tối thiểu cần hủy trước để được hoàn tiền:
     * - Ngày thường (T2 - T6, không trùng ngày lễ): cần hủy trước tối thiểu 3 ngày
     * - Cuối tuần (T7, CN) hoặc ngày lễ: cần hủy trước tối thiểu 5 ngày
     */
    public function refundDeadlineDays(): int
    {
        $checkIn    = Carbon::parse($this->check_in);
        $isWeekend  = in_array($checkIn->dayOfWeek, [Carbon::SATURDAY, Carbon::SUNDAY], true);
        $isHoliday  = Holiday::isHoliday($checkIn);

        return ($isWeekend || $isHoliday) ? 5 : 3;
    }

    /**
     * Kiểm tra booking này còn trong thời hạn hoàn tiền không.
     */
    public function isRefundEligible(): bool
    {
        if (!$this->isPaid() || $this->successfulPaymentAmount() <= 0) return false;

        $deadline = Carbon::parse($this->check_in)
            ->subDays($this->refundDeadlineDays())
            ->startOfDay();

        return Carbon::now()->lessThanOrEqualTo($deadline);
    }

    /**
     * Số ngày còn lại để được hoàn tiền (âm = đã quá hạn).
     */
    public function daysUntilRefundDeadline(): int
    {
        $deadline = Carbon::parse($this->check_in)->subDays($this->refundDeadlineDays());
        return (int) Carbon::now()->diffInDays($deadline, false);
    }

    /**
     * Giải thích cụ thể lý do không được hoàn tiền cho cả trang xem trước hủy phòng,
     * chi tiết hoàn tiền của khách, email xác nhận hủy và cổng Lễ tân / Admin.
     */
    public function explainNonRefundReason(?Carbon $referenceTime = null): string
    {
        $checkIn = Carbon::parse($this->check_in);
        $reasonLower = mb_strtolower(trim((string) $this->cancellation_reason), 'UTF-8');

        if (str_contains($reasonLower, 'không đến nhận phòng') || str_contains($reasonLower, 'no-show')) {
            $cutoffLabel = \App\Services\CheckInConfig::cutoffTimeLabel();
            return 'Khách không đến nhận phòng trước '.$cutoffLabel.' ngày '.$checkIn->format('d/m/Y').' nên đơn bị hủy tự động và không hoàn tiền cọc theo quy định.';
        }

        $paidAmount = $this->successfulPaymentAmount();
        if ($this->payment_method === 'cash' && $paidAmount <= 0) {
            return 'Đơn đặt phòng chọn thanh toán tại quầy và chưa thu tiền cọc nên không phát sinh khoản hoàn tiền.';
        }

        if (! in_array($this->payment_status, ['paid', 'refunded'], true) || $paidAmount <= 0) {
            return 'Đơn đặt phòng chưa ghi nhận giao dịch thanh toán tiền cọc thành công nên không phát sinh khoản hoàn tiền.';
        }

        $isHoliday = Holiday::isHoliday($checkIn);
        $isWeekend = in_array($checkIn->dayOfWeek, [Carbon::SATURDAY, Carbon::SUNDAY], true);
        $deadlineDays = $this->refundDeadlineDays();
        $deadlineAt = $checkIn->copy()->subDays($deadlineDays)->startOfDay();
        $dayCategory = $isHoliday ? 'ngày lễ / dịp cao điểm' : ($isWeekend ? 'cuối tuần' : 'ngày thường');
        $evalTime = ($referenceTime ?: ($this->cancelled_at ? Carbon::parse($this->cancelled_at) : Carbon::now()))
            ->copy()
            ->timezone('Asia/Ho_Chi_Minh');

        if ($evalTime->greaterThan($deadlineAt)) {
            if ($this->status === 'cancelled' && $this->cancelled_at) {
                return sprintf(
                    'Hủy quá thời hạn hoàn cọc: Ngày nhận phòng %s (%s) cần hủy trước tối thiểu %d ngày (trước 00:00 ngày %s), nhưng đơn được hủy lúc %s.',
                    $checkIn->format('d/m/Y'),
                    $dayCategory,
                    $deadlineDays,
                    $deadlineAt->format('d/m/Y'),
                    $evalTime->format('H:i d/m/Y')
                );
            }

            return sprintf(
                'Đã quá thời hạn hủy miễn phí: Ngày nhận phòng %s (%s) cần hủy trước tối thiểu %d ngày (trước 00:00 ngày %s). Hủy tại thời điểm này sẽ không được hoàn tiền cọc.',
                $checkIn->format('d/m/Y'),
                $dayCategory,
                $deadlineDays,
                $deadlineAt->format('d/m/Y')
            );
        }

        return sprintf(
            'Đơn không đủ điều kiện hoàn tiền cọc theo chính sách thời hạn hủy phòng của khách sạn (ngày nhận phòng %s - %s yêu cầu hủy trước tối thiểu %d ngày).',
            $checkIn->format('d/m/Y'),
            $dayCategory,
            $deadlineDays
        );
    }

    /**
     * Trả về lý do không hoàn tiền cho đơn đã hủy không phát sinh hoàn (hoặc null nếu đơn được hoàn tiền).
     */
    public function nonRefundReason(): ?string
    {
        if ($this->status !== 'cancelled') {
            return null;
        }

        if (in_array($this->refund_status, ['eligible', 'processing', 'refunded'], true) || (float) $this->refund_amount > 0) {
            return null;
        }

        return $this->explainNonRefundReason($this->cancelled_at ? Carbon::parse($this->cancelled_at) : null);
    }

    // --- BÁO CÁO NÂNG CAO ---

    private function buildReportConditions(array $filters): array
    {
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['start_date'])) {
            $where[] = "DATE(b.check_in) >= ?";
            $params[] = $filters['start_date'];
        }
        if (!empty($filters['end_date'])) {
            $where[] = "DATE(b.check_in) <= ?";
            $params[] = $filters['end_date'];
        }
        if (!empty($filters['status'])) {
            $where[] = "b.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['room_type_id'])) {
            $where[] = "b.id IN (SELECT br.booking_id FROM booking_rooms br JOIN rooms r ON br.room_id = r.id WHERE r.room_type_id = ?)";
            $params[] = $filters['room_type_id'];
        }

        $whereSql = implode(' AND ', $where);
        return [$whereSql, $params];
    }

    private function reportReceivedAmountSql(): string
    {
        $gross = "COALESCE(
            NULLIF((SELECT SUM(pl.amount) FROM payment_logs pl WHERE pl.booking_id = b.id AND pl.status = 'success'), 0),
            CASE WHEN b.payment_status IN ('paid', 'refunded') THEN b.deposit_amount ELSE 0 END
        )";
        $refunded = "COALESCE(
            NULLIF((SELECT SUM(rt.amount) FROM refund_transactions rt WHERE rt.booking_id = b.id AND rt.status = 'completed'), 0),
            CASE WHEN b.refund_status = 'refunded' THEN b.refund_amount ELSE 0 END
        )";

        return "CASE WHEN ($gross - $refunded) > 0 THEN ($gross - $refunded) ELSE 0 END";
    }

    public function getReportStats(array $filters): array
    {
        list($whereSql, $params) = $this->buildReportConditions($filters);

        $isSqlite = \Illuminate\Support\Facades\DB::getDriverName() === 'sqlite';
        $nightExpression = $isSqlite
            ? "julianday(b.check_out) - julianday(b.check_in)"
            : "DATEDIFF(b.check_out, b.check_in)";
        $nonNegativeNights = $isSqlite
            ? "MAX(0, $nightExpression)"
            : "GREATEST(0, $nightExpression)";
        $roomTypeClause = ! empty($filters['room_type_id'])
            ? ' AND report_rooms.room_type_id = '.(int) $filters['room_type_id']
            : '';
        $roomCountExpression = "(SELECT COUNT(*)
                                   FROM booking_rooms report_br
                                   JOIN rooms report_rooms ON report_rooms.id = report_br.room_id
                                  WHERE report_br.booking_id = b.id$roomTypeClause)";
        $receivedAmount = $this->reportReceivedAmountSql();

        $sql = "SELECT 
                    SUM($receivedAmount) AS total_revenue,
                    COUNT(*) AS total_bookings,
                    SUM(CASE
                        WHEN b.status IN ('confirmed', 'checked_in', 'completed')
                        THEN $nonNegativeNights * $roomCountExpression
                        ELSE 0
                    END) AS total_nights,
                    SUM(CASE WHEN b.status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
                    SUM(CASE WHEN b.status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed_count,
                    SUM(CASE WHEN b.status = 'checked_in' THEN 1 ELSE 0 END) AS checked_in_count,
                    SUM(CASE WHEN b.status = 'completed' THEN 1 ELSE 0 END) AS completed_count,
                    SUM(CASE WHEN b.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_count
                FROM bookings b
                WHERE $whereSql";
        
        $r = (array) \Illuminate\Support\Facades\DB::selectOne($sql, $params);
        
        $totalBookings = (int)($r['total_bookings'] ?? 0);
        $totalRevenue = (float)($r['total_revenue'] ?? 0);
        $totalNights = (int)($r['total_nights'] ?? 0);
        $cancelledCount = (int)($r['cancelled_count'] ?? 0);
        
        $avgRevenue = $totalBookings > 0 ? $totalRevenue / $totalBookings : 0;
        $cancelRate = $totalBookings > 0 ? ($cancelledCount / $totalBookings) * 100 : 0;

        return [
            'total_revenue' => $totalRevenue,
            'total_bookings' => $totalBookings,
            'total_nights' => $totalNights,
            'pending_count' => (int)($r['pending_count'] ?? 0),
            'confirmed_count' => (int)($r['confirmed_count'] ?? 0),
            'checked_in_count' => (int)($r['checked_in_count'] ?? 0),
            'completed_count' => (int)($r['completed_count'] ?? 0),
            'cancelled_count' => $cancelledCount,
            'avg_revenue' => $avgRevenue,
            'cancel_rate' => $cancelRate
        ];
    }

    public function getReportChartData(array $filters): array
    {
        list($whereSql, $params) = $this->buildReportConditions($filters);
        $receivedAmount = $this->reportReceivedAmountSql();
        
        $sql = "SELECT DATE(b.check_in) AS date,
                       SUM($receivedAmount) AS revenue,
                       COUNT(*) AS bookings
                FROM bookings b
                WHERE $whereSql
                GROUP BY DATE(b.check_in)
                ORDER BY DATE(b.check_in) ASC";
        
        return \Illuminate\Support\Facades\DB::select($sql, $params);
    }

    public function getReportStatusTrendData(array $filters): array
    {
        [$whereSql, $params] = $this->buildReportConditions($filters);
        $periodExpression = \Illuminate\Support\Facades\DB::getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', b.check_in)"
            : "DATE_FORMAT(b.check_in, '%Y-%m')";

        $sql = "SELECT $periodExpression AS period,
                       SUM(CASE WHEN b.status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed,
                       SUM(CASE WHEN b.status = 'checked_in' THEN 1 ELSE 0 END) AS checked_in,
                       SUM(CASE WHEN b.status = 'completed' THEN 1 ELSE 0 END) AS completed,
                       SUM(CASE WHEN b.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled
                  FROM bookings b
                 WHERE $whereSql
                 GROUP BY period
                 ORDER BY period ASC";

        return \Illuminate\Support\Facades\DB::select($sql, $params);
    }

    public function getReportWeekdayData(array $filters): array
    {
        [$whereSql, $params] = $this->buildReportConditions($filters);
        $weekdayExpression = \Illuminate\Support\Facades\DB::getDriverName() === 'sqlite'
            ? "CAST(strftime('%w', b.check_in) AS INTEGER)"
            : 'DAYOFWEEK(b.check_in) - 1';

        $sql = "SELECT $weekdayExpression AS weekday, COUNT(*) AS bookings
                  FROM bookings b
                 WHERE $whereSql
                 GROUP BY weekday
                 ORDER BY weekday";

        return \Illuminate\Support\Facades\DB::select($sql, $params);
    }

    public function getReportRoomTypeData(array $filters): array
    {
        list($whereSql, $params) = $this->buildReportConditions($filters);
        $sql = "SELECT rt.id, rt.type_name, COUNT(DISTINCT b.id) AS bookings
                  FROM bookings b
                  JOIN booking_rooms br ON br.booking_id = b.id
                  JOIN rooms r ON r.id = br.room_id
                  JOIN room_types rt ON rt.id = r.room_type_id
                 WHERE $whereSql
                 GROUP BY rt.id, rt.type_name
                 ORDER BY bookings DESC, rt.type_name ASC";

        return \Illuminate\Support\Facades\DB::select($sql, $params);
    }

    public function getFilteredBookings(array $filters): array
    {
        list($whereSql, $params) = $this->buildReportConditions($filters);
        $receivedAmount = $this->reportReceivedAmountSql();
        
        $groupRooms = \Illuminate\Support\Facades\DB::getDriverName() === 'sqlite'
            ? "GROUP_CONCAT(r.room_number, ', ')"
            : "GROUP_CONCAT(r.room_number ORDER BY r.room_number SEPARATOR ', ')";
        $groupTypes = \Illuminate\Support\Facades\DB::getDriverName() === 'sqlite'
            ? "GROUP_CONCAT(rt.type_name, ', ')"
            : "GROUP_CONCAT(rt.type_name SEPARATOR ', ')";
        $groupTypeIds = \Illuminate\Support\Facades\DB::getDriverName() === 'sqlite'
            ? "GROUP_CONCAT(DISTINCT rt.id)"
            : "GROUP_CONCAT(DISTINCT rt.id ORDER BY rt.id SEPARATOR ',')";

        $sql = "SELECT b.*, $receivedAmount AS received_amount,
                       (SELECT $groupRooms
                          FROM booking_rooms br2 
                          JOIN rooms r ON br2.room_id = r.id 
                         WHERE br2.booking_id = b.id) AS room_number,
                       (SELECT $groupTypes
                          FROM booking_rooms br3 
                          JOIN rooms r2 ON br3.room_id = r2.id 
                          JOIN room_types rt ON r2.room_type_id = rt.id 
                         WHERE br3.booking_id = b.id) AS type_name,
                       (SELECT $groupTypeIds
                          FROM booking_rooms br4
                          JOIN rooms r3 ON br4.room_id = r3.id
                          JOIN room_types rt ON r3.room_type_id = rt.id
                         WHERE br4.booking_id = b.id) AS room_type_ids
                  FROM bookings b
                 WHERE $whereSql
                 ORDER BY b.check_in DESC";
                 
        return \Illuminate\Support\Facades\DB::select($sql, $params);
    }

    public function paginateFilteredBookings(array $filters, int $perPage = 25)
    {
        $isSqlite = \Illuminate\Support\Facades\DB::getDriverName() === 'sqlite';
        $groupRooms = $isSqlite ? "GROUP_CONCAT(r.room_number, ', ')" : "GROUP_CONCAT(r.room_number ORDER BY r.room_number SEPARATOR ', ')";
        $groupTypes = $isSqlite ? "GROUP_CONCAT(rt.type_name, ', ')" : "GROUP_CONCAT(rt.type_name SEPARATOR ', ')";
        $groupTypeIds = $isSqlite ? 'GROUP_CONCAT(DISTINCT rt.id)' : "GROUP_CONCAT(DISTINCT rt.id ORDER BY rt.id SEPARATOR ',')";

        $query = self::query()->from('bookings as b')
            ->select('b.*')
            ->selectRaw($this->reportReceivedAmountSql().' AS received_amount')
            ->selectSub(function ($rooms) use ($groupRooms): void {
                $rooms->from('booking_rooms as br')->join('rooms as r', 'r.id', '=', 'br.room_id')
                    ->whereColumn('br.booking_id', 'b.id')->selectRaw($groupRooms);
            }, 'room_number')
            ->selectSub(function ($types) use ($groupTypes): void {
                $types->from('booking_rooms as br')->join('rooms as r', 'r.id', '=', 'br.room_id')
                    ->join('room_types as rt', 'rt.id', '=', 'r.room_type_id')
                    ->whereColumn('br.booking_id', 'b.id')->selectRaw($groupTypes);
            }, 'type_name')
            ->selectSub(function ($types) use ($groupTypeIds): void {
                $types->from('booking_rooms as br')->join('rooms as r', 'r.id', '=', 'br.room_id')
                    ->join('room_types as rt', 'rt.id', '=', 'r.room_type_id')
                    ->whereColumn('br.booking_id', 'b.id')->selectRaw($groupTypeIds);
            }, 'room_type_ids');

        $query->when($filters['start_date'] ?? null, fn ($q, $date) => $q->whereDate('b.check_in', '>=', $date))
            ->when($filters['end_date'] ?? null, fn ($q, $date) => $q->whereDate('b.check_in', '<=', $date))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('b.status', $status))
            ->when($filters['room_type_id'] ?? null, function ($q, $roomTypeId): void {
                $q->whereExists(function ($rooms) use ($roomTypeId): void {
                    $rooms->selectRaw('1')->from('booking_rooms as filter_br')
                        ->join('rooms as filter_rooms', 'filter_rooms.id', '=', 'filter_br.room_id')
                        ->whereColumn('filter_br.booking_id', 'b.id')
                        ->where('filter_rooms.room_type_id', (int) $roomTypeId);
                });
            });

        return $query->orderByDesc('b.check_in')->orderByDesc('b.id')->paginate($perPage)->withQueryString();
    }
}
