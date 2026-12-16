@extends('emails.layouts.rosaliza')

@section('title', 'Xác nhận hủy đặt phòng #' . $booking->id . ' - Rosaliza Hotel')
@section('subtitle', 'Thông Báo Hủy Đặt Phòng')

@section('content')
    <p style="margin:0 0 12px 0; font-size:16px; color:#141413; font-weight:600;">
        Kính gửi quý khách {{ $booking->customer_name }},
    </p>
    <p style="margin:0 0 20px 0; color:#44403C;">
        Rosaliza Hotel xin xác nhận yêu cầu hủy đơn đặt phòng <strong>#{{ $booking->id }}</strong> của quý khách đã được ghi nhận trên hệ thống lúc {{ optional($booking->cancelled_at)->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') ?? now('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') }}.
    </p>

    <div style="background-color:#FFFFFF; border:1px solid #E6E1D6; border-radius:14px; padding:18px 20px; margin:0 0 18px 0;">
        <h3 style="margin:0 0 12px 0; font-size:12px; font-weight:700; color:#785D32; text-transform:uppercase; letter-spacing:1.2px; border-bottom:1px solid #EFECE6; padding-bottom:8px;">
            Chi Tiết Đơn Đã Hủy
        </h3>
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse; font-size:13.5px;">
            <tr>
                <td style="padding:8px 0; color:#57534E; border-bottom:1px solid #F5F2EB;">Mã đặt phòng</td>
                <td style="padding:8px 0; text-align:right; font-weight:700; color:#141413; border-bottom:1px solid #F5F2EB;">#{{ $booking->id }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#57534E; border-bottom:1px solid #F5F2EB;">Phòng đã đặt</td>
                <td style="padding:8px 0; text-align:right; font-weight:600; color:#141413; border-bottom:1px solid #F5F2EB;">
                    {{ $booking->rooms->map(fn ($r) => 'P.' . $r->room_number)->join(', ') ?: 'Chưa gán phòng' }}
                </td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#57534E; border-bottom:1px solid #F5F2EB;">Kỳ lưu trú dự kiến</td>
                <td style="padding:8px 0; text-align:right; font-weight:600; color:#141413; border-bottom:1px solid #F5F2EB;">
                    {{ \Carbon\Carbon::parse($booking->check_in)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($booking->check_out)->format('d/m/Y') }}
                </td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#57534E;">Lý do hủy</td>
                <td style="padding:8px 0; text-align:right; font-weight:500; color:#141413; word-break:break-word;">
                    {{ $booking->cancellation_reason ?: 'Không ghi lý do' }}
                </td>
            </tr>
        </table>
    </div>

    @if ($booking->refund_status === 'eligible' && (float) $booking->refund_amount > 0)
        <div style="background-color:#F0FDF4; border:1px solid #BBF7D0; border-radius:14px; padding:18px 20px; margin:0 0 18px 0;">
            <h3 style="margin:0 0 10px 0; font-size:12px; font-weight:700; color:#166534; text-transform:uppercase; letter-spacing:1.1px;">
                Thông Tin Hoàn Tiền Đang Chờ Xử Lý
            </h3>
            <p style="margin:0 0 12px 0; font-size:13.5px; color:#15803D;">
                Đơn đặt phòng đủ điều kiện hoàn cọc theo chính sách khách sạn. Bộ phận lễ tân và kế toán đang đối soát để chuyển khoản hoàn lại cho quý khách.
            </p>
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse; font-size:13.5px;">
                <tr>
                    <td style="padding:6px 0; color:#166534;">Số tiền hoàn dự kiến</td>
                    <td style="padding:6px 0; text-align:right; font-weight:700; color:#166534; font-size:15px;">{{ number_format((float) $booking->refund_amount, 0, ',', '.') }} đ</td>
                </tr>
                @if ($booking->refund_bank_name || $booking->refund_account_number)
                    <tr>
                        <td style="padding:6px 0; color:#166534;">Ngân hàng nhận hoàn</td>
                        <td style="padding:6px 0; text-align:right; font-weight:600; color:#141413;">{{ $booking->refund_bank_name }}</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 0; color:#166534;">Số tài khoản</td>
                        <td style="padding:6px 0; text-align:right; font-weight:600; color:#141413;">{{ $booking->refund_account_number }}</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 0; color:#166534;">Chủ tài khoản</td>
                        <td style="padding:6px 0; text-align:right; font-weight:600; color:#141413;">{{ $booking->refund_account_holder }}</td>
                    </tr>
                @endif
            </table>
        </div>
    @else
        @php
            $nonRefundReason = $booking->nonRefundReason()
                ?: 'Đơn đặt phòng này không phát sinh khoản hoàn tiền theo chính sách thời hạn hủy phòng của khách sạn.';
        @endphp
        <div style="background-color:#FFFBEB; border:1px solid #FDE68A; border-radius:14px; padding:18px 20px; margin:0 0 18px 0;">
            <h3 style="margin:0 0 10px 0; font-size:12px; font-weight:700; color:#92400E; text-transform:uppercase; letter-spacing:1.1px;">
                Thông Tin Hoàn Tiền: Không Phát Sinh Hoàn Tiền (0 đ)
            </h3>
            <p style="margin:0 0 10px 0; font-size:13.5px; line-height:1.55; color:#78350F;">
                <strong>Lý do không hoàn tiền:</strong> {{ $nonRefundReason }}
            </p>
            <p style="margin:0; font-size:12.5px; line-height:1.5; color:#92400E;">
                Chính sách áp dụng: Hoàn 100% tiền cọc đã thanh toán khi hủy trước tối thiểu <strong>3 ngày</strong> đối với ngày thường (Thứ 2 - Thứ 6) hoặc <strong>5 ngày</strong> đối với cuối tuần (Thứ 7, Chủ nhật) và ngày lễ.
            </p>
        </div>
    @endif

    <p style="margin:0; font-size:13.5px; color:#57534E;">
        Nếu cần hỗ trợ thêm, quý khách vui lòng liên hệ Hotline lễ tân <strong>024 3828 9999</strong>. Hẹn được đón tiếp quý khách tại Rosaliza Hotel trong dịp gần nhất.
    </p>
@endsection
