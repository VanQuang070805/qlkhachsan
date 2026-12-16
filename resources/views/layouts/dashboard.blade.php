<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $detectedPortal = (
            in_array((int) request()->getPort(), [18082, 10802], true)
            || strtolower((string) (request()->header('X-Portal-Context') ?: config('services.portal.context', ''))) === 'admin'
            || str_contains(strtolower(request()->getHost()), 'admin')
            || (bool) session('admin_user_id')
            || request()->is('admin*')
        ) ? 'admin' : 'staff';
    @endphp
    @include('layouts.partials.portal-tab-session', ['portal' => $detectedPortal])
    <title>@yield('title','Vận hành · Rosaliza Hotel')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:ital,opsz,wght@0,6..12,400;0,6..12,600;0,6..12,700;0,6..12,800;1,6..12,400;1,6..12,700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    @vite(['resources/css/internal.css','resources/js/internal.js'])
    <style>
        :root {
            --ds-font: 'Nunito Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        body.internal-shell,
        body.internal-shell :is(h1, h2, h3, h4, h5, h6, p, a, span:not(.bi):not([class*="fa-"]), div, label, input, select, textarea, button, th, td, small, strong, b, li, dt, dd) {
            font-family: var(--ds-font) !important;
        }
        body.internal-shell :is(td, .rbac-row span, .notification-item span, .people-panel td div, .people-panel td small, .refund-workspace td, .refund-workspace p) {
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        body.internal-shell :is(th, .badge, .status-pill, .btn, .action-pill-btn, .wk-btn, .rbac-filter, .rbac-save, .schedule-status) {
            overflow-wrap: normal;
            word-break: normal;
        }
        body.internal-shell .report-select-pill {
            padding-right: 30px !important;
            min-width: 164px;
        }
        body.internal-shell .report-filter-field--search {
            flex: 0 1 auto !important;
        }
        body.internal-shell .report-search-input {
            width: 290px !important;
            max-width: 100% !important;
        }
        @media (min-width: 1025px) {
            body.internal-shell .booking-calendar-filter {
                grid-template-columns: minmax(230px, 300px) minmax(145px, 170px) minmax(145px, 170px) minmax(170px, 196px) auto;
                justify-content: start;
            }
        }
        @media (max-width: 768px) {
            body.internal-shell .report-filter-field--search .report-search-input {
                width: 100% !important;
                max-width: 100% !important;
            }
            body.internal-shell .report-filter-field--search:has(> span) .report-search-input {
                width: auto !important;
                max-width: 65% !important;
            }
        }
    </style>
    @stack('styles')
</head>
@php
    $internalUserId = session('staff_user_id') ?: session('auth_user_id');
    $internalUser = $internalUserId ? \App\Models\User::find($internalUserId) : null;
    $isAdmin = $internalUser?->isAdmin() ?? (session('user.role') === 'admin' || session('staff_user.role') === 'admin');
    $canViewRoomSchedule = $isAdmin || ($internalUser?->hasInternalPermission('bp_view_schedule') ?? false);
    $canCheckInOut = $isAdmin || ($internalUser?->hasInternalPermission('bp_checkin_checkout') ?? false);
    $canManageRefunds = $isAdmin || ($internalUser?->hasInternalPermission('tn_refund') ?? false);
    $canViewReports = $isAdmin || ($internalUser?->hasInternalPermission('rp_view_reports') ?? false);
@endphp
<body class="internal-shell {{ $isAdmin && !request()->routeIs('admin.dashboard','admin.reports','admin.bookings','admin.iot','admin.face-id.*','staff.bookings','staff.iot','staff.face-id.*') ? 'admin-tags' : '' }}" data-theme="light">
<div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>
<div class="workspace-shell">
<aside class="workspace-sidebar" id="workspaceSidebar">
    <nav class="sidebar-nav" style="padding-top: 14px;">
    @if($isAdmin)
        <div class="sidebar-section-label">BÁO CÁO &amp; PHÂN TÍCH</div>
        <a class="{{ request()->routeIs('admin.dashboard','admin.reports')?'is-active':'' }}" href="{{ route('admin.reports') }}"><i class="bi bi-grid-1x2" aria-hidden="true"></i><span>Tổng quan</span></a>
        
        <div class="sidebar-section-label">VẬN HÀNH KHÁCH SẠN</div>
        @if($canViewRoomSchedule)
            <a class="{{ request()->routeIs('admin.bookings','staff.bookings')?'is-active':'' }}" href="{{ route('admin.bookings') }}"><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i><span>Sơ đồ phòng</span></a>
            <a class="{{ request()->routeIs('admin.booking-calendar*','staff.booking-calendar*')?'is-active':'' }}" href="{{ route('admin.booking-calendar') }}"><i class="bi bi-calendar2-week" aria-hidden="true"></i><span>Lịch đặt phòng</span></a>
        @endif
        <a class="{{ request()->routeIs('admin.rooms.*','admin.room-types.*')?'is-active':'' }}" href="{{ route('admin.rooms.index') }}"><i class="bi bi-door-open" aria-hidden="true"></i><span>Phòng &amp; hạng phòng</span></a>
        <a class="{{ request()->routeIs('admin.iot','admin.face-id.*','staff.iot','staff.face-id.*')?'is-active':'' }}" href="{{ route('admin.iot') }}"><i class="bi bi-person-bounding-box" aria-hidden="true"></i><span>Face ID &amp; IoT</span></a>
        @if($canManageRefunds)
            <a class="{{ request()->routeIs('admin.cancellations','staff.cancellations')?'is-active':'' }}" href="{{ route('admin.cancellations') }}"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Hủy phòng &amp; hoàn tiền</span></a>
        @endif
        
        <div class="sidebar-section-label">QUẢN TRỊ HỆ THỐNG</div>
        <a class="{{ request()->routeIs('admin.users.*')?'is-active':'' }}" href="{{ route('admin.users.index') }}"><i class="bi bi-people"></i><span>Người dùng</span></a>
        <a class="{{ request()->routeIs('admin.roles.*')?'is-active':'' }}" href="{{ route('admin.roles.index') }}"><i class="bi bi-shield-check"></i><span>Phân quyền</span></a>
        <a class="{{ request()->routeIs('admin.price-settings.*')?'is-active':'' }}" href="{{ route('admin.price-settings.index') }}"><i class="bi bi-tags" aria-hidden="true"></i><span>Điều chỉnh giá</span></a>
        <a class="{{ request()->routeIs('admin.profile','staff.profile','receptionist.profile')?'is-active':'' }}" href="{{ route('admin.profile') }}"><i class="bi bi-person-circle" aria-hidden="true"></i><span>Hồ sơ cá nhân</span></a>
    @else
        @if($canViewReports)
            <div class="sidebar-section-label">BÁO CÁO &amp; PHÂN TÍCH</div>
            <a class="{{ request()->routeIs('staff.reports','admin.dashboard','admin.reports')?'is-active':'' }}" href="{{ route('staff.reports') }}"><i class="bi bi-grid-1x2" aria-hidden="true"></i><span>Báo cáo &amp; doanh thu</span></a>
        @endif
        @if($canViewRoomSchedule || $canCheckInOut || $canManageRefunds)
            <div class="sidebar-section-label">QUẦY LỄ TÂN</div>
        @endif
        @if($canViewRoomSchedule)
            <a class="{{ request()->routeIs('staff.bookings')?'is-active':'' }}" href="{{ route('staff.bookings') }}"><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i><span>Sơ đồ phòng</span></a>
            <a class="{{ request()->routeIs('staff.booking-calendar*')?'is-active':'' }}" href="{{ route('staff.booking-calendar') }}"><i class="bi bi-calendar2-week" aria-hidden="true"></i><span>Lịch đặt phòng</span></a>
        @endif
        @if($canCheckInOut)
            <a class="{{ request()->routeIs('staff.iot','staff.face-id.*')?'is-active':'' }}" href="{{ route('staff.iot') }}"><i class="bi bi-person-bounding-box" aria-hidden="true"></i><span>Face ID &amp; IoT</span></a>
        @endif
        @if($canManageRefunds)
            <a class="{{ request()->routeIs('staff.cancellations')?'is-active':'' }}" href="{{ route('staff.cancellations') }}"><i class="bi bi-arrow-counterclockwise"></i><span>Hủy phòng &amp; hoàn tiền</span></a>
        @endif
        
        <div class="sidebar-section-label">TÀI KHOẢN</div>
        <a class="{{ request()->routeIs('staff.profile','receptionist.profile')?'is-active':'' }}" href="{{ route('staff.profile') }}"><i class="bi bi-person-circle" aria-hidden="true"></i><span>Hồ sơ nhân viên</span></a>
    @endif
    </nav>
    @include('layouts.partials.internal-sidebar-footer')
</aside>
<section class="workspace-content">
    @include('layouts.partials.internal-topbar')
    <div class="staff-workspace">
        @unless(request()->routeIs('admin.cancellations', 'admin.profile', 'staff.cancellations', 'staff.profile', 'receptionist.profile'))
            @include('client.partials.flash')
        @endunless
        @yield('content')
    </div>
</section>
</div>
@include('layouts.partials.internal-tools')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>@stack('scripts')
</body></html>
