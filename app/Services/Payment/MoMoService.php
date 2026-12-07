<?php

namespace App\Services\Payment;

use App\Models\Booking;
use Illuminate\Support\Facades\Http;

// ============================================================
// MoMoService
// ============================================================
class MoMoService
{
    private string $partnerCode;
    private string $accessKey;
    private string $secretKey;
    private string $endpoint;
    private string $notifyUrl;
    private string $returnUrl;

    public function __construct()
    {
        $this->partnerCode = trim((string) config('payment.momo.partner_code', ''));
        $this->accessKey   = trim((string) config('payment.momo.access_key', ''));
        $this->secretKey   = trim((string) config('payment.momo.secret_key', ''));
        $this->endpoint    = trim((string) (config('payment.momo.endpoint') ?: 'https://test-payment.momo.vn/v2/gateway/api/create'));
        $this->notifyUrl   = route('webhook.momo');
        $this->returnUrl   = trim((string) (config('payment.momo.return_url') ?: route('payment.momo.return')));
    }

    public function createPaymentUrl(Booking $booking, ?int $amount = null, string $purpose = 'deposit'): string
    {
        if ($this->partnerCode === '' || $this->accessKey === '' || $this->secretKey === '') {
            return route('payment.error', $booking->id);
        }
        $orderId    = $booking->id . '_' . $purpose . '_' . time();
        $requestId  = $this->partnerCode . time();
        $amount = $amount ?? (int) ($booking->deposit_amount > 0 ? $booking->deposit_amount : $booking->total_price);
        $orderInfo  = "Thanh toán đặt phòng #" . $booking->id;
        $requestType = 'payWithMethod';
        $extraData  = '';

        $rawHash = "accessKey={$this->accessKey}"
            . "&amount={$amount}"
            . "&extraData={$extraData}"
            . "&ipnUrl={$this->notifyUrl}"
            . "&orderId={$orderId}"
            . "&orderInfo={$orderInfo}"
            . "&partnerCode={$this->partnerCode}"
            . "&redirectUrl={$this->returnUrl}"
            . "&requestId={$requestId}"
            . "&requestType={$requestType}";

        $signature = hash_hmac('sha256', $rawHash, $this->secretKey);

        try {
            $response = Http::timeout(10)->retry(2, 250, null, false)->post($this->endpoint, [
                'partnerCode' => $this->partnerCode,
                'partnerName' => 'Rosaliza Hotel',
                'storeId'     => 'RosalizaMain',
                'requestId'   => $requestId,
                'amount'      => $amount,
                'orderId'     => $orderId,
                'orderInfo'   => $orderInfo,
                'redirectUrl' => $this->returnUrl,
                'ipnUrl'      => $this->notifyUrl,
                'lang'        => 'vi',
                'extraData'   => $extraData,
                'requestType' => $requestType,
                'signature'   => $signature,
            ]);

            if ($response->successful()) {
                return (string) ($response->json('payUrl') ?: route('payment.error', $booking->id));
            }

            \Illuminate\Support\Facades\Log::warning('MoMo createPaymentUrl rejected', [
                'booking_id' => $booking->id,
                'status' => $response->status(),
                'result_code' => $response->json('resultCode'),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('MoMo createPaymentUrl failed', [
                'booking_id' => $booking->id,
                'message' => $e->getMessage(),
            ]);
        }

        return route('payment.error', $booking->id);
    }

    public function verifySignature(array $data): bool
    {
        if ($this->accessKey === '' || $this->secretKey === '') {
            return false;
        }

        $required = ['amount','extraData','message','orderId','orderInfo','orderType','partnerCode','payType','requestId','responseTime','resultCode','transId','signature'];
        foreach ($required as $key) {
            if (!array_key_exists($key, $data)) return false;
        }
        $received = $data['signature'] ?? '';
        $rawHash  = "accessKey={$this->accessKey}"
            . "&amount={$data['amount']}"
            . "&extraData={$data['extraData']}"
            . "&message={$data['message']}"
            . "&orderId={$data['orderId']}"
            . "&orderInfo={$data['orderInfo']}"
            . "&orderType={$data['orderType']}"
            . "&partnerCode={$data['partnerCode']}"
            . "&payType={$data['payType']}"
            . "&requestId={$data['requestId']}"
            . "&responseTime={$data['responseTime']}"
            . "&resultCode={$data['resultCode']}"
            . "&transId={$data['transId']}";

        return hash_equals(hash_hmac('sha256', $rawHash, $this->secretKey), (string) $received);
    }
}
