<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\PaymentLog;
use App\Models\Room;
use App\Services\Payment\VietQRService;
use App\Services\Payment\MoMoService;
use App\Services\Payment\ZaloPayService;
use App\Services\Payment\VNPayService;
use App\Services\ExpirePendingBookingHolds;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelHigh;
use Endroid\QrCode\Color\Color;

class PaymentController extends Controller
{
    public function __construct(
        protected VietQRService  $vietqr,
        protected MoMoService    $momo,
        protected ZaloPayService $zalopay,
        protected VNPayService   $vnpay,
    ) {}

    /**
     * Hiển thị trang thanh toán theo phương thức đã chọn.
     */
    public function updateMethod(Request $request, int $bookingId)
    {
        $booking = Booking::findOrFail($bookingId);
        $this->authorizeCustomerBooking($booking);
        $this->assertDepositPayable($booking);

        if ($booking->isPaid()) {
            return redirect()->route('payment.success', $bookingId);
        }

        $request->validate([
            'payment_method' => 'required|in:vietqr,momo,zalopay,vnpay',
        ]);

        $booking->update(['payment_method' => $request->payment_method]);

        return redirect()->route('payment.show', $bookingId);
    }
    public function form(int $bookingId)
    {
        $booking = Booking::with('rooms.roomType')->findOrFail($bookingId);
        $this->authorizeCustomerBooking($booking);
        $this->assertDepositPayable($booking);

        if ($booking->isPaid()) {
            return redirect()->route('payment.success', $bookingId);
        }

        return view('payment.form', compact('booking'));
    }

    public function preview(int $bookingId)
    {
        abort_unless(app()->environment(['local', 'testing']), 404);

        $booking = Booking::with('rooms.roomType')->findOrFail($bookingId);
        $this->authorizeCustomerBooking($booking);

        return view('payment.form', [
            'booking' => $booking,
            'isPreview' => true,
        ]);
    }

    public function show(int $bookingId)
    {
        $booking = Booking::with('rooms.roomType')->findOrFail($bookingId);
        $this->authorizeCustomerBooking($booking);
        $this->assertDepositPayable($booking);

        if ($booking->isPaid()) {
            return redirect()->route('payment.success', $bookingId);
        }

        // Kiểm tra phòng có còn available không
        $bookedRoomIds = Booking::reservedRoomIds($booking->check_in->toDateString(), $booking->check_out->toDateString(), $bookingId);

        $conflictRoom = $booking->rooms->first(fn($r) => $bookedRoomIds->contains($r->id));

        if ($conflictRoom) {
            // Hủy booking này vì phòng đã bị người khác đặt
            $booking->update([
                'status'              => 'cancelled',
                'cancelled_at'        => now(),
                'cancellation_reason' => 'Phòng đã được đặt bởi khách khác.',
                'refund_status'       => 'none',
            ]);

            return redirect()->route('booking.mine')
                ->with('error', 'Rất tiếc, phòng ' . $conflictRoom->room_number . ' đã được đặt bởi khách khác. Đặt phòng của bạn đã bị hủy tự động.');
        }

        return match ($booking->payment_method) {
            'vietqr'  => $this->showVietQR($booking),
            'momo'    => $this->redirectMomo($booking),
            'zalopay' => $this->redirectZalopay($booking),
            'vnpay'   => $this->redirectVnpay($booking),
            default   => redirect()->route('payment.form', $booking->id)
                ->with('error', 'Rosaliza Hotel chỉ nhận đặt cọc trực tuyến (50% giá trị đơn phòng). Vui lòng chọn cổng thanh toán trực tuyến.'),
        };
    }

    private function lateCheckoutFee(Booking $booking): float
    {
        $deadline = $booking->scheduledCheckoutAt()->addHour();
        if ($booking->waive_late_fee || now('Asia/Ho_Chi_Minh')->lte($deadline)) return 0;

        $inHouseRooms = $booking->rooms->whereIn('status', [Room::STATUS_OCCUPIED, Room::STATUS_OVERDUE]);
        $billableRooms = $inHouseRooms->isNotEmpty() ? $inHouseRooms : $booking->rooms;

        return round($billableRooms->sum(fn ($room) => (float) ($room->roomType->price ?? 0)) * .5);
    }

    // ── VietQR ────────────────────────────────────────────
    private function showVietQR(Booking $booking)
    {
        $createdAt = $booking->created_at ?? ($booking->booking_date ? \Carbon\Carbon::parse($booking->booking_date) : null);
        if ($createdAt && $createdAt->lte(now()->subMinutes(30))) {
            app(ExpirePendingBookingHolds::class)->expireIfDue($booking);
            $booking->refresh();
            if ($booking->status === 'cancelled') {
                return redirect()->route('payment.error', $booking->id)
                    ->with('error', 'Phiên giữ chỗ thanh toán VietQR đã quá thời hạn tối đa 30 phút.');
            }
        }
        $booking->touch();
        $qrData = $this->vietqr->generateQR($booking);
        return view('payment.vietqr', compact('booking', 'qrData'));
    }

    /**
     * AJAX polling — frontend gọi mỗi 5 giây để check trạng thái.
     * Khi paid → trả về redirect URL → frontend tự chuyển trang.
     */
    public function checkStatus(int $bookingId): JsonResponse
    {
        $booking = Booking::findOrFail($bookingId);
        $this->authorizeCustomerBooking($booking);

        if (app(ExpirePendingBookingHolds::class)->expireIfDue($booking)) {
            return response()->json(['status' => 'expired'], 410);
        }
        $booking->refresh();

        if ($booking->status === 'cancelled') {
            return response()->json(['status' => 'expired'], 410);
        }

        if ($booking->isPaid()) {
            return response()->json([
                'status'       => 'paid',
                'redirect_url' => route('payment.success', $bookingId),
            ]);
        }

        // Polling SePay/MB Bank API để check giao dịch mới
        $transaction = $this->vietqr->checkTransaction($booking);

        if ($transaction) {
            if ($this->confirmPayment($booking, 'vietqr', (string) $transaction['id'], $transaction)) {
                return response()->json([
                    'status'       => 'paid',
                    'redirect_url' => route('payment.success', $bookingId),
                ]);
            }

            return response()->json(['status' => 'expired'], 409);
        }

        return response()->json(['status' => 'pending']);
    }

    public function keepVietQrAlive(Request $request, int $bookingId): JsonResponse
    {
        $booking = Booking::with('rooms')->findOrFail($bookingId);
        $this->authorizeCustomerBooking($booking);
        if (app(ExpirePendingBookingHolds::class)->expireIfDue($booking)) {
            return response()->json(['status' => 'expired'], 410);
        }

        $result = \DB::transaction(function () use ($bookingId): array {
            $locked = Booking::with('rooms')->lockForUpdate()->findOrFail($bookingId);
            if ($locked->isPaid()) {
                return ['status' => 'paid'];
            }
            if ($locked->status !== 'pending' || $locked->payment_status !== 'pending' || $locked->payment_method !== 'vietqr') {
                return ['status' => 'expired'];
            }
            $createdColumn = $locked->getCreatedAtColumn();
            $createdAt = $createdColumn && $locked->getAttribute($createdColumn)
                ? \Carbon\Carbon::parse($locked->getAttribute($createdColumn))
                : null;
            if ($createdAt && $createdAt->lte(now()->subMinutes(30))) {
                $locked->update([
                    'status' => 'cancelled',
                    'payment_status' => 'failed',
                    'cancelled_at' => now(),
                    'cancellation_reason' => 'Đã vượt quá thời gian giữ mã thanh toán tối đa.',
                    'refund_status' => 'none',
                ]);
                PaymentLog::where('booking_id', $locked->id)->where('purpose', 'deposit')->where('status', 'pending')->update(['status' => 'failed']);
                return ['status' => 'expired'];
            }

            $roomIds = $locked->rooms->pluck('id');
            Room::whereIn('id', $roomIds)->orderBy('id')->lockForUpdate()->get();
            if (Booking::reservedRoomIds(
                $locked->check_in->toDateString(),
                $locked->check_out->toDateString(),
                $locked->id
            )->intersect($roomIds)->isNotEmpty()) {
                $locked->update([
                    'status' => 'cancelled',
                    'payment_status' => 'failed',
                    'cancelled_at' => now(),
                    'cancellation_reason' => 'Phòng không còn khả dụng khi gia hạn thời gian thanh toán.',
                    'refund_status' => 'none',
                ]);
                PaymentLog::where('booking_id', $locked->id)->where('purpose', 'deposit')->where('status', 'pending')->update(['status' => 'failed']);
                return ['status' => 'expired'];
            }

            $locked->touch();
            $log = PaymentLog::where('booking_id', $locked->id)
                ->where('gateway', 'vietqr')->where('purpose', 'deposit')->where('status', 'pending')
                ->where('reference_code', 'like', 'KS%')->latest()->lockForUpdate()->first();
            $log?->touch();

            return ['status' => 'pending'];
        });

        if ($result['status'] === 'paid') {
            return response()->json(['status' => 'paid', 'redirect_url' => route('payment.success', $bookingId)]);
        }
        if ($result['status'] !== 'pending') {
            return response()->json(['status' => 'expired'], 410);
        }

        $booking->refresh();
        $qrData = $this->vietqr->generateQR($booking);

        return response()->json(['status' => 'pending', 'qr' => $qrData]);
    }

    public function cancelPendingPayment(Request $request, int $bookingId): JsonResponse
    {
        $booking = Booking::findOrFail($bookingId);
        $this->authorizeCustomerBooking($booking);

        $result = \DB::transaction(function () use ($bookingId): string {
            $locked = Booking::with('rooms')->lockForUpdate()->findOrFail($bookingId);
            if ($locked->isPaid() || in_array($locked->status, ['confirmed', 'checked_in', 'completed'], true)) {
                return 'paid';
            }
            if ($locked->status === 'cancelled') {
                return 'cancelled';
            }
            if ($locked->status !== 'pending' || $locked->payment_status !== 'pending' || $locked->payment_method !== 'vietqr') {
                return 'unchanged';
            }

            Room::whereIn('id', $locked->rooms->pluck('id'))->orderBy('id')->lockForUpdate()->get();

            $locked->update([
                'status' => 'cancelled',
                'payment_status' => 'failed',
                'cancelled_at' => now(),
                'cancellation_reason' => 'Khách rời màn hình thanh toán.',
                'refund_status' => 'none',
            ]);
            PaymentLog::where('booking_id', $locked->id)
                ->where('purpose', 'deposit')->where('status', 'pending')
                ->update(['status' => 'failed']);

            return 'cancelled';
        });

        if ($result === 'paid') {
            return response()->json(['status' => 'paid', 'redirect_url' => route('payment.success', $bookingId)]);
        }

        return response()->json(['status' => $result]);
    }

    // ── MoMo Webhook ──────────────────────────────────────
    public function webhookMomo(Request $request): JsonResponse
    {
        $data = $request->all();

        if (!$this->momo->verifySignature($data)) {
            return response()->json(['message' => 'Invalid signature'], 400);
        }

        $orderParts = explode('_', (string) ($data['orderId'] ?? '0'));
        $bookingId = (int) ($orderParts[0] ?? 0);
        $purpose = ($orderParts[1] ?? 'deposit') === 'checkout' ? 'checkout' : 'deposit';
        $booking   = Booking::find($bookingId);

        if (!$booking || ($purpose === 'deposit' && $booking->isPaid())) {
            return response()->json(['message' => 'OK']);
        }

        $expected = $purpose === 'checkout' ? $this->checkoutAmount($booking) : (float) $booking->deposit_amount;
        if (($data['resultCode'] ?? -1) === 0 && $this->amountMatches($expected, $data['amount'] ?? null)) {
            $confirmed = $purpose === 'checkout'
                ? $this->confirmCheckoutPayment($booking, 'momo', (string) $data['transId'], (float) $data['amount'], $data)
                : $this->confirmPayment($booking, 'momo', (string) $data['transId'], $data);
            if (!$confirmed) {
                $this->recordRejectedPayment($booking, 'momo', (string) $data['transId'], $expected, $purpose, $data);
                return response()->json(['message' => 'Payment state conflict'], 409);
            }
        } else {
            PaymentLog::create([
                'booking_id'   => $booking->id,
                'gateway'      => 'momo',
                'transaction_id'=> $data['transId'] ?? null,
                'amount'       => $expected,
                'purpose'      => $purpose,
                'status'       => 'failed',
                'raw_response' => $this->paymentEvidence($data),
            ]);
        }

        return response()->json(['message' => 'OK']);
    }

    // ── ZaloPay Webhook ───────────────────────────────────
    public function webhookZalopay(Request $request): JsonResponse
    {
        $data = $request->all();

        if (!$this->zalopay->verifyCallback($data)) {
            return response()->json(['return_code' => -1, 'return_message' => 'Invalid MAC']);
        }

        $callbackData = json_decode($data['data'] ?? '{}', true) ?: [];
        $embedData = json_decode($callbackData['embed_data'] ?? '{}', true) ?: [];
        $bookingId = $embedData['booking_id'] ?? null;
        $purpose = ($embedData['purpose'] ?? 'deposit') === 'checkout' ? 'checkout' : 'deposit';
        $booking   = Booking::find($bookingId);

        if (!$booking || ($purpose === 'deposit' && $booking->isPaid())) {
            return response()->json(['return_code' => 1, 'return_message' => 'OK']);
        }

        $expected = $purpose === 'checkout' ? $this->checkoutAmount($booking) : (float) $booking->deposit_amount;
        if ($this->amountMatches($expected, $callbackData['amount'] ?? null)) {
            $confirmed = $purpose === 'checkout'
                ? $this->confirmCheckoutPayment($booking, 'zalopay', (string) ($callbackData['zp_trans_id'] ?? ''), (float) $callbackData['amount'], $callbackData)
                : $this->confirmPayment($booking, 'zalopay', (string) ($callbackData['zp_trans_id'] ?? ''), $callbackData);
            if (!$confirmed) {
                $this->recordRejectedPayment($booking, 'zalopay', (string) ($callbackData['zp_trans_id'] ?? ''), $expected, $purpose, $callbackData);
                return response()->json(['return_code' => -1, 'return_message' => 'Payment state conflict']);
            }
        } else {
            return response()->json(['return_code' => -1, 'return_message' => 'Invalid amount']);
        }

        return response()->json(['return_code' => 1, 'return_message' => 'OK']);
    }

    // ── VNPay Webhook (IPN) ───────────────────────────────
    public function webhookVnpay(Request $request): JsonResponse
    {
        $data = $request->all();

        if (!$this->vnpay->verifySecureHash($data)) {
            return response()->json(['RspCode' => '97', 'Message' => 'Invalid signature']);
        }

        $txnParts = explode('_', (string) ($data['vnp_TxnRef'] ?? ''));
        $bookingId = (int) ($txnParts[0] ?? 0);
        $purpose = ($txnParts[1] ?? 'deposit') === 'checkout' ? 'checkout' : 'deposit';
        $booking   = Booking::find($bookingId);

        if (!$booking) {
            return response()->json(['RspCode' => '01', 'Message' => 'Order not found']);
        }

        if ($purpose === 'deposit' && $booking->isPaid()) {
            return response()->json(['RspCode' => '02', 'Message' => 'Already updated']);
        }

        $amount = isset($data['vnp_Amount']) ? ((float) $data['vnp_Amount'] / 100) : null;
        $expected = $purpose === 'checkout' ? $this->checkoutAmount($booking) : (float) $booking->deposit_amount;
        if (($data['vnp_ResponseCode'] ?? '') === '00' && $this->amountMatches($expected, $amount)) {
            $confirmed = $purpose === 'checkout'
                ? $this->confirmCheckoutPayment($booking, 'vnpay', (string) $data['vnp_TransactionNo'], (float) $amount, $data)
                : $this->confirmPayment($booking, 'vnpay', (string) $data['vnp_TransactionNo'], $data);
            if (!$confirmed) {
                $this->recordRejectedPayment($booking, 'vnpay', (string) $data['vnp_TransactionNo'], $expected, $purpose, $data);
                return response()->json(['RspCode' => '99', 'Message' => 'Payment state conflict']);
            }
        } else {
            return response()->json(['RspCode' => '04', 'Message' => 'Invalid amount or status']);
        }

        return response()->json(['RspCode' => '00', 'Message' => 'Confirm success']);
    }

    /**
     * VNPay redirect người dùng về sau khi thanh toán.
     */
    public function vnpayReturn(Request $request)
    {
        $data = $request->all();
        $txnParts = explode('_', (string) ($data['vnp_TxnRef'] ?? '0'));
        $bookingId = (int) ($txnParts[0] ?? 0);
        $purpose = ($txnParts[1] ?? 'deposit') === 'checkout' ? 'checkout' : 'deposit';

        if (!$this->vnpay->verifySecureHash($data)) {
            if ($bookingId <= 0) {
                return redirect()->route('home')->with('error', 'Chữ ký giao dịch thanh toán không hợp lệ.');
            }

            return redirect()->route('payment.error', $bookingId);
        }

        if ($bookingId <= 0) {
            return redirect()->route('home')->with('error', 'Không xác định được mã đặt phòng từ cổng thanh toán.');
        }

        if (($data['vnp_ResponseCode'] ?? '') === '00' && ($data['vnp_TransactionStatus'] ?? '00') === '00') {
            $booking = Booking::find($bookingId);
            $amount = isset($data['vnp_Amount']) ? ((float) $data['vnp_Amount'] / 100) : null;
            $transNo = trim((string) ($data['vnp_TransactionNo'] ?? $data['vnp_TxnRef'] ?? ''));

            if ($booking && $transNo !== '' && $amount !== null) {
                if ($purpose === 'checkout') {
                    if ($booking->status !== 'completed') {
                        $this->confirmCheckoutPayment($booking, 'vnpay', $transNo, (float) $amount, $data);
                    }
                    $booking->refresh();

                    return $this->checkoutReturnRedirect($booking, $request);
                }

                if (! $booking->isPaid() && $this->amountMatches((float) $booking->deposit_amount, $amount)) {
                    $confirmed = $this->confirmPayment($booking, 'vnpay', $transNo, $data);
                    if (! $confirmed) {
                        $this->recordRejectedPayment($booking, 'vnpay', $transNo, (float) $amount, $data);
                    }
                }
                $booking->refresh();
                if ($booking->isPaid()) {
                    return redirect()->route('payment.success', $bookingId);
                }
            }

            return redirect()->route('payment.error', $bookingId);
        }

        return redirect()->route('payment.error', $bookingId);
    }

    // ── Success / Error pages ─────────────────────────────
    public function success(int $bookingId)
    {
        $booking = Booking::with('rooms.roomType')->findOrFail($bookingId);
        $this->authorizeCustomerBooking($booking);
        abort_unless($booking->isPaid() && in_array($booking->status, ['confirmed', 'checked_in', 'completed'], true), 409, 'Thanh toán chưa được xác nhận.');

        $tokens = app(\App\Services\CheckInTokenService::class);
        $checkin_token = $tokens->canDisplayQr($booking)
            ? $tokens->qrPayload($booking)
            : null;
        $qr_base64 = '';
        if ($checkin_token) {
            try {
                $pngBytes = \App\Support\PurePhpQrPng::generate($checkin_token, 300, 10);
                if ($pngBytes !== '') {
                    $qr_base64 = base64_encode($pngBytes);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Không thể sinh mã QR base64 cho booking #{$bookingId}: " . $e->getMessage());
            }
        }

        return view('payment.success', compact('booking', 'checkin_token', 'qr_base64'));
    }

    public function error(int $bookingId)
    {
        $booking = Booking::findOrFail($bookingId);
        $this->authorizeCustomerBooking($booking);
        return view('payment.error', compact('booking'));
    }

    private function authorizeCustomerBooking(Booking $booking): void
    {
        abort_unless(Auth::check() && (int) $booking->user_id === (int) Auth::id(), 403);
    }

    // ── Redirect helpers ──────────────────────────────────
    private function redirectMomo(Booking $booking)
    {
        $payUrl = $this->momo->createPaymentUrl($booking);
        return redirect()->away($payUrl);
    }

    private function redirectZalopay(Booking $booking)
    {
        $payUrl = $this->zalopay->createPaymentUrl($booking);
        return redirect()->away($payUrl);
    }

    private function redirectVnpay(Booking $booking)
    {
        $payUrl = $this->vnpay->createPaymentUrl($booking);
        return redirect()->away($payUrl);
    }

    // ── Core: xác nhận thanh toán thành công ─────────────
    private function confirmPayment(Booking $booking, string $gateway, string $transactionId, array $rawData): bool
    {
        if ($transactionId === '') return false;
        app(ExpirePendingBookingHolds::class)->expireIfDue($booking);

        $lock = Cache::lock('payment:'.$gateway.':'.$transactionId, 15);
        if (!$lock->get()) return false;

        try {
            $confirmed = false;
            \DB::transaction(function () use ($booking, $gateway, $transactionId, $rawData, &$confirmed) {
            $booking = Booking::lockForUpdate()->find($booking->id);
            if (!$booking) return;
            $existing = PaymentLog::where('gateway', $gateway)->where('transaction_id', $transactionId)->lockForUpdate()->first();
            if ($existing) {
                $confirmed = $existing->status === 'success'
                    && (int) $existing->booking_id === (int) $booking->id
                    && $this->amountMatches((float) $booking->deposit_amount, $existing->amount);
                return;
            }
            if ($booking->isPaid() || !in_array($booking->status, ['pending', 'confirmed'], true)) return;
            if ($booking->status === 'pending' && $booking->paymentHoldExpired()) return;

            $roomIds = $booking->rooms()->orderBy('rooms.id')->pluck('rooms.id');
            Room::whereIn('id', $roomIds)->orderBy('id')->lockForUpdate()->get();
            if (Booking::reservedRoomIds(
                $booking->check_in->toDateString(),
                $booking->check_out->toDateString(),
                $booking->id
            )->intersect($roomIds)->isNotEmpty()) return;

            $log = PaymentLog::where('booking_id', $booking->id)
                ->where('gateway', $gateway)
                ->where('status', 'pending')
                ->whereNull('transaction_id')
                ->latest()
                ->lockForUpdate()
                ->first() ?? new PaymentLog(['booking_id' => $booking->id, 'gateway' => $gateway]);
            $log->fill([
                'booking_id'     => $booking->id,
                'gateway'        => $gateway,
                'transaction_id' => $transactionId,
                'amount'         => $booking->deposit_amount,
                'purpose'        => 'deposit',
                'status'         => 'success',
                'raw_response'   => $this->paymentEvidence($rawData),
            ])->save();

            $booking->update([
                'payment_status' => 'paid',
                'status'         => 'confirmed',
                'deposit_amount' => round((float) $booking->total_price / 2),
            ]);

            $confirmed = true;
            });

            if ($confirmed) {
                try {
                    $freshBooking = Booking::with(['rooms.roomType', 'user'])->find($booking->id) ?? $booking;
                    $this->sendPaymentConfirmationEmail($freshBooking, $gateway, $transactionId);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Payment receipt delivery failed', [
                        'booking_id' => $booking->id,
                        'exception' => get_class($e),
                        'message' => $e->getMessage(),
                    ]);
                }
            }

            return $confirmed;
        } finally {
            $lock->release();
        }
    }

    private function assertDepositPayable(Booking $booking): void
    {
        app(ExpirePendingBookingHolds::class)->expireIfDue($booking);
        $booking->refresh();
        if (!in_array($booking->status, ['pending', 'confirmed'], true)
            || ($booking->status === 'pending' && $booking->paymentHoldExpired())) {
            $message = 'Đặt phòng đã kết thúc, bị hủy hoặc hết thời gian giữ phòng. Vui lòng kiểm tra lịch sử đặt phòng.';
            if (request()->expectsJson()) {
                abort(409, $message);
            }

            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                redirect()->route('booking.mine')->with('error', $message)
            );
        }
    }

    private function confirmCheckoutPayment(Booking $booking, string $gateway, string $transactionId, float $amount, array $rawData): bool
    {
        if ($transactionId === '') return false;
        $lock = Cache::lock('payment:'.$gateway.':'.$transactionId, 15);
        if (!$lock->get()) return false;

        try {
            return \DB::transaction(function () use ($booking, $gateway, $transactionId, $amount, $rawData) {
                $booking = Booking::with('rooms.roomType')->lockForUpdate()->find($booking->id);
                if (!$booking) return false;
                $existing = PaymentLog::where('gateway', $gateway)->where('transaction_id', $transactionId)->lockForUpdate()->first();
                if ($existing) {
                    return $existing->status === 'success'
                        && (int) $existing->booking_id === (int) $booking->id
                        && $this->amountMatches($amount, $existing->amount);
                }
                if ($booking->status !== 'checked_in') return false;

                $roomIds = $booking->rooms->pluck('id');
                Room::whereIn('id', $roomIds)->orderBy('id')->lockForUpdate()->get();

                $pendingLog = PaymentLog::where('booking_id', $booking->id)
                    ->where('gateway', $gateway)->where('purpose', 'checkout')
                    ->where('status', 'pending')->whereNull('transaction_id')
                    ->latest()->lockForUpdate()->first();

                $lateFee = $this->lateCheckoutFee($booking);
                $booking->late_checkout_fee = $lateFee;
                $expected = $booking->outstandingAmount();

                if (! $this->amountMatches($expected, $amount)) {
                    $baseOutstanding = max(0, round((float) $booking->total_price - $booking->successfulPaymentAmount(), 2));
                    $honorsInitiatedCheckout = $pendingLog
                        && $pendingLog->created_at
                        && $pendingLog->created_at->gte(now()->subMinutes(15))
                        && $this->amountMatches((float) $pendingLog->amount, $amount)
                        && $amount + 0.01 >= $baseOutstanding;

                    if (! $honorsInitiatedCheckout) {
                        return false;
                    }

                    $lateFee = max(0, round($amount - $baseOutstanding, 2));
                    $booking->late_checkout_fee = $lateFee;
                }

                $log = $pendingLog ?? new PaymentLog(['booking_id' => $booking->id, 'gateway' => $gateway]);
                $log->fill([
                    'transaction_id' => $transactionId,
                    'amount' => $amount,
                    'purpose' => 'checkout',
                    'status' => 'success',
                    'raw_response' => $this->paymentEvidence($rawData),
                ])->save();

                $booking->update([
                    'status' => 'completed',
                    'actual_check_out' => now(),
                    'payment_status' => 'paid',
                    'payment_method' => $gateway,
                    'late_checkout_fee' => $lateFee,
                ]);
                Room::whereIn('id', $roomIds)
                    ->whereIn('status', [Room::STATUS_OCCUPIED, Room::STATUS_OVERDUE])
                    ->update([
                        'status' => Room::STATUS_CLEANING,
                        'needs_cleaning' => true,
                        'cleaning_requested_at' => now(),
                    ]);
                return true;
            });
        } finally {
            $lock->release();
        }
    }

    private function amountMatches(float $expected, mixed $amount): bool
    {
        return is_numeric($amount) && abs((float) $amount - $expected) < 0.01;
    }

    private function paymentEvidence(array $payload): array
    {
        return array_intersect_key($payload, array_flip([
            'id', 'transId', 'zp_trans_id', 'vnp_TransactionNo',
            'resultCode', 'return_code', 'vnp_ResponseCode', 'amount', 'vnp_Amount',
        ]));
    }

    private function recordRejectedPayment(Booking $booking, string $gateway, string $transactionId, float $amount, string $purpose, array $payload): void
    {
        if ($transactionId === '' || PaymentLog::where('gateway', $gateway)->where('transaction_id', $transactionId)->exists()) {
            return;
        }

        PaymentLog::create([
            'booking_id' => $booking->id,
            'gateway' => $gateway,
            'transaction_id' => $transactionId,
            'amount' => $amount,
            'purpose' => $purpose,
            'status' => 'failed',
            'raw_response' => $this->paymentEvidence($payload) + ['reason' => 'state_conflict'],
        ]);
    }

    private function amountMatchesDeposit(Booking $booking, mixed $amount): bool
    {
        return $this->amountMatches((float) $booking->deposit_amount, $amount);
    }

    private function checkoutAmount(Booking $booking): float
    {
        $booking->loadMissing('rooms.roomType');
        $booking->late_checkout_fee = $this->lateCheckoutFee($booking);
        return $booking->outstandingAmount();
    }

    private function sendPaymentConfirmationEmail(Booking $booking, string $method, string $transId): void
    {
        try {
            $booking->loadMissing(['rooms.roomType', 'user']);
            $to = trim((string) ($booking->customer_email ?: $booking->user?->email ?: ''));
            if ($to === '') {
                return;
            }

            $name    = trim((string) ($booking->customer_name ?: $booking->user?->fullname ?: 'Quý khách'));
            $hotel   = config('app.name', 'Rosaliza Hotel');
            $subject = "Xác nhận đặt phòng & Mã nhận phòng QR - #{$booking->id} | {$hotel}";
            $rooms   = $booking->rooms;

            $qrBytes   = $this->generateQrCodeBytes($booking);
            $logoBytes = '';
            $viewData  = $this->buildPaymentEmailData($booking, $rooms, $method, $transId, $hotel, $qrBytes !== '', $logoBytes !== '');

            \Illuminate\Support\Facades\Mail::to($to, $name)
                ->send(new \App\Mail\BookingConfirmedMail($viewData, $subject, $qrBytes, $logoBytes));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Payment receipt delivery failed', [
                'booking_id' => $booking->id,
                'exception' => get_class($e),
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function generateQrCodeBytes(Booking $booking): string
    {
        try {
            $qrData = app(\App\Services\CheckInTokenService::class)->qrPayload($booking);

            return \App\Support\PurePhpQrPng::generate($qrData, 300, 10);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('QR generation fallback failed', [
                'booking_id' => $booking->id,
                'message' => $e->getMessage(),
            ]);

            return '';
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPaymentEmailData(Booking $b, $rooms, string $method, string $transId, string $hotel, bool $hasQr = false, bool $hasLogo = false): array
    {
        $paid = $b->successfulPaymentAmount();
        $depositPrice = $paid > 0
            ? $paid
            : ((float) $b->deposit_amount > 0 ? (float) $b->deposit_amount : round((float) $b->total_price / 2));
        $remainingPrice = max(0, round((float) $b->total_price - $depositPrice));
        $totalFormatted = number_format((float) $b->total_price, 0, ',', '.').' ₫';
        $depositFormatted = number_format($depositPrice, 0, ',', '.').' ₫';
        $remainingFormatted = number_format($remainingPrice, 0, ',', '.').' ₫';

        $checkInFormatted = ! empty($b->check_in) ? \Carbon\Carbon::parse($b->check_in)->format('d/m/Y') : '-';
        $checkOutFormatted = ! empty($b->check_out) ? \Carbon\Carbon::parse($b->check_out)->format('d/m/Y') : '-';
        $nights = (! empty($b->check_in) && ! empty($b->check_out))
            ? max(1, (int) \Carbon\Carbon::parse($b->check_in)->diffInDays(\Carbon\Carbon::parse($b->check_out)))
            : 1;

        $supportedMethods = [
            'vietqr'  => 'Chuyển khoản VietQR',
            'momo'    => 'Ví MoMo',
            'zalopay' => 'Ví ZaloPay',
            'vnpay'   => 'Cổng VNPay',
            'cash'    => 'Tại quầy lễ tân',
        ];
        $methodLabel = $supportedMethods[$method] ?? $method;

        $refundDeadlineDays = 3;
        try {
            $refundDeadlineDays = $b->refundDeadlineDays();
        } catch (\Throwable) {
            $refundDeadlineDays = 3;
        }

        return [
            'booking' => $b,
            'rooms' => $rooms,
            'methodLabel' => $methodLabel,
            'transId' => $transId,
            'hotel' => $hotel ?: 'Rosaliza Hotel',
            'hasQr' => $hasQr,
            'hasLogo' => $hasLogo,
            'nights' => $nights,
            'checkInFormatted' => $checkInFormatted,
            'checkOutFormatted' => $checkOutFormatted,
            'totalFormatted' => $totalFormatted,
            'depositFormatted' => $depositFormatted,
            'remainingFormatted' => $remainingFormatted,
            'refundDeadlineDays' => $refundDeadlineDays,
        ];
    }

    private function buildPaymentEmailHtml(Booking $b, $rooms, string $method, string $transId, string $hotel, bool $hasQr = false, bool $hasLogo = false): string
    {
        return view('emails.booking_confirmation', $this->buildPaymentEmailData($b, $rooms, $method, $transId, $hotel, $hasQr, $hasLogo))->render();
    }
    public function staffCheckoutPayment(Request $request, int $bookingId)
    {
        $request->validate(['payment_method'=>'required|in:cash,vietqr,momo,zalopay,vnpay', 'waive_late_fee'=>'sometimes|boolean']);
        $booking = Booking::with('rooms')->findOrFail($bookingId);
        abort_unless($booking->status === 'checked_in', 409, 'Chỉ có thể trả phòng cho booking đang lưu trú.');
        $waive = $request->boolean('waive_late_fee', false);
        $method = $request->input('payment_method');
        // Tiền mặt — xác nhận luôn
        if ($method === 'cash') {
            \DB::transaction(function () use ($booking, $waive) {
                $booking = Booking::with('rooms.roomType')->lockForUpdate()->findOrFail($booking->id);
                abort_unless($booking->status === 'checked_in', 409, 'Booking đã được xử lý.');
                $booking->waive_late_fee = $waive;
                $lateFee = $this->lateCheckoutFee($booking);
                $booking->late_checkout_fee = $lateFee;
                $outstanding = $booking->outstandingAmount();

                if ($outstanding > 0) {
                    PaymentLog::create([
                        'booking_id' => $booking->id,
                        'gateway' => 'cash',
                        'transaction_id' => 'cash-'.$booking->id.'-'.\Illuminate\Support\Str::uuid(),
                        'amount' => $outstanding,
                        'purpose' => 'checkout',
                        'status' => 'success',
                        'raw_response' => ['received_by' => Auth::id()],
                    ]);
                }

                $booking->update([
                    'status'            => 'completed',
                    'actual_check_out'  => now(),
                    'payment_status'    => 'paid',
                    'payment_method'    => 'cash',
                    'late_checkout_fee' => $lateFee,
                ]);
                foreach ($booking->rooms as $room) {
                    if (in_array($room->status, [Room::STATUS_OCCUPIED, Room::STATUS_OVERDUE], true)) {
                        $room->update([
                            'status' => Room::STATUS_CLEANING,
                            'needs_cleaning' => true,
                            'cleaning_requested_at' => now(),
                        ]);
                    }
                }
            });
            return response()->json(['success' => true, 'message' => "Checkout booking #{$booking->id} thành công."]);
        }

        // Cổng thanh toán — chỉ lưu phương thức, CHƯA đổi trạng thái
        // Trạng thái sẽ được cập nhật sau khi thanh toán thực sự thành công
        $booking->update([
            'payment_method' => $method,
            'waive_late_fee' => $waive,
        ]);

        $booking->loadMissing('rooms.roomType');
        $lateFee = $this->lateCheckoutFee($booking);
        $booking->update(['late_checkout_fee' => $lateFee]);
        $amount = (int) round($booking->fresh()->outstandingAmount());
        abort_if($amount <= 0, 409, 'Booking không còn số dư cần thanh toán.');

        $routePrefix = $request->is('admin*') ? 'admin' : 'staff';
        $url = match($method) {
            'momo'    => $this->momo->createPaymentUrl($booking, $amount, 'checkout'),
            'zalopay' => $this->zalopay->createPaymentUrl($booking, $amount, 'checkout'),
            'vnpay'   => $this->vnpay->createPaymentUrl($booking, $amount, 'checkout'),
            'vietqr'  => route($routePrefix . '.bookings.vietqr', $booking->id),
            default   => null,
        };

        if (! $url) {
            return response()->json(['success' => false, 'message' => 'Phương thức không hợp lệ.'], 422);
        }

        if (str_contains($url, '/payment/error/')) {
            return response()->json([
                'success' => false,
                'message' => 'Cổng thanh toán chưa được cấu hình hoặc tạm gián đoạn. Vui lòng chọn VietQR hoặc Tiền mặt.',
            ], 422);
        }

        return response()->json(['success' => true, 'redirect' => $url]);
    }
    public function staffVietQR(int $bookingId)
    {
        $booking  = Booking::with('rooms.roomType')->findOrFail($bookingId);
        abort_unless($booking->status === 'checked_in', 409, 'Chỉ có thể thanh toán trả phòng cho booking đang lưu trú.');
        $lateFee = $this->lateCheckoutFee($booking);
        // Lưu fee vào DB luôn để staffCheckStatus dùng lại
        $booking->update(['late_checkout_fee' => $lateFee]);

        $remaining = (int) round($booking->fresh()->outstandingAmount());
        abort_if($remaining <= 0, 409, 'Booking không còn số dư cần thanh toán.');
        $qrData    = $this->vietqr->generateCheckoutQR($booking, $remaining);
        return view('payment.vietqr_checkout', compact('booking', 'qrData', 'remaining'));
    }

    /**
     * AJAX polling cho staff checkout VietQR — gọi mỗi 5 giây.
     * Khi paid → hoàn tất checkout, đổi trạng thái phòng, trả redirect URL.
     */
    public function staffCheckStatus(int $bookingId): JsonResponse
    {
        $routePrefix = request()->is('admin*') ? 'admin' : 'staff';
        $booking = Booking::with('rooms.roomType')->findOrFail($bookingId);

        if ($booking->status === 'completed' && $booking->payment_status === 'paid') {
            return response()->json([
                'status'       => 'paid',
                'redirect_url' => route($routePrefix . '.bookings.checkout-success', $bookingId),
            ]);
        }

        $transaction = $this->vietqr->checkCheckoutTransaction($booking);

        if ($transaction) {
            $pending = PaymentLog::where('booking_id', $booking->id)->where('gateway', 'vietqr')
                ->where('purpose', 'checkout')->where('status', 'pending')->latest()->first();
            if (! $pending || ! $this->confirmCheckoutPayment($booking, 'vietqr', (string) $transaction['id'], (float) $pending->amount, $transaction)) {
                return response()->json([
                    'status' => 'conflict',
                    'message' => 'Số tiền chuyển khoản chưa khớp với số dư hiện tại. Vui lòng tải lại để cập nhật số dư hoặc kiểm tra tại quầy.',
                ], 409);
            }

            return response()->json([
                'status'       => 'paid',
                'redirect_url' => route($routePrefix . '.bookings.checkout-success', $bookingId),
            ]);
        }

        return response()->json(['status' => 'pending']);
    }

    /**
     * Trang xác nhận checkout thành công (dành cho staff).
     */
    public function checkoutSuccess(int $bookingId)
    {
        $booking = Booking::with('rooms.roomType')->findOrFail($bookingId);
        return view('payment.checkout_success', compact('booking'));
    }
    public function momoReturn(Request $request)
    {
        $data = $request->all();
        $parts = explode('_', (string) $request->input('orderId', '0'));
        $bookingId = (int) ($parts[0] ?? 0);
        $purpose = ($parts[1] ?? 'deposit') === 'checkout' ? 'checkout' : 'deposit';

        if ($bookingId <= 0) {
            return redirect()->route('home');
        }

        $booking = Booking::findOrFail($bookingId);

        if ((string) $request->input('resultCode', '') === '0' && $this->momo->verifySignature($data)) {
            $transId = trim((string) ($data['transId'] ?? ''));
            $amount = isset($data['amount']) ? (float) $data['amount'] : null;
            if ($transId !== '' && $amount !== null) {
                if ($purpose === 'checkout' && $booking->status !== 'completed') {
                    $this->confirmCheckoutPayment($booking, 'momo', $transId, $amount, $data);
                } elseif ($purpose !== 'checkout' && ! $booking->isPaid() && $this->amountMatches((float) $booking->deposit_amount, $amount)) {
                    $this->confirmPayment($booking, 'momo', $transId, $data);
                }
                $booking->refresh();
            }
        }

        if ($purpose === 'checkout') {
            return $this->checkoutReturnRedirect($booking, $request);
        }
        if ($booking->isPaid()) {
            return redirect()->route('payment.success', $bookingId);
        }

        return redirect()->route('payment.error', $bookingId);
    }

    public function zalopayReturn(Request $request)
    {
        $query = $request->query();
        $appTransParts = explode('_', (string) ($query['apptransid'] ?? ''));
        $signedBookingId = (int) ($appTransParts[1] ?? 0);
        $queryBookingId = (int) $request->input('booking_id', 0);
        if ($signedBookingId > 0 && $queryBookingId > 0 && $signedBookingId !== $queryBookingId) {
            return redirect()->route('home')->with('error', 'Thông tin đơn đặt phòng từ cổng thanh toán không khớp.');
        }
        $bookingId = $signedBookingId > 0 ? $signedBookingId : $queryBookingId;
        $signedPurposeTag = $appTransParts[2] ?? '';
        if ($signedPurposeTag === 'co' || $signedPurposeTag === 'dp') {
            $purpose = $signedPurposeTag === 'co' ? 'checkout' : 'deposit';
        } else {
            $purpose = ((string) $request->input('purpose', 'deposit')) === 'checkout' ? 'checkout' : 'deposit';
        }

        if ($bookingId <= 0) {
            return redirect()->route('home');
        }

        $booking = Booking::findOrFail($bookingId);
        if ($signedBookingId > 0 && (string) ($query['status'] ?? '') === '1' && $this->zalopay->verifyRedirectChecksum($query)) {
            $transId = trim((string) ($query['apptransid'] ?? ''));
            $amount = isset($query['amount']) ? (float) $query['amount'] : null;
            if ($transId !== '' && $amount !== null) {
                if ($purpose === 'checkout' && $booking->status !== 'completed') {
                    $this->confirmCheckoutPayment($booking, 'zalopay', $transId, $amount, $query);
                } elseif ($purpose !== 'checkout' && ! $booking->isPaid() && $this->amountMatches((float) $booking->deposit_amount, $amount)) {
                    $this->confirmPayment($booking, 'zalopay', $transId, $query);
                }
                $booking->refresh();
            }
        }

        if ($purpose === 'checkout') {
            return $this->checkoutReturnRedirect($booking, $request);
        }
        if ($booking->isPaid()) {
            return redirect()->route('payment.success', $bookingId);
        }

        return redirect()->route('payment.error', $bookingId);
    }

    private function checkoutReturnRedirect(Booking $booking, Request $request)
    {
        $isAdmin = (bool) (session('admin_user_id') || \Illuminate\Support\Facades\Auth::guard('admin')->check());
        $prefix = $isAdmin ? 'admin' : 'staff';
        $targetRoute = $booking->status === 'completed'
            ? $prefix.'.bookings.checkout-success'
            : $prefix.'.bookings';
        $params = $booking->status === 'completed' ? [$booking->id] : [];

        $portalContext = strtolower(trim((string) ($request->header('X-Portal-Context') ?: config('services.portal.context', ''))));
        if ($portalContext === 'customer') {
            $targetBase = rtrim(trim((string) config("services.portal.{$prefix}_url", '')), '/');
            if ($targetBase !== '' && rtrim($request->getSchemeAndHttpHost(), '/') !== $targetBase) {
                $relativePath = route($targetRoute, $params, false);
                return redirect()->away($targetBase.$relativePath);
            }
        }

        return redirect()->route($targetRoute, $params);
    }
}
