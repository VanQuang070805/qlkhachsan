@extends('layouts.dashboard')

@section('title', 'Booking #'.$booking->id.' · Rosaliza Hotel')
@section('page-title', 'Chi tiết booking #'.$booking->id)

@section('content')
@php
    $routePrefix = request()->is('admin*') ? 'admin' : 'staff';
    $statusLabels = [
        'pending' => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'checked_in' => 'Đang lưu trú',
        'completed' => 'Đã trả phòng',
        'cancelled' => 'Đã hủy',
    ];
    $roomStatusLabels = [
        \App\Models\Room::STATUS_AVAILABLE => ['label' => 'Trống', 'class' => 'is-available'],
        \App\Models\Room::STATUS_OCCUPIED => ['label' => 'Đang có khách', 'class' => 'is-occupied'],
        \App\Models\Room::STATUS_OVERDUE => ['label' => 'Quá giờ trả', 'class' => 'is-overdue'],
        \App\Models\Room::STATUS_CLEANING => ['label' => 'Đang dọn', 'class' => 'is-cleaning'],
        \App\Models\Room::STATUS_MAINTENANCE => ['label' => 'Bảo trì', 'class' => 'is-maintenance'],
    ];
    $paymentMethodLabels = [
        'vietqr' => 'Chuyển khoản VietQR',
        'momo' => 'Ví MoMo',
        'zalopay' => 'ZaloPay',
        'vnpay' => 'VNPay',
        'cash' => 'Tiền mặt tại quầy',
    ];
    $roomIds = $booking->rooms->pluck('id')->all();
    $firstRoomNumber = $booking->rooms->first()?->room_number;
    $scheduleEditable = $canEdit && ! $booking->isPaid();
    $canCancelUnpaid = $canEdit && ! $booking->isPaid();
    $nights = ($booking->check_in && $booking->check_out)
        ? max(1, (int) $booking->check_in->diffInDays($booking->check_out))
        : 1;
    $lateFee = (float) ($booking->late_checkout_fee ?? 0);
    $totalWithLateFee = round((float) $booking->total_price + $lateFee, 2);
    $paidAmount = round($booking->successfulPaymentAmount(), 2);
    $remainingAmount = max(0, round($totalWithLateFee - $paidAmount, 2));
    $createdColumn = $booking->getCreatedAtColumn();
    $createdAtRaw = $booking->getAttribute($createdColumn);
    $createdAtText = $createdAtRaw
        ? \Carbon\Carbon::parse($createdAtRaw)->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y')
        : null;
    $detailNonRefundReason = $booking->status === 'cancelled' ? $booking->nonRefundReason() : null;
    $paymentMethodText = $paymentMethodLabels[$booking->payment_method] ?? ($booking->payment_method ? strtoupper((string) $booking->payment_method) : 'Chưa chọn');
@endphp

<style>
    .bd-page {
        width: 100%;
        max-width: 1180px;
        margin: 0 auto;
        padding: 24px 24px 40px;
        color: #0f172a;
    }

    .bd-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
        flex-wrap: wrap;
    }

    .bd-back-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-height: 36px;
        padding: 0 12px;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        background: #ffffff;
        color: #334155;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .bd-back-link:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #0f172a;
    }

    .bd-back-link:focus-visible,
    .bd-map-link:focus-visible,
    .bd-submit-btn:focus-visible,
    .bd-cancel-btn:focus-visible {
        outline: 2px solid #0f172a;
        outline-offset: 2px;
    }

    .bd-map-link {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        min-height: 36px;
        padding: 0 14px;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        background: #ffffff;
        color: #334155;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .bd-map-link:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #0f172a;
    }

    .bd-header-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px 24px;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
    }

    .bd-title-row {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .bd-title-row h1 {
        margin: 0;
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        font-variant-numeric: tabular-nums;
    }

    .bd-subtitle {
        margin: 6px 0 0;
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
        font-size: 13.5px;
        color: #475569;
    }

    .bd-subtitle span {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .bd-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        min-height: 30px;
        padding: 4px 12px;
        border-radius: 999px;
        font-size: 12.5px;
        font-weight: 700;
        border: 1px solid transparent;
    }

    .bd-status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .bd-status-pill.is-pending { background: #fffbeb; border-color: #fde68a; color: #92400e; }
    .bd-status-pill.is-pending .bd-status-dot { background: #d97706; }
    .bd-status-pill.is-confirmed { background: #eff6ff; border-color: #bfdbfe; color: #1e40af; }
    .bd-status-pill.is-confirmed .bd-status-dot { background: #2563eb; }
    .bd-status-pill.is-checked_in { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
    .bd-status-pill.is-checked_in .bd-status-dot { background: #059669; }
    .bd-status-pill.is-completed { background: #f1f5f9; border-color: #cbd5e1; color: #334155; }
    .bd-status-pill.is-completed .bd-status-dot { background: #64748b; }
    .bd-status-pill.is-cancelled { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
    .bd-status-pill.is-cancelled .bd-status-dot { background: #dc2626; }

    .bd-header-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .bd-header-actions .schedule-checkin-button {
        min-height: 42px;
        padding: 0 18px;
        border-radius: 10px;
        background: #0f172a;
        border: 1px solid #0f172a;
        color: #ffffff;
        font-size: 13.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .bd-header-actions .schedule-checkin-button:hover {
        background: #1e293b;
    }

    .bd-header-actions .schedule-action-note {
        display: inline-flex;
        align-items: center;
        min-height: 34px;
        padding: 0 12px;
        border-radius: 999px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        color: #475569;
        font-size: 12.5px;
        font-weight: 600;
    }

    .bd-summary-strip {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        margin-bottom: 18px;
        overflow: hidden;
    }

    .bd-summary-item {
        padding: 18px 20px;
        border-right: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
    }

    .bd-summary-item:last-child {
        border-right: 0;
    }

    .bd-summary-label {
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .bd-summary-value {
        margin-top: 4px;
        font-size: 18px;
        font-weight: 800;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
        line-height: 1.3;
    }

    .bd-summary-caption {
        font-size: 12.5px;
        color: #64748b;
        line-height: 1.4;
    }

    .bd-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.55fr) minmax(300px, 1fr);
        gap: 18px;
        align-items: start;
    }

    .bd-side {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .bd-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
    }

    .bd-card-head {
        padding: 16px 20px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .bd-card-head h2 {
        margin: 0;
        font-size: 15.5px;
        font-weight: 800;
        color: #0f172a;
    }

    .bd-card-head p {
        margin: 3px 0 0;
        font-size: 12.5px;
        color: #64748b;
    }

    .bd-card-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #f1f5f9;
        color: #334155;
        display: grid;
        place-items: center;
        font-size: 16px;
        flex-shrink: 0;
    }

    .bd-form {
        padding: 20px;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .bd-field {
        display: flex;
        flex-direction: column;
        gap: 6px;
        min-width: 0;
        margin: 0;
    }

    .bd-field--wide {
        grid-column: 1 / -1;
    }

    .bd-field > span,
    .bd-room-fieldset legend {
        font-size: 12.5px;
        font-weight: 700;
        color: #334155;
    }

    .bd-field input,
    .bd-field textarea {
        width: 100%;
        min-height: 44px;
        padding: 10px 13px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background: #ffffff;
        color: #0f172a;
        font-size: 14px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .bd-field input:focus,
    .bd-field textarea:focus {
        outline: none;
        border-color: #0f172a;
        box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.08);
    }

    .bd-field input:disabled {
        background: #f8fafc;
        color: #64748b;
        border-color: #e2e8f0;
        cursor: not-allowed;
    }

    .bd-room-fieldset {
        border: 0;
        padding: 0;
        margin: 0;
        min-width: 0;
    }

    .bd-room-picker {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
        margin-top: 8px;
        max-height: 280px;
        overflow-y: auto;
        padding-right: 4px;
    }

    .bd-room-chip {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background: #ffffff;
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .bd-room-chip:has(input:checked) {
        border-color: #0f172a;
        background: #f8fafc;
    }

    .bd-room-chip.is-unavailable {
        opacity: 0.55;
        cursor: not-allowed;
        background: #f8fafc;
    }

    .bd-room-chip input {
        width: 18px;
        height: 18px;
        min-height: 0;
        flex: 0 0 auto;
        accent-color: #0f172a;
    }

    .bd-room-chip > span {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .bd-room-chip strong {
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
    }

    .bd-room-chip small {
        font-size: 11.5px;
        color: #64748b;
    }

    .bd-callout {
        grid-column: 1 / -1;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 12px 14px;
        border-radius: 10px;
        font-size: 13px;
        line-height: 1.5;
        margin: 0;
    }

    .bd-callout--info {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        color: #334155;
    }

    .bd-callout--warn {
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #78350f;
    }

    .bd-callout--danger {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }

    .bd-callout i {
        flex-shrink: 0;
        margin-top: 2px;
    }

    .bd-form-footer {
        grid-column: 1 / -1;
        display: flex;
        justify-content: flex-end;
        padding-top: 6px;
        border-top: 1px solid #f1f5f9;
    }

    .bd-submit-btn {
        min-height: 44px;
        padding: 0 22px;
        border: 1px solid #0f172a;
        border-radius: 10px;
        background: #0f172a;
        color: #ffffff;
        font-size: 13.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .bd-submit-btn:hover {
        background: #1e293b;
    }

    .bd-room-list {
        padding: 8px 20px 14px;
    }

    .bd-room-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 0;
        border-bottom: 1px solid #f1f5f9;
    }

    .bd-room-row:last-child {
        border-bottom: 0;
        padding-bottom: 4px;
    }

    .bd-room-info {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
    }

    .bd-room-info strong {
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
    }

    .bd-room-info small {
        font-size: 12.5px;
        color: #64748b;
    }

    .bd-room-badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        border: 1px solid transparent;
        white-space: nowrap;
    }

    .bd-room-badge.is-available { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
    .bd-room-badge.is-occupied { background: #eff6ff; border-color: #bfdbfe; color: #1e40af; }
    .bd-room-badge.is-overdue { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
    .bd-room-badge.is-cleaning { background: #fffbeb; border-color: #fde68a; color: #92400e; }
    .bd-room-badge.is-maintenance { background: #f1f5f9; border-color: #cbd5e1; color: #475569; }

    .bd-ledger {
        padding: 14px 20px 18px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        font-size: 13.5px;
    }

    .bd-ledger-row {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 12px;
        color: #475569;
        font-variant-numeric: tabular-nums;
    }

    .bd-ledger-row > span {
        flex-shrink: 0;
        white-space: nowrap;
    }

    .bd-ledger-row strong {
        color: #0f172a;
        font-weight: 700;
        min-width: 0;
        overflow-wrap: anywhere;
        text-align: right;
    }

    .bd-ledger-row--total {
        margin-top: 4px;
        padding-top: 12px;
        border-top: 1px dashed #cbd5e1;
        color: #0f172a;
        font-weight: 700;
    }

    .bd-ledger-row--total strong {
        font-size: 16px;
    }

    .bd-cancel-card {
        background: #ffffff;
        border: 1px solid #fecaca;
        border-radius: 14px;
        overflow: hidden;
    }

    .bd-cancel-head {
        padding: 15px 20px;
        background: #fef2f2;
        border-bottom: 1px solid #fecaca;
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }

    .bd-cancel-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        background: #ffffff;
        border: 1px solid #fecaca;
        color: #b91c1c;
        display: grid;
        place-items: center;
        flex-shrink: 0;
        font-size: 15px;
    }

    .bd-cancel-head strong {
        display: block;
        font-size: 14.5px;
        font-weight: 800;
        color: #991b1b;
    }

    .bd-cancel-head small {
        display: block;
        margin-top: 2px;
        font-size: 12px;
        color: #7f1d1d;
        line-height: 1.45;
    }

    .bd-cancel-form {
        padding: 16px 20px 18px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .bd-cancel-form label {
        font-size: 12.5px;
        font-weight: 700;
        color: #334155;
    }

    .bd-cancel-form textarea {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background: #ffffff;
        color: #0f172a;
        font-size: 13.5px;
        resize: vertical;
    }

    .bd-cancel-form textarea:focus {
        outline: none;
        border-color: #b91c1c;
        box-shadow: 0 0 0 3px rgba(185, 28, 28, 0.1);
    }

    .bd-cancel-btn {
        min-height: 44px;
        border: 1px solid #b91c1c;
        border-radius: 10px;
        background: #ffffff;
        color: #b91c1c;
        font-size: 13.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .bd-cancel-btn:hover {
        background: #b91c1c;
        color: #ffffff;
    }

    @media (max-width: 1024px) {
        .bd-summary-strip {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .bd-summary-item:nth-child(2) {
            border-right: 0;
        }
        .bd-summary-item:nth-child(-n+2) {
            border-bottom: 1px solid #e2e8f0;
        }
        .bd-grid {
            grid-template-columns: 1fr;
        }
        .bd-room-picker {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 640px) {
        .bd-page {
            padding: 16px 14px 28px;
        }
        .bd-header-card {
            padding: 16px;
        }
        .bd-summary-strip {
            grid-template-columns: 1fr;
        }
        .bd-summary-item {
            border-right: 0;
            border-bottom: 1px solid #e2e8f0;
            padding: 14px 16px;
        }
        .bd-summary-item:last-child {
            border-bottom: 0;
        }
        .bd-form {
            grid-template-columns: 1fr;
            padding: 16px;
        }
        .bd-room-picker {
            grid-template-columns: 1fr;
        }
        .bd-submit-btn {
            width: 100%;
        }
    }
</style>

<main class="bd-page">
    <div class="bd-topbar">
        <a class="bd-back-link" href="{{ route($routePrefix.'.booking-calendar') }}">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <span>Lịch đặt phòng</span>
        </a>
        @if($firstRoomNumber)
            <a class="bd-map-link" href="{{ route($routePrefix.'.bookings', ['q' => $firstRoomNumber]) }}">
                <i class="bi bi-grid-3x3-gap" aria-hidden="true"></i>
                <span>Mở phòng {{ $firstRoomNumber }} trên sơ đồ</span>
            </a>
        @endif
    </div>

    <header class="bd-header-card">
        <div>
            <div class="bd-title-row">
                <h1>Booking #{{ $booking->id }}</h1>
                <span class="bd-status-pill is-{{ $booking->status }}">
                    <span class="bd-status-dot" aria-hidden="true"></span>
                    <span>{{ $statusLabels[$booking->status] ?? $booking->status }}</span>
                </span>
            </div>
            <div class="bd-subtitle">
                <span><i class="bi bi-person" aria-hidden="true"></i>{{ $booking->customer_name }}</span>
                <span><i class="bi bi-door-open" aria-hidden="true"></i>{{ $booking->rooms->map(fn ($r) => 'Phòng '.$r->room_number)->join(', ') ?: 'Chưa gán phòng' }}</span>
                @if($createdAtText)
                    <span><i class="bi bi-clock" aria-hidden="true"></i>Đặt lúc {{ $createdAtText }}</span>
                @endif
            </div>
        </div>

        <div class="bd-header-actions">
            @if($booking->status === 'confirmed')
                @include('staff.partials.booking-checkin-action', ['booking' => $booking, 'canCheckIn' => $canCheckIn, 'routePrefix' => $routePrefix])
            @endif
        </div>
    </header>

    <section class="bd-summary-strip" aria-label="Tóm tắt đặt phòng">
        <div class="bd-summary-item">
            <span class="bd-summary-label"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>Nhận phòng</span>
            <strong class="bd-summary-value">{{ $booking->check_in?->format('d/m/Y') }}</strong>
            @php
                $cfgCheckIn = \App\Services\CheckInConfig::checkInTimeLabel();
                $cfgEarly = \App\Services\CheckInConfig::earlyCheckInTimeLabel();
                $cfgEarlyEnd = sprintf('%02d:59', max(\App\Services\CheckInConfig::earlyCheckInHour(), \App\Services\CheckInConfig::checkInHour() - 1));
            @endphp
            <span class="bd-summary-caption">Từ {{ $cfgCheckIn }} (check-in sớm {{ $cfgEarly }} - {{ $cfgEarlyEnd }})</span>
        </div>
        <div class="bd-summary-item">
            <span class="bd-summary-label"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Trả phòng</span>
            <strong class="bd-summary-value">{{ $booking->check_out?->format('d/m/Y') }}</strong>
            <span class="bd-summary-caption">Trước {{ $booking->scheduledCheckoutAt()->format('H:i') }} · {{ $nights }} đêm</span>
        </div>
        <div class="bd-summary-item">
            <span class="bd-summary-label"><i class="bi bi-people" aria-hidden="true"></i>Khách lưu trú</span>
            <strong class="bd-summary-value">{{ $booking->adult_count }} người lớn</strong>
            <span class="bd-summary-caption">{{ $booking->child_count }} trẻ em</span>
        </div>
        <div class="bd-summary-item">
            <span class="bd-summary-label"><i class="bi bi-receipt" aria-hidden="true"></i>Tổng giá trị</span>
            <strong class="bd-summary-value">{{ number_format($totalWithLateFee, 0, ',', '.') }} đ</strong>
            <span class="bd-summary-caption">{{ $booking->isFullyPaid() ? 'Đã thanh toán đủ' : ($booking->isPaid() ? 'Đã đặt cọc' : 'Chưa thanh toán') }} · {{ $paymentMethodText }}</span>
        </div>
    </section>

    <div class="bd-grid">
        <section class="bd-card">
            <header class="bd-card-head">
                <div>
                    <h2>Thông tin đặt phòng</h2>
                    <p>{{ $canEdit ? 'Cập nhật thông tin liên hệ và chi tiết lưu trú của khách.' : 'Đơn đặt phòng đang ở trạng thái chỉ xem.' }}</p>
                </div>
                <span class="bd-card-icon" aria-hidden="true"><i class="bi bi-journal-text"></i></span>
            </header>

            <form class="bd-form" method="POST" action="{{ route($routePrefix.'.booking-calendar.update', $booking) }}">
                @csrf
                @method('PATCH')

                <label class="bd-field" for="booking-customer-name">
                    <span>Họ tên khách</span>
                    <input id="booking-customer-name" name="customer_name" value="{{ old('customer_name', $booking->customer_name) }}" required @disabled(!$canEdit)>
                </label>

                <label class="bd-field" for="booking-customer-phone">
                    <span>Số điện thoại</span>
                    <input id="booking-customer-phone" name="customer_phone" value="{{ old('customer_phone', $booking->customer_phone) }}" inputmode="tel" required @disabled(!$canEdit)>
                </label>

                <label class="bd-field bd-field--wide" for="booking-customer-email">
                    <span>Email liên hệ</span>
                    <input id="booking-customer-email" name="customer_email" type="email" value="{{ old('customer_email', $booking->customer_email) }}" placeholder="Không bắt buộc với khách vãng lai" @disabled(!$canEdit)>
                </label>

                @if($scheduleEditable)
                    <label class="bd-field" for="booking-check-in">
                        <span>Ngày nhận phòng</span>
                        <input id="booking-check-in" name="check_in" type="date" value="{{ old('check_in', $booking->check_in?->toDateString()) }}" required>
                    </label>

                    <label class="bd-field" for="booking-check-out">
                        <span>Ngày trả phòng</span>
                        <input id="booking-check-out" name="check_out" type="date" value="{{ old('check_out', $booking->check_out?->toDateString()) }}" required>
                    </label>

                    <label class="bd-field" for="booking-adults">
                        <span>Người lớn</span>
                        <input id="booking-adults" name="adult_count" type="number" min="1" value="{{ old('adult_count', $booking->adult_count) }}" required>
                    </label>

                    <label class="bd-field" for="booking-children">
                        <span>Trẻ em</span>
                        <input id="booking-children" name="child_count" type="number" min="0" value="{{ old('child_count', $booking->child_count) }}" required>
                    </label>

                    <fieldset class="bd-room-fieldset bd-field--wide">
                        <legend>Phòng áp dụng</legend>
                        <div class="bd-room-picker">
                            @foreach($allRooms as $room)
                                @php
                                    $selected = in_array($room->id, old('room_ids', $roomIds));
                                    $checkInForEdit = old('check_in', $booking->check_in?->toDateString() ?: now('Asia/Ho_Chi_Minh')->toDateString());
                                    $roomBookable = $room->isBookableForCheckIn($checkInForEdit);
                                @endphp
                                <label class="bd-room-chip {{ ! $roomBookable && ! $selected ? 'is-unavailable' : '' }}">
                                    <input type="checkbox" name="room_ids[]" value="{{ $room->id }}" @checked($selected) @disabled(! $roomBookable && ! $selected)>
                                    <span>
                                        <strong>Phòng {{ $room->room_number }}</strong>
                                        <small>{{ $room->roomType?->type_name }} · {{ $roomBookable ? 'Có thể gán' : 'Không sẵn sàng' }}</small>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @elseif($booking->isPaid() && $canEdit)
                    <p class="bd-callout bd-callout--warn">
                        <i class="bi bi-lock-fill" aria-hidden="true"></i>
                        <span>Booking đã thanh toán: chỉ cho phép cập nhật họ tên và thông tin liên hệ. Ngày lưu trú, phòng đã gán và thao tác hủy trực tiếp được khóa để đảm bảo đối soát thanh toán và hoàn tiền.</span>
                    </p>
                @endif

                @if($errors->any())
                    <div class="bd-callout bd-callout--danger" role="alert">
                        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                @if($canEdit)
                    <div class="bd-form-footer">
                        <button class="bd-submit-btn" type="submit">
                            <i class="bi bi-check2" aria-hidden="true"></i>
                            <span>Lưu thay đổi</span>
                        </button>
                    </div>
                @endif
            </form>
        </section>

        <aside class="bd-side">
            <section class="bd-card">
                <header class="bd-card-head">
                    <div>
                        <h2>Phòng đã gán</h2>
                        <p>{{ $booking->rooms->count() }} phòng thuộc đơn này</p>
                    </div>
                    <span class="bd-card-icon" aria-hidden="true"><i class="bi bi-door-open"></i></span>
                </header>
                <div class="bd-room-list">
                    @forelse($booking->rooms as $room)
                        @php
                            $roomStatusMeta = $roomStatusLabels[$room->status] ?? ['label' => $room->status, 'class' => 'is-maintenance'];
                        @endphp
                        <div class="bd-room-row">
                            <div class="bd-room-info">
                                <strong>Phòng {{ $room->room_number }} · Tầng {{ $room->floor }}</strong>
                                <small>{{ $room->roomType?->type_name ?: 'Hạng phòng tiêu chuẩn' }}@if($room->roomType?->price) · {{ number_format((float) $room->roomType->price, 0, ',', '.') }} đ/đêm @endif</small>
                            </div>
                            <span class="bd-room-badge {{ $roomStatusMeta['class'] }}">{{ $roomStatusMeta['label'] }}</span>
                        </div>
                    @empty
                        <p class="text-muted small py-2 mb-0">Booking chưa được gán phòng.</p>
                    @endforelse
                </div>
            </section>

            <section class="bd-card">
                <header class="bd-card-head">
                    <div>
                        <h2>Tóm tắt thanh toán</h2>
                        <p>{{ $paymentMethodText }}</p>
                    </div>
                    <span class="bd-card-icon" aria-hidden="true"><i class="bi bi-credit-card"></i></span>
                </header>
                <div class="bd-ledger">
                    <div class="bd-ledger-row">
                        <span>Tiền phòng ({{ $nights }} đêm)</span>
                        <strong>{{ number_format((float) $booking->total_price, 0, ',', '.') }} đ</strong>
                    </div>
                    @if($lateFee > 0)
                        <div class="bd-ledger-row">
                            <span>Phụ thu trả phòng trễ</span>
                            <strong style="color: #b45309;">+ {{ number_format($lateFee, 0, ',', '.') }} đ</strong>
                        </div>
                    @endif
                    <div class="bd-ledger-row">
                        <span>Đã thanh toán</span>
                        <strong style="color: #047857;">{{ number_format($paidAmount, 0, ',', '.') }} đ</strong>
                    </div>
                    <div class="bd-ledger-row bd-ledger-row--total">
                        <span>Còn phải thu</span>
                        <strong style="color: {{ $remainingAmount > 0 ? '#b91c1c' : '#047857' }};">{{ number_format($remainingAmount, 0, ',', '.') }} đ</strong>
                    </div>
                </div>
            </section>

            @if($booking->status === 'cancelled')
                <section class="bd-card">
                    <header class="bd-card-head">
                        <div>
                            <h2>Chi tiết hủy &amp; hoàn tiền</h2>
                            <p>{{ config('statuses.refund.'.$booking->refund_status, 'Không hoàn tiền') }}</p>
                        </div>
                        <span class="bd-card-icon" aria-hidden="true"><i class="bi bi-arrow-counterclockwise"></i></span>
                    </header>
                    <div class="bd-ledger">
                        <div class="bd-ledger-row">
                            <span>Thời điểm hủy</span>
                            <strong>{{ optional($booking->cancelled_at)->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') ?: 'Chưa ghi nhận' }}</strong>
                        </div>
                        <div class="bd-ledger-row">
                            <span>Lý do hủy</span>
                            <strong style="text-align: right;">{{ $booking->cancellation_reason ?: 'Không ghi lý do' }}</strong>
                        </div>
                        <div class="bd-ledger-row">
                            <span>Số tiền hoàn</span>
                            <strong>{{ number_format((float) $booking->refund_amount, 0, ',', '.') }} đ</strong>
                        </div>
                        @if($booking->refund_account_number || $booking->refund_bank_name)
                            <div class="bd-ledger-row">
                                <span>Tài khoản nhận hoàn</span>
                                <strong style="text-align: right;">{{ $booking->refund_bank_name }} · {{ $booking->refund_account_number }} ({{ $booking->refund_account_holder }})</strong>
                            </div>
                        @endif
                        @if($detailNonRefundReason)
                            <div class="bd-callout bd-callout--warn" style="margin-top: 4px;">
                                <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
                                <div>
                                    <strong style="display: block; font-size: 12.5px; margin-bottom: 2px;">Lý do không hoàn tiền:</strong>
                                    <span>{{ $detailNonRefundReason }}</span>
                                </div>
                            </div>
                        @endif
                    </div>
                </section>
            @endif

            @if($canCancelUnpaid)
                <section class="bd-cancel-card">
                    <div class="bd-cancel-head">
                        <span class="bd-cancel-icon" aria-hidden="true"><i class="bi bi-x-circle"></i></span>
                        <div>
                            <strong>Hủy đặt chỗ (chưa thanh toán)</strong>
                            <small>Chỉ áp dụng cho đơn chưa thanh toán để giải phóng phòng. Dữ liệu không bị xóa cứng và vẫn lưu lịch sử đối soát.</small>
                        </div>
                    </div>
                    <form class="bd-cancel-form" method="POST" action="{{ route($routePrefix.'.booking-calendar.destroy', $booking) }}" data-confirm="Hủy đặt chỗ chưa thanh toán #{{ $booking->id }}? Phòng sẽ được giải phóng ngay và lịch sử đơn vẫn được giữ.">
                        @csrf
                        @method('DELETE')
                        <label for="booking-cancel-reason">Lý do hủy đặt chỗ</label>
                        <textarea id="booking-cancel-reason" name="reason" rows="3" maxlength="500" placeholder="Ví dụ: Khách báo hủy qua điện thoại, hết hạn giữ chỗ tại quầy..."></textarea>
                        <button class="bd-cancel-btn" type="submit">
                            <i class="bi bi-x-circle" aria-hidden="true"></i>
                            <span>Hủy đặt chỗ này</span>
                        </button>
                    </form>
                </section>
            @endif
        </aside>
    </div>
</main>
@endsection
