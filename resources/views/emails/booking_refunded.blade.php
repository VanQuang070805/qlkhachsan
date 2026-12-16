@extends('emails.layouts.rosaliza')

@section('title', 'Xác nhận hoàn tiền đơn #' . $booking->id . ' - Rosaliza Hotel')
@section('subtitle', 'Hoàn Tất Giải Ngân Hoàn Tiền')

@section('content')
    <p style="margin:0 0 12px 0; font-size:16px; color:#141413; font-weight:600;">
        Kính gửi quý khách {{ $booking->customer_name }},
    </p>
    <p style="margin:0 0 20px 0; color:#44403C;">
        Rosaliza Hotel trân trọng thông báo khoản hoàn tiền cho đơn đặt phòng đã hủy <strong>#{{ $booking->id }}</strong> của quý khách đã được giải ngân thành công.
    </p>

    <div style="background-color:#141413; color:#FAF9F6; padding:18px 20px; border-radius:14px; text-align:center; margin:0 0 18px 0;">
        <p style="margin:0; font-size:11px; color:#D4BC94; text-transform:uppercase; letter-spacing:1.4px; font-weight:600;">
            Số Tiền Đã Hoàn Thành Công
        </p>
        <p style="margin:6px 0 0 0; font-size:26px; font-weight:700; color:#FAF9F6;">
            {{ number_format((float) $booking->refund_amount, 0, ',', '.') }} đ
        </p>
    </div>

    <div style="background-color:#FFFFFF; border:1px solid #E6E1D6; border-radius:14px; padding:18px 20px; margin:0 0 18px 0;">
        <h3 style="margin:0 0 12px 0; font-size:12px; font-weight:700; color:#785D32; text-transform:uppercase; letter-spacing:1.2px; border-bottom:1px solid #EFECE6; padding-bottom:8px;">
            Thông Tin Giao Dịch Hoàn Tiền
        </h3>
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse; font-size:13.5px;">
            <tr>
                <td style="padding:8px 0; color:#57534E; border-bottom:1px solid #F5F2EB;">Mã đặt phòng</td>
                <td style="padding:8px 0; text-align:right; font-weight:700; color:#141413; border-bottom:1px solid #F5F2EB;">#{{ $booking->id }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#57534E; border-bottom:1px solid #F5F2EB;">Mã tham chiếu hoàn tiền</td>
                <td style="padding:8px 0; text-align:right; font-weight:600; color:#141413; border-bottom:1px solid #F5F2EB; word-break:break-all;">{{ $reference }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#57534E; border-bottom:1px solid #F5F2EB;">Thời điểm xác nhận</td>
                <td style="padding:8px 0; text-align:right; font-weight:600; color:#141413; border-bottom:1px solid #F5F2EB;">{{ now('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') }}</td>
            </tr>
            @if ($booking->refund_bank_name || $booking->refund_account_number)
                <tr>
                    <td style="padding:8px 0; color:#57534E; border-bottom:1px solid #F5F2EB;">Ngân hàng thụ hưởng</td>
                    <td style="padding:8px 0; text-align:right; font-weight:600; color:#141413; border-bottom:1px solid #F5F2EB;">{{ $booking->refund_bank_name }}</td>
                </tr>
                <tr>
                    <td style="padding:8px 0; color:#57534E; border-bottom:1px solid #F5F2EB;">Số tài khoản nhận</td>
                    <td style="padding:8px 0; text-align:right; font-weight:600; color:#141413; border-bottom:1px solid #F5F2EB;">{{ $booking->refund_account_number }}</td>
                </tr>
                <tr>
                    <td style="padding:8px 0; color:#57534E;">Chủ tài khoản</td>
                    <td style="padding:8px 0; text-align:right; font-weight:600; color:#141413;">{{ $booking->refund_account_holder }}</td>
                </tr>
            @endif
        </table>
    </div>

    <p style="margin:0; font-size:13.5px; color:#57534E;">
        Tùy theo hệ thống liên ngân hàng, số tiền có thể hiển thị trong tài khoản của quý khách ngay lập tức hoặc trong vòng vài giờ làm việc. Trân trọng cảm ơn quý khách đã tin chọn Rosaliza Hotel!
    </p>
@endsection
