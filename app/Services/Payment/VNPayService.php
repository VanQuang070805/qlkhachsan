<?php

namespace App\Services\Payment;

use App\Models\Booking;

class VNPayService
{
    private string $tmnCode;
    private string $hashSecret;
    private string $url;
    private string $returnUrl;

    public function __construct()
    {
        $this->tmnCode    = trim((string) config('payment.vnpay.tmn_code', ''));
        $this->hashSecret = trim((string) config('payment.vnpay.hash_secret', ''));
        $this->url        = trim((string) (config('payment.vnpay.url') ?: 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html'));
        $this->returnUrl  = route('webhook.vnpay.return');
    }

    public function createPaymentUrl(Booking $booking, ?int $amount = null, string $purpose = 'deposit'): string
    {
        if ($this->tmnCode === '' || $this->hashSecret === '') {
            return route('payment.error', $booking->id);
        }

        $amount = $amount ?? (int) $booking->deposit_amount;
        $now = now('Asia/Ho_Chi_Minh');
        $holdMinutes = $purpose === 'deposit' ? Booking::PAYMENT_HOLD_MINUTES : 15;
        $params = [
            'vnp_Version'    => '2.1.0',
            'vnp_Command'    => 'pay',
            'vnp_TmnCode'    => $this->tmnCode,
            'vnp_Amount'     => (int) round($amount * 100),
            'vnp_CreateDate' => $now->format('YmdHis'),
            'vnp_ExpireDate' => $now->copy()->addMinutes($holdMinutes)->format('YmdHis'),
            'vnp_CurrCode'   => 'VND',
            'vnp_IpAddr'     => request()->ip() ?: '127.0.0.1',
            'vnp_Locale'     => 'vn',
            'vnp_OrderInfo'  => "Thanh toan dat phong {$booking->id}",
            'vnp_OrderType'  => 'other',
            'vnp_ReturnUrl'  => $this->returnUrl,
            'vnp_TxnRef'     => $booking->id . '_' . $purpose . '_' . time(),
        ];

        ksort($params);
        $query     = http_build_query($params, '', '&', PHP_QUERY_RFC1738);
        $signature = hash_hmac('sha512', $query, $this->hashSecret);

        return $this->url . '?' . $query . '&vnp_SecureHash=' . $signature;
    }

    public function verifySecureHash(array $data): bool
    {
        if ($this->hashSecret === '') {
            return false;
        }

        $received = (string) ($data['vnp_SecureHash'] ?? '');
        if ($received === '') {
            return false;
        }

        $filtered = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && str_starts_with($key, 'vnp_') && ! in_array($key, ['vnp_SecureHash', 'vnp_SecureHashType'], true)) {
                $filtered[$key] = $value;
            }
        }

        ksort($filtered);
        $query = http_build_query($filtered, '', '&', PHP_QUERY_RFC1738);

        return hash_equals(hash_hmac('sha512', $query, $this->hashSecret), $received);
    }
}
