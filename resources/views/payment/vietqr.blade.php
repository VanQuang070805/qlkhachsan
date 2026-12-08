@extends('layouts.main')

@section('title', 'Quét QR Thanh Toán · Rosaliza Hotel')

@section('content')
@php
    $nights = \Carbon\Carbon::parse($booking->check_in)->diffInDays($booking->check_out) ?: 1;
    $rooms  = $booking->rooms;
    $bankNames = [
        '970422' => 'MB Bank (Quân Đội)',
        '970436' => 'Vietcombank',
        '970415' => 'VietinBank',
        '970418' => 'BIDV',
        '970407' => 'Techcombank',
        '970416' => 'ACB',
        '970423' => 'TPBank',
        '970432' => 'VPBank',
    ];
    $bankBin = (string) ($qrData['bank_bin'] ?? '970422');
    $bankLabel = $bankNames[$bankBin] ?? ('Ngân hàng BIN ' . $bankBin);
    $remainingAmount = max(0, (float) $booking->total_price - (float) $booking->deposit_amount);
@endphp

<style>
    .vietqr-page-shell {
        min-height: 100vh;
        padding-top: clamp(96px, 11vh, 132px);
        padding-bottom: 44px;
        font-family: 'Be Vietnam Pro', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    }
    .vietqr-container {
        max-width: 980px;
        width: 100%;
        margin: 0 auto;
        padding: 0 16px;
    }
    .vietqr-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.06fr) minmax(0, 0.94fr);
        gap: 20px;
        align-items: start;
    }
    .vietqr-main-card,
    .vietqr-side-card {
        background: #ffffff;
        border: 1px solid #E5E1D8;
        border-radius: 20px;
        box-shadow: 0 10px 28px rgba(24, 23, 21, 0.05);
        overflow: hidden;
    }
    .vietqr-qr-stage {
        width: 100%;
        background: #ffffff;
        padding: 14px 16px 6px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }
    .vietqr-qr-stage img#vietQrImage {
        width: 100%;
        max-width: 320px;
        height: auto;
        display: block;
        margin: 0 auto;
        padding: 4px;
        background: #ffffff;
        border: none !important;
        border-radius: 0;
        transform: none !important;
        object-fit: contain;
    }
    .vietqr-info-table {
        margin: 8px 16px 14px;
        background: #FAF9F6;
        border: 1px solid #E5E1D8;
        border-radius: 16px;
        overflow: hidden;
    }
    .vietqr-info-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 11px 14px;
        border-bottom: 1px solid #ECE8E0;
        text-align: left;
    }
    .vietqr-info-row:last-child {
        border-bottom: none;
        background: #F3EFE9;
    }
    .vietqr-info-label {
        font-size: 12px;
        font-weight: 600;
        color: #5C5852;
        line-height: 1.3;
    }
    .vietqr-info-value {
        font-size: 15.5px;
        font-weight: 700;
        color: #181715;
        line-height: 1.35;
        margin-top: 2px;
        font-variant-numeric: tabular-nums;
        word-break: break-word;
    }
    .vietqr-copy-btn {
        border-radius: 999px;
        font-size: 12.5px;
        font-weight: 600;
        padding: 6px 13px;
        min-height: 36px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        flex-shrink: 0;
        border: 1px solid #D6D1C7;
        background: #ffffff;
        color: #181715;
        transition: all 0.18s ease;
    }
    .vietqr-copy-btn:hover {
        border-color: #181715;
        background: #181715;
        color: #ffffff;
    }
    .vietqr-copy-btn--primary {
        background: #181715;
        border-color: #181715;
        color: #ffffff;
    }
    .vietqr-copy-btn--primary:hover {
        background: #2c2825;
    }
    @media (max-width: 900px) {
        .vietqr-grid {
            grid-template-columns: 1fr;
            gap: 16px;
        }
    }
    @media (max-width: 575.98px) {
        .vietqr-page-shell {
            padding-top: 82px;
            padding-bottom: 28px;
        }
        .vietqr-container {
            padding: 0 12px;
        }
        .vietqr-qr-stage {
            padding: 10px 12px 2px;
        }
        .vietqr-qr-stage img#vietQrImage {
            max-width: 276px;
            padding: 4px;
        }
        .vietqr-info-table {
            margin: 6px 12px 12px;
        }
        .vietqr-info-row {
            padding: 10px 12px;
        }
        .vietqr-info-value {
            font-size: 15px;
        }
    }
</style>

<div class="aeth-canvas vietqr-page-shell">
    <div class="vietqr-container">

        {{-- Top Header --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <a href="{{ route('payment.form', $booking->id) }}" class="text-decoration-none d-inline-flex align-items-center gap-1 mb-1" style="font-size: 13px; font-weight: 600; color: #5C5852;">
                    <i class="bi bi-arrow-left"></i> Quay lại chọn phương thức
                </a>
                <h1 style="font-size: clamp(21px, 2.6vw, 25px); font-weight: 700; color: #181715; letter-spacing: -0.02em; margin: 0;">
                    Quét mã VietQR để thanh toán đặt cọc
                </h1>
                <p class="m-0 mt-1" style="font-size: 13.5px; color: #5C5852;">
                    Đơn đặt phòng <strong>#{{ $booking->id }}</strong> · Mở ứng dụng ngân hàng bất kỳ để quét mã hoặc sao chép thông tin bên dưới
                </p>
            </div>
            <span class="badge rounded-pill bg-emerald-50 text-emerald-700 px-3 py-1.5 border border-emerald-200" style="font-size: 12px; font-weight: 600;">
                <i class="bi bi-shield-check me-1" aria-hidden="true"></i> Napas 247 tự động
            </span>
        </div>

        {{-- Main 2-Column Grid --}}
        <div class="vietqr-grid">

            {{-- CỘT TRÁI: MÃ VIETQR NGUYÊN BẢN KHÔNG VIỀN CẮT + THÔNG TIN TÀI KHOẢN RÕ RÀNG --}}
            <div class="vietqr-main-card">
                <div class="vietqr-card-header" style="background: linear-gradient(135deg, #181715 0%, #292524 100%); border-bottom: 2px solid #B89C72; padding: 14px 18px; color: #ffffff; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                    <div style="font-size: 15.5px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                        <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                        <span>Mã thanh toán VietQR</span>
                    </div>
                    <div style="font-size: 12.5px; color: #F5F2EB; background: rgba(255, 255, 255, 0.1); padding: 4px 10px; border-radius: 999px;">
                        Làm mới mã QR sau <strong id="countdown" style="color: #FDE68A; font-variant-numeric: tabular-nums;">10:00</strong>
                    </div>
                </div>

                {{-- Khung hiển thị trọn vẹn Logo VietQR + QR + Napas/MB (Không border cắt góc, không scale âm) --}}
                <div class="vietqr-qr-stage">
                    @if(!empty($qrData['qr_url']))
                        <img id="vietQrImage"
                             src="{{ $qrData['qr_url'] }}"
                             alt="Mã VietQR chuyển khoản đặt phòng #{{ $booking->id }}">
                    @else
                        <div style="width: 100%; max-width: 240px; aspect-ratio: 1 / 1; background: #FAF9F6; border-radius: 16px; border: 1.5px dashed #D6D1C7; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; margin: 8px auto;">
                            <i class="bi bi-bank" style="font-size: 38px; color: #5C5852;" aria-hidden="true"></i>
                            <span style="font-size: 13px; color: #5C5852; font-weight: 500;">Vui lòng chuyển khoản theo thông tin bên dưới</span>
                        </div>
                    @endif
                </div>

                {{-- Thông tin tài khoản thanh toán rõ chữ, dễ đọc, gọn trên điện thoại --}}
                <div class="vietqr-info-table" aria-label="Thông tin tài khoản thụ hưởng">
                    <div class="vietqr-info-row">
                        <div style="min-width: 0;">
                            <div class="vietqr-info-label">Ngân hàng &amp; Chủ tài khoản</div>
                            <div class="vietqr-info-value" style="font-size: 14.5px;">{{ $bankLabel }} · {{ $qrData['account_name'] ?? 'THINH VAN QUANG' }}</div>
                        </div>
                    </div>

                    <div class="vietqr-info-row">
                        <div style="min-width: 0;">
                            <div class="vietqr-info-label">Số tài khoản nhận</div>
                            <div class="vietqr-info-value">{{ $qrData['account_no'] ?? '' }}</div>
                        </div>
                        <button type="button" class="vietqr-copy-btn" onclick="copyText('{{ $qrData['account_no'] ?? '' }}', this)">
                            <i class="bi bi-clipboard" aria-hidden="true"></i> <span>Sao chép</span>
                        </button>
                    </div>

                    <div class="vietqr-info-row">
                        <div style="min-width: 0;">
                            <div class="vietqr-info-label">Số tiền đặt cọc (50%)</div>
                            <div class="vietqr-info-value" style="color: #0F766E;">{{ number_format($booking->deposit_amount, 0, ',', '.') }} đ</div>
                        </div>
                        <button type="button" class="vietqr-copy-btn" onclick="copyText('{{ (int) $booking->deposit_amount }}', this)">
                            <i class="bi bi-clipboard" aria-hidden="true"></i> <span>Sao chép</span>
                        </button>
                    </div>

                    <div class="vietqr-info-row">
                        <div style="min-width: 0;">
                            <div class="vietqr-info-label">Nội dung chuyển khoản (bắt buộc)</div>
                            <code id="refCodeText" class="vietqr-info-value d-block" style="font-family: inherit; letter-spacing: 0.03em; color: #181715;">{{ $qrData['reference_code'] ?? 'KS'.$booking->id }}</code>
                        </div>
                        <button type="button" class="vietqr-copy-btn vietqr-copy-btn--primary" onclick="copyText(document.getElementById('refCodeText')?.textContent?.trim() || '', this)">
                            <i class="bi bi-clipboard" aria-hidden="true"></i> <span>Sao chép</span>
                        </button>
                    </div>
                </div>

                {{-- Trạng thái chờ tự động xác nhận --}}
                <div id="pollStatus" style="padding: 0 16px 16px; font-size: 13.5px; font-weight: 500; color: #5C5852; display: flex; align-items: center; justify-content: center; gap: 8px; text-align: center;">
                    <span class="spinner-border spinner-border-sm text-dark" role="status"></span>
                    <span>Đang chờ xác nhận thanh toán tự động...</span>
                </div>
            </div>

            {{-- CỘT PHẢI: TÓM TẮT ĐƠN PHÒNG & HƯỚNG DẪN GỌN GÀNG (KHÔNG PHẢI CUỘN DÀI TRÊN MOBILE) --}}
            <div style="display: flex; flex-direction: column; gap: 14px;">

                <div class="vietqr-side-card" style="padding: 18px 20px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; padding-bottom: 12px; border-bottom: 1px solid #ECE8E0;">
                        <span style="font-size: 13px; font-weight: 700; color: #5C5852; text-transform: uppercase; letter-spacing: 0.05em;">
                            <i class="bi bi-receipt me-1" aria-hidden="true"></i> Tóm tắt đặt phòng #{{ $booking->id }}
                        </span>
                        <span style="font-size: 12.5px; font-weight: 600; color: #181715; background: #F3EFE9; padding: 4px 10px; border-radius: 999px;">
                            {{ $nights }} đêm · {{ $booking->adult_count }} người lớn{{ (int) $booking->child_count > 0 ? ', '.$booking->child_count.' trẻ em' : '' }}
                        </span>
                    </div>

                    <div style="padding: 14px 0; border-bottom: 1px solid #ECE8E0; display: flex; align-items: baseline; justify-content: space-between; gap: 12px;">
                        <div>
                            <div style="font-size: 13px; font-weight: 600; color: #5C5852;">Cọc thanh toán ngay (50%)</div>
                            <div style="font-size: 12.5px; color: #66615A; margin-top: 2px;">
                                Tổng đơn: {{ number_format($booking->total_price, 0, ',', '.') }} đ · Còn lại tại quầy: {{ number_format($remainingAmount, 0, ',', '.') }} đ
                            </div>
                        </div>
                        <div style="font-size: 22px; font-weight: 700; color: #181715; font-variant-numeric: tabular-nums; white-space: nowrap;">
                            {{ number_format($booking->deposit_amount, 0, ',', '.') }} đ
                        </div>
                    </div>

                    <div style="padding-top: 6px;">
                        @foreach([
                            'Khách đại diện' => $booking->customer_name,
                            'Phòng lưu trú'  => $rooms->map(fn($r) => 'P.'.$r->room_number)->join(', '),
                            'Nhận phòng'     => \Carbon\Carbon::parse($booking->check_in)->format('d/m/Y') . ' (14:00 - trước 18:00)',
                            'Trả phòng'      => \Carbon\Carbon::parse($booking->check_out)->format('d/m/Y') . ' (trước 12:00)',
                        ] as $label => $val)
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; padding: 8px 0; {{ !$loop->last ? 'border-bottom: 1px dashed #ECE8E0;' : '' }} font-size: 14px;">
                                <span style="color: #5C5852; flex-shrink: 0;">{{ $label }}</span>
                                <span style="font-weight: 600; color: #181715; text-align: right;">{{ $val }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="vietqr-side-card" style="padding: 16px 20px;">
                    <div style="font-size: 13px; font-weight: 700; color: #5C5852; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 0.05em;">
                        <i class="bi bi-lightning-charge-fill me-1" style="color: #B89C72;" aria-hidden="true"></i> Lưu ý thanh toán nhanh
                    </div>
                    <ul style="margin: 0; padding-left: 18px; font-size: 13.5px; color: #3F3C38; line-height: 1.65;">
                        <li>Quét mã VietQR bằng mọi ứng dụng Ngân hàng để tự động điền đúng <strong>số tiền</strong> và <strong>nội dung chuyển khoản</strong>.</li>
                        <li>Nếu nhập tay, vui lòng bấm <strong>Sao chép</strong> đúng mã nội dung <strong>{{ $qrData['reference_code'] ?? 'KS'.$booking->id }}</strong> để hệ thống tự động kích hoạt phòng sau vài giây.</li>
                        <li>Giữ màn hình này mở cho đến khi hoàn tất. Nếu rời trang khi chưa chuyển khoản, giữ phòng tạm thời sẽ được giải phóng.</li>
                    </ul>
                </div>

                <a href="{{ route('payment.form', $booking->id) }}" class="btn btn-outline-secondary py-2.5 px-4" style="border-radius: 999px; font-size: 14px; font-weight: 600; width: 100%; text-align: center; border-color: #D6D1C7; color: #181715; background: #ffffff;">
                    ← Đổi phương thức thanh toán khác
                </a>

            </div>

        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
    function copyText(val, btn) {
        if (!val) return;
        navigator.clipboard.writeText(val).then(() => {
            const label = btn.querySelector('span');
            const orig = label ? label.innerText : 'Sao chép';
            if (label) label.innerText = 'Đã chép!';
            setTimeout(() => { if (label) label.innerText = orig; }, 2000);
        });
    }

    function copyRefCode() {
        const code = document.getElementById('refCodeText').innerText.trim();
        navigator.clipboard.writeText(code).then(() => {
            const btnText = document.getElementById('copyBtnText');
            btnText.innerText = 'Đã chép!';
            setTimeout(() => { btnText.innerText = 'Sao chép'; }, 2000);
        });
    }

    const countdownEl = document.getElementById('countdown');
    const pollStatus = document.getElementById('pollStatus');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const keepAliveUrl = @json(route('payment.keep-alive', $booking->id));
    const cancelUrl = @json(route('payment.cancel-pending', $booking->id));
    const historyUrl = @json(route('booking.mine'));
    const paymentFormUrl = @json(route('payment.form', $booking->id));
    const paymentCheckUrl = @json(route('payment.check', $booking->id));
    let secondsToRefresh = 600;
    let requestPending = false;
    let leaving = false;
    let paid = false;

    const formatTime = seconds => Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
    const stopTimers = () => {
        clearInterval(countdownTimer);
        clearInterval(pollTimer);
        clearInterval(heartbeatTimer);
    };

    async function keepPaymentAlive(refreshQr = false) {
        if (requestPending || leaving || paid) return false;
        requestPending = true;
        try {
            const response = await fetch(keepAliveUrl, {
                method: 'POST',
                cache: 'no-store',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();
            if (data.status === 'paid') {
                paid = true;
                stopTimers();
                window.location.assign(data.redirect_url);
                return false;
            }
            if (!response.ok || data.status !== 'pending') {
                stopTimers();
                pollStatus.innerHTML = '<span class="text-danger fw-semibold">Booking đã hết hạn hoặc đã bị hủy. <a href="' + historyUrl + '">Quay lại lịch sử đặt phòng</a></span>';
                return false;
            }
            if (refreshQr && data.qr?.qr_url) {
                const image = document.getElementById('vietQrImage');
                if (image) image.src = data.qr.qr_url + (data.qr.qr_url.includes('?') ? '&' : '?') + '_refresh=' + Date.now();
                const reference = document.getElementById('refCodeText');
                if (reference && data.qr.reference_code) reference.textContent = data.qr.reference_code;
                pollStatus.innerHTML = '<span class="spinner-border spinner-border-sm text-primary" role="status"></span><span> Mã QR đã được làm mới, đang chờ xác nhận thanh toán...</span>';
            }
            return true;
        } catch (_) {
            pollStatus.innerHTML = '<span class="text-warning">Đang kết nối lại để giữ booking. Vui lòng giữ trang này mở.</span>';
            return false;
        } finally {
            requestPending = false;
        }
    }

    const countdownTimer = setInterval(async () => {
        secondsToRefresh--;
        if (secondsToRefresh <= 0) {
            secondsToRefresh = await keepPaymentAlive(true) ? 600 : 10;
        }
        countdownEl.textContent = formatTime(secondsToRefresh);
    }, 1000);

    const heartbeatTimer = setInterval(() => keepPaymentAlive(false), 60000);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') keepPaymentAlive(false);
    });

    const pollTimer = setInterval(async () => {
        if (leaving || paid) return;
        try {
            const response = await fetch(paymentCheckUrl, { cache: 'no-store', headers: { 'Accept': 'application/json' } });
            const data = await response.json();
            if (data.status === 'paid') {
                paid = true;
                stopTimers();
                pollStatus.innerHTML = '<span class="text-success fw-bold">✅ Thanh toán thành công! Đang chuyển trang...</span>';
                window.location.assign(data.redirect_url);
            } else if (data.status === 'expired') {
                stopTimers();
                pollStatus.innerHTML = '<span class="text-danger fw-semibold">Booking đã hết hạn hoặc đã bị hủy. <a href="' + historyUrl + '">Quay lại lịch sử đặt phòng</a></span>';
            }
        } catch (_) {}
    }, 5000);

    async function cancelBeforeLeaving(destination, form = null) {
        if (leaving) return;
        leaving = true;
        try {
            const response = await fetch(cancelUrl, {
                method: 'POST',
                cache: 'no-store',
                keepalive: true,
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();
            if (!response.ok) throw new Error('Không thể hủy booking lúc này.');
            stopTimers();
            if (data.status === 'paid') paid = true;
            if (data.status === 'paid') window.location.assign(data.redirect_url);
            else if (form) form.submit();
            else window.location.assign(destination);
        } catch (_) {
            leaving = false;
            pollStatus.innerHTML = '<span class="text-danger fw-semibold">Chưa xác nhận được việc hủy booking. Trang vẫn được giữ để quý khách thử lại.</span>';
        }
    }

    document.addEventListener('click', event => {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.target === '_blank' || link.hasAttribute('download')) return;
        const destination = new URL(link.href, window.location.href);
        if (destination.href === window.location.href) return;
        // Changing the payment method stays within this booking's checkout flow.
        if (destination.origin === window.location.origin && destination.pathname === new URL(paymentFormUrl, window.location.href).pathname) {
            leaving = true;
            stopTimers();
            return;
        }
        event.preventDefault();
        if (window.confirm('Nếu rời màn hình thanh toán, booking chưa thanh toán và giữ phòng sẽ bị hủy. Bạn có muốn tiếp tục?')) {
            cancelBeforeLeaving(destination.href);
        }
    });

    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.target === '_blank') return;
        event.preventDefault();
        if (window.confirm('Nếu rời màn hình thanh toán, booking chưa thanh toán và giữ phòng sẽ bị hủy. Bạn có muốn tiếp tục?')) {
            cancelBeforeLeaving(form.action || window.location.href, form);
        }
    });

    history.pushState({ paymentGuard: true }, '', window.location.href);
    window.addEventListener('popstate', () => {
        history.pushState({ paymentGuard: true }, '', window.location.href);
        if (window.confirm('Nếu quay lại, booking chưa thanh toán và giữ phòng sẽ bị hủy. Bạn có muốn tiếp tục?')) {
            cancelBeforeLeaving(historyUrl);
        }
    });

    window.addEventListener('beforeunload', event => {
        if (!leaving && !paid) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
</script>
@endpush
