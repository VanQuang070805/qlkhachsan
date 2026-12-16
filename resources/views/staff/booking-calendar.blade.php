@extends('layouts.dashboard')

@section('title', 'Lịch đặt phòng · Rosaliza Hotel')
@section('page-title', 'Lịch đặt phòng')

@push('styles')
<style>
.booking-calendar-page {
    width: 100%;
    max-width: 1280px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 18px;
    padding-bottom: 40px;
}
body.internal-shell .booking-calendar-page .booking-calendar-head {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    flex-wrap: wrap !important;
    gap: 16px !important;
    padding: 22px 24px !important;
    margin: 0 !important;
    background: #ffffff !important;
    border: 1px solid #e2e8f0 !important;
    border-radius: 16px !important;
}
body.internal-shell .booking-calendar-page .booking-calendar-head h1 {
    margin: 0 !important;
    font-size: 1.35rem !important;
    font-weight: 700 !important;
    color: #0f172a !important;
    letter-spacing: -0.02em !important;
    line-height: 1.3 !important;
}
body.internal-shell .booking-calendar-page .booking-calendar-head p {
    display: block !important;
    margin: 4px 0 0 !important;
    font-size: 0.84rem !important;
    color: #64748b !important;
    line-height: 1.45 !important;
}
.schedule-room-map-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 40px;
    padding: 0 16px;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #0f172a !important;
    font-size: 0.84rem;
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
    transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}
.schedule-room-map-link:hover {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff !important;
}

/* Filter Bar */
body.internal-shell .booking-calendar-page .booking-calendar-filter {
    display: flex !important;
    flex-wrap: wrap !important;
    align-items: flex-end !important;
    gap: 12px !important;
    padding: 16px 20px !important;
    margin: 0 !important;
    background: #ffffff !important;
    border: 1px solid #e2e8f0 !important;
    border-radius: 14px !important;
}
.booking-calendar-filter label {
    display: flex;
    flex-direction: column;
    gap: 5px;
    margin: 0;
    min-width: 0;
}
.booking-calendar-filter label > span:first-child {
    font-size: 0.74rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #64748b;
}
.booking-calendar-filter .schedule-search-field {
    flex: 1 1 260px;
    max-width: 340px;
}
.schedule-input-wrap {
    position: relative;
    display: flex;
    align-items: center;
}
.schedule-input-wrap i {
    position: absolute;
    left: 12px;
    color: #94a3b8;
    font-size: 0.86rem;
    pointer-events: none;
}
.schedule-input-wrap input {
    padding-left: 34px !important;
}
.booking-calendar-filter input,
.booking-calendar-filter select {
    height: 38px;
    padding: 0 12px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    background: #ffffff;
    color: #0f172a;
    font-size: 0.84rem;
    outline: none;
    transition: border-color 0.15s ease;
}
.booking-calendar-filter input[type="date"] {
    width: 154px;
}
.booking-calendar-filter select {
    min-width: 176px;
}
.booking-calendar-filter input:focus,
.booking-calendar-filter select:focus {
    border-color: #0f172a;
}
.schedule-filter-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-left: auto;
}
.schedule-filter-actions button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 38px;
    padding: 0 16px;
    border: 1px solid #0f172a;
    border-radius: 10px;
    background: #0f172a;
    color: #ffffff;
    font-size: 0.84rem;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.15s ease;
}
.schedule-filter-actions button:hover {
    background: #1e293b;
}
.schedule-filter-actions a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    background: #ffffff;
    color: #475569;
    text-decoration: none;
    transition: background-color 0.15s ease, color 0.15s ease;
}
.schedule-filter-actions a:hover {
    background: #f1f5f9;
    color: #0f172a;
}
.schedule-alert {
    padding: 12px 16px;
    border-radius: 12px;
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #991b1b;
    font-size: 0.84rem;
    font-weight: 600;
}

/* Results Panel */
.booking-schedule-panel {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    overflow: hidden;
}
body.internal-shell .booking-calendar-page .booking-schedule-panel > header {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    flex-wrap: wrap !important;
    gap: 12px !important;
    padding: 18px 24px !important;
    border-bottom: 1px solid #edf2f7 !important;
    background: #ffffff !important;
}
.booking-schedule-panel > header h2 {
    margin: 0;
    font-size: 1.02rem;
    font-weight: 700;
    color: #0f172a;
}
.booking-schedule-panel > header > div > span {
    display: block;
    margin-top: 3px;
    font-size: 0.8rem;
    color: #64748b;
    font-variant-numeric: tabular-nums;
}
.schedule-today {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 999px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    color: #334155;
    font-size: 0.78rem;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
}

/* Desktop Table */
.schedule-table-wrap {
    width: 100%;
    overflow-x: auto;
}
.schedule-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
}
.schedule-table th {
    padding: 12px 20px;
    background: #f8fafc;
    border-bottom: 1px solid #edf2f7;
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748b;
    text-align: left;
    white-space: nowrap;
}
.schedule-table td {
    padding: 14px 20px;
    border-bottom: 1px solid #f1f5f9;
    color: #1e293b;
    font-size: 0.85rem;
    vertical-align: middle;
}
.schedule-table tbody tr:last-child td {
    border-bottom: none;
}
.schedule-table tbody tr.schedule-clickable-row {
    cursor: pointer;
    transition: background-color 0.14s ease;
}
.schedule-table tbody tr.schedule-clickable-row:hover td {
    background: #f8fafc;
}
.schedule-table td strong {
    display: block;
    color: #0f172a;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
}
.schedule-table td small {
    display: block;
    margin-top: 2px;
    color: #64748b;
    font-size: 0.76rem;
}
.schedule-booking-link {
    display: inline-block;
    font-weight: 700;
    color: #0f172a;
    text-decoration: none;
    font-variant-numeric: tabular-nums;
}
.schedule-booking-link:hover {
    text-decoration: underline;
}
.schedule-room-list {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
}
.schedule-room {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 3px 9px;
    border-radius: 7px;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    color: #334155;
    font-size: 0.78rem;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}
.schedule-room.is-ready {
    background: #ecfdf5;
    border-color: #a7f3d0;
    color: #065f46;
}
.schedule-status {
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 600;
    white-space: nowrap;
}
.schedule-status.is-pending { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
.schedule-status.is-confirmed { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
.schedule-status.is-checked_in { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
.schedule-status.is-completed { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
.schedule-status.is-cancelled { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }

.schedule-checkin-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 34px;
    padding: 0 12px;
    border: 1px solid #0f172a;
    border-radius: 8px;
    background: #0f172a;
    color: #ffffff;
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
    transition: background-color 0.15s ease;
}
.schedule-checkin-button:hover {
    background: #1e293b;
}
.schedule-action-note {
    font-size: 0.78rem;
    color: #64748b;
    font-weight: 500;
}

/* Empty State & Pagination */
.schedule-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 48px 20px;
    text-align: center;
    color: #64748b;
}
.schedule-empty i {
    font-size: 1.75rem;
    color: #94a3b8;
    margin-bottom: 4px;
}
.schedule-empty strong {
    color: #0f172a;
    font-size: 0.94rem;
}
.schedule-empty span {
    font-size: 0.82rem;
}
.schedule-pagination {
    padding: 14px 24px;
    border-top: 1px solid #edf2f7;
    background: #ffffff;
}

/* Mobile List */
.schedule-mobile-list {
    display: none;
    flex-direction: column;
    gap: 12px;
    padding: 14px;
}
.schedule-mobile-list article {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    cursor: pointer;
}
.schedule-mobile-list article > header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
}
.schedule-mobile-list article > header > div {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
}
.schedule-mobile-list article > header > div > span {
    font-size: 0.78rem;
    color: #64748b;
}
.schedule-mobile-list article dl {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px 12px;
    margin: 0;
    padding: 10px 12px;
    background: #f8fafc;
    border-radius: 10px;
    border: 1px solid #edf2f7;
}
.schedule-mobile-list article dt {
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #64748b;
}
.schedule-mobile-list article dd {
    margin: 2px 0 0;
    font-size: 0.82rem;
    font-weight: 600;
    color: #0f172a;
    font-variant-numeric: tabular-nums;
}
.schedule-mobile-list article footer {
    display: flex;
    justify-content: flex-end;
}
.schedule-mobile-list article footer .schedule-checkin-button {
    width: 100%;
    height: 38px;
}

@media (max-width: 860px) {
    body.internal-shell .booking-calendar-page .booking-calendar-head {
        padding: 16px !important;
    }
    body.internal-shell .booking-calendar-page .booking-calendar-filter {
        padding: 14px 16px !important;
    }
    .booking-calendar-filter .schedule-search-field,
    .booking-calendar-filter label {
        flex: 1 1 100%;
        max-width: none;
    }
    .booking-calendar-filter input[type="date"],
    .booking-calendar-filter select {
        width: 100%;
    }
    .schedule-filter-actions {
        width: 100%;
        margin-left: 0;
    }
    .schedule-filter-actions button {
        flex: 1 1 auto;
    }
    .booking-schedule-panel > header,
    .schedule-pagination {
        padding: 14px 16px;
    }
    .schedule-table-wrap {
        display: none;
    }
    .schedule-mobile-list {
        display: flex;
    }
}
</style>
@endpush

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
@endphp

<main class="booking-calendar-page">
    <header class="booking-calendar-head">
        <div>
            <h1>Lịch đặt phòng</h1>
            <p>Tìm theo khách, mã booking hoặc số phòng và xử lý khách đến trong ngày.</p>
        </div>
        <a class="schedule-room-map-link" href="{{ route($routePrefix.'.bookings') }}">
            <i class="bi bi-grid-3x3-gap" aria-hidden="true"></i>
            Sơ đồ phòng
        </a>
    </header>

    <form class="booking-calendar-filter" method="GET" action="{{ route($routePrefix.'.booking-calendar') }}" role="search">
        <label class="schedule-search-field" for="schedule-search">
            <span>Tìm kiếm</span>
            <span class="schedule-input-wrap">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input id="schedule-search" name="q" type="search" value="{{ $search }}" placeholder="Tên khách, SĐT, mã đơn, số phòng…">
            </span>
        </label>
        <label for="schedule-from">
            <span>Từ ngày</span>
            <input id="schedule-from" name="from" type="date" value="{{ $from }}">
        </label>
        <label for="schedule-to">
            <span>Đến ngày</span>
            <input id="schedule-to" name="to" type="date" value="{{ $to }}">
        </label>
        <label for="schedule-status">
            <span>Trạng thái</span>
            <select id="schedule-status" name="status">
                <option value="">Tất cả trạng thái</option>
                @foreach($statusLabels as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <div class="schedule-filter-actions">
            <button type="submit"><i class="bi bi-funnel" aria-hidden="true"></i><span>Lọc</span></button>
            <a href="{{ route($routePrefix.'.booking-calendar') }}" aria-label="Xóa bộ lọc" title="Xóa bộ lọc"><i class="bi bi-x-lg" aria-hidden="true"></i></a>
        </div>
    </form>

    @if($errors->any())
        <div class="schedule-alert" role="alert">Khoảng ngày hoặc nội dung tìm kiếm chưa hợp lệ.</div>
    @endif

    <section class="booking-schedule-panel" aria-labelledby="booking-schedule-results">
        <header>
            <div>
                <h2 id="booking-schedule-results">Danh sách lưu trú</h2>
                <span>{{ $bookings->total() }} booking trong khoảng {{ \Carbon\Carbon::parse($from)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($to)->format('d/m/Y') }}</span>
            </div>
            <span class="schedule-today"><i class="bi bi-calendar-check" aria-hidden="true"></i>{{ now('Asia/Ho_Chi_Minh')->format('d/m/Y') }}</span>
        </header>

        @if($bookings->isEmpty())
            <div class="schedule-empty">
                <i class="bi bi-calendar2-x" aria-hidden="true"></i>
                <strong>Không tìm thấy lịch đặt phòng</strong>
                <span>Thử đổi từ khóa, trạng thái hoặc khoảng ngày.</span>
            </div>
        @else
            <div class="schedule-table-wrap">
                <table class="schedule-table">
                    <thead>
                        <tr>
                            <th>Booking</th>
                            <th>Khách hàng</th>
                            <th>Phòng</th>
                            <th>Kỳ nghỉ</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($bookings as $booking)
                        <tr class="schedule-clickable-row" data-booking-url="{{ route($routePrefix.'.booking-calendar.show', $booking) }}" tabindex="0" aria-label="Mở booking #{{ $booking->id }} của {{ $booking->customer_name }}">
                            <td><a class="schedule-booking-link" href="{{ route($routePrefix.'.booking-calendar.show', $booking) }}">#{{ $booking->id }}</a><small>{{ ucfirst($booking->payment_method ?: '-') }} · {{ $booking->payment_status === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán' }}</small></td>
                            <td><strong>{{ $booking->customer_name }}</strong><small>{{ $booking->customer_phone ?: $booking->customer_email ?: 'Chưa có liên hệ' }}</small></td>
                            <td>
                                <div class="schedule-room-list">
                                    @forelse($booking->rooms as $room)
                                        <span class="schedule-room {{ $room->status === \App\Models\Room::STATUS_AVAILABLE ? 'is-ready' : '' }}">{{ $room->room_number }}</span>
                                    @empty
                                        <span>-</span>
                                    @endforelse
                                </div>
                            </td>
                            <td><strong>{{ $booking->check_in?->format('d/m/Y') }}</strong><small>đến {{ $booking->check_out?->format('d/m/Y') }}</small></td>
                            <td><span class="schedule-status is-{{ $booking->status }}">{{ $statusLabels[$booking->status] ?? $booking->status }}</span></td>
                            <td>@include('staff.partials.booking-checkin-action', ['booking' => $booking, 'canCheckIn' => $canCheckIn, 'routePrefix' => $routePrefix])</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="schedule-mobile-list">
                @foreach($bookings as $booking)
                    <article class="schedule-clickable-row" data-booking-url="{{ route($routePrefix.'.booking-calendar.show', $booking) }}" tabindex="0" aria-label="Mở booking #{{ $booking->id }} của {{ $booking->customer_name }}">
                        <header>
                            <div><a class="schedule-booking-link" href="{{ route($routePrefix.'.booking-calendar.show', $booking) }}">#{{ $booking->id }} · {{ $booking->customer_name }}</a><span>{{ $booking->customer_phone ?: $booking->customer_email ?: 'Chưa có liên hệ' }}</span></div>
                            <span class="schedule-status is-{{ $booking->status }}">{{ $statusLabels[$booking->status] ?? $booking->status }}</span>
                        </header>
                        <dl>
                            <div><dt>Phòng</dt><dd>{{ $booking->rooms->pluck('room_number')->join(', ') ?: '-' }}</dd></div>
                            <div><dt>Nhận</dt><dd>{{ $booking->check_in?->format('d/m/Y') }}</dd></div>
                            <div><dt>Trả</dt><dd>{{ $booking->check_out?->format('d/m/Y') }}</dd></div>
                            <div><dt>Thanh toán</dt><dd>{{ $booking->payment_status === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán' }}</dd></div>
                        </dl>
                        <footer>@include('staff.partials.booking-checkin-action', ['booking' => $booking, 'canCheckIn' => $canCheckIn, 'routePrefix' => $routePrefix])</footer>
                    </article>
                @endforeach
            </div>

            <footer class="schedule-pagination">
                {{ $bookings->links('pagination.royal') }}
            </footer>
        @endif
    </section>
</main>
@endsection
