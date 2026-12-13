<?php

namespace App\Services\Payment;

use App\Models\Booking;
use Illuminate\Support\Facades\Http;

class ZaloPayService
{
    private string $appId;
    private string $key1;
    private string $key2;
    private string $endpoint;

    public function __construct()
    {
        $this->appId    = trim((string) config('payment.zalopay.app_id', ''));
        $this->key1     = trim((string) config('payment.zalopay.key1', ''));
        $this->key2     = trim((string) config('payment.zalopay.key2', ''));
        $this->endpoint = trim((string) (config('payment.zalopay.endpoint') ?: 'https://sb-openapi.zalopay.vn/v2/create'));
    }

    public function createPaymentUrl(Booking $booking, ?int $amount = null, string $purpose = 'deposit'): string
    {
        if ($this->appId === '' || $this->key1 === '') {
            return route('payment.error', $booking->id);
        }

        $purposeTag = $purpose === 'checkout' ? 'co' : 'dp';
        $appTransId = date('ymd') . '_' . $booking->id . '_' . $purposeTag . '_' . time();
        $appTime    = (int) round(microtime(true) * 1000);
        $amount     = $amount ?? (int) $booking->deposit_amount;
        $returnUrl  = (string) (config('payment.zalopay.redirect_url') ?: route('payment.zalopay.return', [
            'booking_id' => $booking->id,
            'purpose' => $purpose,
        ]));
        $embedData  = json_encode([
            'booking_id' => $booking->id,
            'purpose' => $purpose,
            'redirecturl' => $returnUrl,
        ]);
        $items       = json_encode([]);
        $description = "Rosaliza Hotel - Thanh toan dat phong #{$booking->id}";
        $appUser     = 'hotel_' . ($booking->user_id ?? $booking->id);

        $data = (int) $this->appId . '|' . $appTransId . '|' . $appUser
           . '|' . $amount . '|' . $appTime . '|' . $embedData . '|' . $items;

        $mac = hash_hmac('sha256', $data, $this->key1);

        try {
            $response = Http::asForm()->timeout(10)->retry(2, 250, null, false)->post($this->endpoint, [
                'app_id'       => (int) $this->appId,
                'app_trans_id' => $appTransId,
                'app_user'     => $appUser,
                'app_time'     => $appTime,
                'item'         => $items,
                'embed_data'   => $embedData,
                'amount'       => $amount,
                'description'  => $description,
                'bank_code'    => '',
                'callback_url' => route('webhook.zalopay'),
                'mac'          => $mac,
            ]);

            if ($response->successful()) {
                return (string) ($response->json('order_url') ?: route('payment.error', $booking->id));
            }

            \Illuminate\Support\Facades\Log::warning('ZaloPay createPaymentUrl rejected', [
                'booking_id' => $booking->id,
                'status' => $response->status(),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('ZaloPay createPaymentUrl failed', [
                'booking_id' => $booking->id,
                'message' => $e->getMessage(),
            ]);
        }

        return route('payment.error', $booking->id);
    }

    public function verifyRedirectChecksum(array $query): bool
    {
        if ($this->key2 === '' || empty($query['checksum'])) {
            return false;
        }

        $raw = ($query['appid'] ?? '') . '|'
            . ($query['apptransid'] ?? '') . '|'
            . ($query['pmcid'] ?? '') . '|'
            . ($query['bankcode'] ?? '') . '|'
            . ($query['amount'] ?? '') . '|'
            . ($query['discountamount'] ?? '') . '|'
            . ($query['status'] ?? '');

        return hash_equals(hash_hmac('sha256', $raw, $this->key2), (string) $query['checksum']);
    }

    public function verifyCallback(array $data): bool
    {
        if ($this->key2 === '') {
            return false;
        }

        $mac = hash_hmac('sha256', $data['data'] ?? '', $this->key2);
        return hash_equals($mac, (string) ($data['mac'] ?? ''));
    }
}
