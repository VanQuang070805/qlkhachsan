@extends('layouts.dashboard')
@section('title', 'Sơ đồ phòng · Rosaliza Hotel')
@section('page-title', 'Sơ đồ phòng')

@section('content')
@php
    $routePrefix = request()->is('admin*') ? 'admin' : 'staff';
    $allFloors = array_keys($floors);
    sort($allFloors, SORT_NUMERIC);

    $uniqueTypes = [];
    $uniqueCapacities = [];
    $counts = [
        'available' => 0,
        'occupied' => 0,
        'cleaning' => 0,
        'booked' => 0,
        'maintenance' => 0,
        'overdue' => 0,
    ];

    foreach ($floors as $floor => $rooms) {
        foreach ($rooms as $room) {
            $uniqueTypes[$room['room_type_id']] = $room['type_name'];
            $uniqueCapacities[] = $room['max_guests'];
            
            $uiStatus = match(true) {
                                $room['status'] === 'available' && (int) $room['has_today_booking'] > 0 => 'booked',
                                default => $room['status'],
                            };
            if (isset($counts[$uiStatus])) {
                $counts[$uiStatus]++;
            }
            
        }
    }
    asort($uniqueTypes);
    $uniqueCapacities = array_unique($uniqueCapacities);
    sort($uniqueCapacities);
@endphp

<!-- html5-qrcode library for camera scanning -->
<style>
    /* =========================================================================
       STAFF OPERATIONS CONSOLE — MACOS CUPERTINO & QUIET LUXURY
       ========================================================================= */

    /* Quick Operations & Toolbar (Two-Tier Layout) */
    .operations-container {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-bottom: 20px;
    }
    
    .operations-tier-1 {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .operations-search-box {
        display: flex;
        align-items: center;
        gap: 10px;
        flex: 0 1 350px;
        width: 350px;
        max-width: 100%;
        min-height: 44px;
        padding: 0 16px;
        border: 1px solid rgba(0, 0, 0, 0.08);
        border-radius: 999px;
        background: #ffffff;
        color: #0f172a;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .operations-search-box:focus-within {
        border-color: #64748b;
        box-shadow: none;
    }
    .operations-search-box i {
        color: #94a3b8;
        font-size: 0.9rem;
    }
    .operations-search-box input {
        flex: 1;
        min-width: 0;
        border: none !important;
        outline: none !important;
        background: transparent !important;
        color: #0f172a !important;
        font-size: 0.85rem;
        font-weight: 500;
        box-shadow: none !important;
        padding: 0;
    }
    .operations-search-box input::placeholder {
        color: #94a3b8;
    }

    .operations-quick-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    /* macOS Cupertino Action Pills */
    .action-pill-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 42px;
        margin: 0;
        padding: 0 18px;
        border-radius: 999px;
        font-size: 0.82rem;
        font-weight: 600;
        line-height: 1.2;
        white-space: nowrap;
        cursor: pointer;
        transition: all 0.18s ease;
        text-decoration: none;
    }
    .action-pill-btn .form-check-input {
        margin: 0 !important;
        float: none !important;
        width: 15px;
        height: 15px;
        flex-shrink: 0;
        align-self: center;
        position: relative;
        top: -0.5px;
        cursor: pointer;
    }
    .action-pill-btn > span {
        display: inline-flex;
        align-items: center;
        line-height: 1;
    }
    .action-pill-btn.btn-obsidian {
        background: #070709;
        color: #ffffff !important;
        border: 1px solid #070709;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
    }
    .action-pill-btn.btn-obsidian:hover {
        background: #1e1e24;
        border-color: #1e1e24;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.16);
    }
    .action-pill-btn.btn-white {
        background: #ffffff;
        color: #0f172a !important;
        border: 1px solid rgba(0, 0, 0, 0.08);
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
    }
    .action-pill-btn.btn-white:hover {
        background: #f8fafc;
        border-color: rgba(0, 0, 0, 0.14);
        transform: translateY(-1px);
    }
    .action-pill-btn .action-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 18px;
        height: 18px;
        padding: 0 6px;
        border-radius: 999px;
        background: #ef4444;
        color: #ffffff;
        font-size: 0.68rem;
        font-weight: 700;
    }

    /* Tier 2: Status Pills & Filters Strip */
    .operations-tier-2 {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        padding: 8px 12px;
        background: #ffffff;
        border: 1px solid rgba(0, 0, 0, 0.06);
        border-radius: 16px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.01);
    }

    .status-segmented-group {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .legend-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-height: 36px;
        padding: 0 14px;
        border-radius: 999px;
        border: 1px solid rgba(0, 0, 0, 0.06);
        background: #f8fafc;
        color: #475569;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        user-select: none;
        transition: all 0.16s ease;
    }
    .legend-badge:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .legend-badge.active-filter {
        background: #070709 !important;
        color: #ffffff !important;
        border-color: #070709 !important;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15) !important;
    }
    .legend-badge .status-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
    }
    .legend-badge.active-filter .status-dot {
        box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.4);
    }
    .legend-badge strong {
        font-variant-numeric: tabular-nums;
        font-size: 0.76rem;
        opacity: 0.85;
    }
    .dot-available { background: #10b981; }
    .dot-occupied { background: #0071e3; }
    .dot-cleaning { background: #f59e0b; }

    .filter-dropdowns-group {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .filter-select {
        min-height: 36px;
        padding: 0 12px;
        border-radius: 999px;
        border: 1px solid rgba(0, 0, 0, 0.08);
        background: #ffffff;
        color: #334155;
        font-size: 0.78rem;
        font-weight: 500;
        outline: none;
        cursor: pointer;
        transition: border-color 0.15s;
    }
    .filter-select:focus {
        border-color: #64748b;
        box-shadow: none;
        outline: none;
    }
    .btn-reset-filters {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        min-height: 36px;
        padding: 0 12px;
        border-radius: 999px;
        border: 1px solid rgba(0, 0, 0, 0.08);
        background: #ffffff;
        color: #64748b;
        font-size: 0.78rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.15s;
    }
    .btn-reset-filters:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    /* Floor Section & Scrollable Container */
    .room-grid-container-scrollable {
        max-height: calc(100vh - 230px);
        overflow-y: auto;
        overscroll-behavior: contain;
        padding-right: 6px;
    }
    .floor-section {
        margin-bottom: 24px;
        background: #ffffff;
        border: 1px solid rgba(0, 0, 0, 0.06);
        border-radius: 20px;
        padding: 20px;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.01);
    }
    .floor-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 16px;
        padding-bottom: 12px;
        border-bottom: 1px solid rgba(0, 0, 0, 0.05);
    }
    .floor-title {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.95rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }
    .floor-title i {
        color: #0071e3;
        font-size: 1rem;
    }
    .floor-counter {
        font-size: 0.75rem;
        font-weight: 600;
        color: #64748b;
        background: #f1f5f9;
        padding: 4px 10px;
        border-radius: 999px;
    }

    /* =========================================================================
       MACOS CUPERTINO ROOM CARDS
       ========================================================================= */
    .rooms-five-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 14px;
        width: 100%;
        margin-bottom: 8px;
    }
    @media (max-width: 1399.98px) {
        .rooms-five-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    @media (max-width: 991.98px) {
        .rooms-five-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 575.98px) {
        .rooms-five-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 8px !important;
        }
        .room-card {
            padding: 8px 10px !important;
            border-radius: 12px !important;
        }
        .room-number {
            font-size: 1rem !important;
        }
        .room-type-name {
            font-size: 0.72rem !important;
        }
        .room-capacity {
            font-size: 0.68rem !important;
        }
        .room-guest-chip,
        .room-ready-chip {
            font-size: 0.68rem !important;
            padding: 2px 6px !important;
        }
    }
    .room-card-wrapper {
        margin-bottom: 14px;
        width: 100%;
        min-width: 0;
    }
    .room-card {
        background: #ffffff;
        border: 1px solid rgba(0, 0, 0, 0.08);
        border-radius: 16px;
        padding: 14px 16px;
        min-height: 128px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        cursor: pointer;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
        user-select: none;
    }
    .room-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.06);
        border-color: rgba(0, 0, 0, 0.14);
    }
    .room-card.selected {
        outline: none !important;
        border-color: #0071e3 !important;
        box-shadow: 0 0 0 2px rgba(0, 113, 227, 0.2) !important;
        transform: translateY(-2px);
    }

    /* Card Header */
    .room-card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }
    .room-number {
        font-size: 1.35rem;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        font-variant-numeric: tabular-nums;
        margin: 0;
        line-height: 1.1;
    }

    /* High-contrast Cupertino Status Badges */
    .room-status-badge {
        display: inline-flex;
        align-items: center;
        flex: 0 0 auto;
        gap: 5px;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 0.68rem;
        font-weight: 600;
        letter-spacing: -0.01em;
        line-height: 1.2;
        max-width: 100%;
        white-space: nowrap;
    }
    .badge-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
    }
    
    /* Status-specific badge colors */
    .badge-status-available {
        background: #d1fae5 !important;
        color: #065f46 !important;
        border: 1.5px solid #34d399 !important;
        font-weight: 700 !important;
    }
    .badge-status-available .badge-dot {
        background: #059669 !important;
        border-radius: 50% !important;
        aspect-ratio: 1/1 !important;
        flex-shrink: 0 !important;
    }

    .room-cleaning-request-tag {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 8px;
        border: 1px solid #fed7aa;
        border-radius: 999px;
        background: #fff7ed;
        color: #9a3412;
        font-size: .68rem;
        font-weight: 650;
    }

    .badge-status-occupied {
        background: #eff6ff;
        color: #1e40af;
        border: 1px solid rgba(59, 130, 246, 0.22);
    }
    .badge-status-occupied .badge-dot { background: #0071e3; }

    .badge-status-booked {
        background: #f5f3ff;
        color: #5b21b6;
        border: 1px solid rgba(139, 92, 246, 0.22);
    }
    .badge-status-booked .badge-dot { background: #8b5cf6; }

    .badge-status-cleaning {
        background: #fffbeb;
        color: #92400e;
        border: 1px solid rgba(245, 158, 11, 0.22);
    }
    .badge-status-cleaning .badge-dot { background: #f59e0b; }

    .badge-status-booked {
        background: #f5f3ff;
        color: #5b21b6;
        border: 1px solid rgba(139, 92, 246, 0.22);
    }
    .badge-status-booked .badge-dot { background: #8b5cf6; }

    .badge-status-overdue {
        background: #fef2f2;
        color: #991b1b;
        border: 1px solid rgba(239, 68, 68, 0.22);
    }
    .badge-status-overdue .badge-dot { background: #ef4444; }

    .badge-status-maintenance {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid rgba(100, 116, 139, 0.22);
    }
    .badge-status-maintenance .badge-dot { background: #64748b; }

    /* Card Mid: Type & Capacity */
    .room-card-mid {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin: 6px 0 8px;
    }
    .room-type-name {
        font-size: 0.78rem;
        font-weight: 600;
        color: #334155;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 65%;
    }
    .room-capacity {
        font-size: 0.72rem;
        color: #64748b;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin: 0;
    }

    /* Card Bottom: Guest chip or Ready chip */
    .room-card-bottom {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }
    .room-guest-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.72rem;
        font-weight: 600;
        color: #1e40af;
        background: #eff6ff;
        padding: 3px 8px;
        border-radius: 6px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }
    .room-ready-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.7rem;
        font-weight: 500;
        color: #059669;
    }
    .room-booking-alert-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.68rem;
        font-weight: 600;
        color: #b91c1c;
        background: #fef2f2;
        padding: 2px 6px;
        border-radius: 6px;
    }

    /* QR Target corners & Camera Animation */
    .qr-scan-viewport-container #qr-reader video {
        object-fit: cover !important;
        width: 100% !important;
        height: 100% !important;
        border-radius: 14px;
    }
    .qr-target-box {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 70%;
        height: 70%;
        pointer-events: none;
        box-sizing: border-box;
    }
    .qr-target-box .corner {
        position: absolute;
        width: 30px;
        height: 30px;
        border: 4px solid #0071e3;
        box-sizing: border-box;
    }
    .qr-target-box .corner.top-left { top: 0; left: 0; border-right: none; border-bottom: none; border-top-left-radius: 8px; }
    .qr-target-box .corner.top-right { top: 0; right: 0; border-left: none; border-bottom: none; border-top-right-radius: 8px; }
    .qr-target-box .corner.bottom-left { bottom: 0; left: 0; border-right: none; border-top: none; border-bottom-left-radius: 8px; }
    .qr-target-box .corner.bottom-right { bottom: 0; right: 0; border-left: none; border-top: none; border-bottom-right-radius: 8px; }
    .qr-scan-actions {
        display: flex;
        justify-content: center;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        width: 100%;
        max-width: 380px;
        margin: 0 auto;
    }
    .qr-scan-action {
        min-height: 44px;
        min-width: 176px;
        padding: 0 20px;
        border: 1px solid rgba(15, 23, 42, 0.18);
        border-radius: 12px;
        background: #ffffff;
        color: #0f172a;
        font-size: 0.84rem;
        font-weight: 650;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        cursor: pointer;
    }
    .qr-scan-action:hover,
    .qr-scan-action:focus-visible {
        border-color: #64748b;
        background: #f8fafc;
        outline: none;
        box-shadow: none;
    }
    .qr-scan-action[aria-pressed="true"] {
        background: #070709;
        border-color: #070709;
        color: #ffffff;
    }
    .qr-scan-action[hidden] {
        display: none !important;
    }
    .qr-scan-help {
        max-width: 380px;
        margin: 10px auto 0;
        color: #475569;
        font-size: 0.78rem;
        line-height: 1.5;
        text-align: left;
    }
    #qr-scan-status {
        min-height: 20px;
        color: #334155;
        font-size: 0.78rem;
        margin-top: 8px;
    }
    @media (max-width: 420px) {
        .qr-scan-actions {
            grid-template-columns: 1fr;
        }
    }

    /* Right Detail Drawer Styling */
    .staff-workspace .right-panel {
        background: #ffffff !important;
        border-left: 1px solid rgba(0, 0, 0, 0.08) !important;
        box-shadow: -10px 0 30px rgba(0, 0, 0, 0.05) !important;
        padding: 24px;
    }
    .detail-img {
        width: 100%;
        height: 180px;
        object-fit: cover;
        border-radius: 14px;
        margin-bottom: 20px;
        background: #f1f5f9;
    }
    .detail-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        font-size: 0.85rem;
    }
    .detail-label {
        color: #64748b;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .detail-value {
        font-weight: 600;
        color: #0f172a;
        text-align: right;
    }
.staff-room-layout { display: grid; grid-template-columns: 165px minmax(0, 1fr); gap: 16px; align-items: start; }
.staff-floor-nav { position: sticky; top: 90px; padding: 14px; border: 1px solid #e4eaf1; border-radius: 14px; background: #fff; }
.staff-floor-nav h2 { margin: 0 0 10px; font-size: 13px; font-weight: 700; color: #475569; }
.staff-floor-list { display: grid; gap: 6px; }
.staff-floor-list button { display: flex; align-items: center; justify-content: space-between; gap: 10px; min-height: 44px; width: 100%; padding: 8px 10px; border: 1px solid transparent; border-radius: 9px; background: transparent; color: #34445b; text-align: left; font-size: 13px; }
.staff-floor-list button:hover { background: #f1f5fb; }
.staff-floor-list button.is-active { background: #eaf1ff; border-color: #b8cfff; color: #174eb8; font-weight: 700; }
.staff-floor-list button:focus-visible { outline: 3px solid #4880ff; outline-offset: 2px; }
.staff-floor-list small { color: inherit; opacity: .8; }
.staff-room-results { min-width: 0; }
.staff-room-empty { padding: 32px 18px; border: 1px dashed #cbd5e1; border-radius: 12px; color: #64748b; text-align: center; }
@media (max-width: 768px) {
  .staff-room-layout { grid-template-columns: minmax(0, 1fr); gap: 10px; }
  .staff-floor-nav { position: static; padding: 10px; }
  .staff-floor-list {
    display: flex;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    gap: 8px;
    padding-bottom: 4px;
    scrollbar-width: none;
  }
  .staff-floor-list::-webkit-scrollbar { display: none; }
  .staff-floor-list button { width: auto; flex: 0 0 auto; white-space: nowrap; }

  /* Mobile App Cupertino Operations Toolbar */
  .operations-tier-1 {
    flex-direction: column;
    align-items: stretch;
    gap: 10px;
  }
  .operations-search-box {
    flex: 1 1 100%;
    width: 100%;
    min-width: 100%;
  }
  .operations-quick-actions {
    display: flex;
    flex-wrap: nowrap;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    gap: 8px;
    padding-bottom: 4px;
    scrollbar-width: none;
  }
  .operations-quick-actions::-webkit-scrollbar { display: none; }
  .action-pill-btn {
    flex: 0 0 auto;
    white-space: nowrap;
  }

  .operations-tier-2 {
    flex-direction: column;
    align-items: stretch;
    gap: 10px;
    padding: 10px;
  }
  .status-segmented-group {
    display: flex;
    flex-wrap: nowrap;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    gap: 6px;
    padding-bottom: 4px;
    scrollbar-width: none;
  }
  .status-segmented-group::-webkit-scrollbar { display: none; }
  .legend-badge {
    flex: 0 0 auto;
    white-space: nowrap;
  }
  .filter-dropdowns-group {
    display: grid;
    grid-template-columns: 1fr 1fr auto;
    gap: 8px;
    width: 100%;
  }
  .filter-select {
    width: 100%;
    font-size: 16px; /* Stop iOS Safari auto-zoom */
  }
}
</style>

<!-- Main Center Column -->
<main class="main-content">
    <div class="operations-container" aria-label="Tìm và quản lý phòng">
        <!-- Tier 1: Search & Quick Action Buttons -->
        <div class="operations-tier-1">
            <div class="operations-search-box">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <input type="search" id="search-input" placeholder="Tìm số phòng, tên khách, SĐT hoặc mã đơn…" oninput="debounceFilterRooms()" aria-label="Tìm kiếm phòng và khách hàng">
            </div>

            <div class="operations-quick-actions">
                @if($permissions['bp_checkin_checkout'])
                    <button type="button" id="open-qr-scanner-btn" class="action-pill-btn btn-obsidian" onclick="openQRScannerModal()">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0;">
                            <path d="M3 7V5a2 2 0 0 1 2-2h2"/>
                            <path d="M17 3h2a2 2 0 0 1 2 2v2"/>
                            <path d="M21 17v2a2 2 0 0 1-2 2h-2"/>
                            <path d="M7 21H5a2 2 0 0 1-2-2v-2"/>
                            <rect x="7" y="7" width="3" height="3" rx="0.5"/>
                            <rect x="14" y="7" width="3" height="3" rx="0.5"/>
                            <rect x="7" y="14" width="3" height="3" rx="0.5"/>
                            <path d="M14 14h3v3h-3z"/>
                        </svg>
                        <span>Quét mã QR</span>
                    </button>
                @endif
                @if($permissions['bp_create_booking'] && $permissions['bp_checkin_checkout'])
                    <button type="button" class="action-pill-btn btn-white" onclick="openWalkinCheckinModal('now')">
                        <i class="fa-solid fa-users text-primary"></i>
                        <span>Đặt / Nhận nhiều phòng</span>
                    </button>
                @elseif($permissions['bp_create_booking'])
                    <button type="button" class="action-pill-btn btn-white" onclick="openWalkinCheckinModal('hold')">
                        <i class="fa-solid fa-user-plus text-primary"></i>
                        Tạo đặt phòng
                    </button>
                @endif
                @if($permissions['bp_create_booking'])
                    <label class="action-pill-btn btn-white m-0" id="multi-select-btn" for="multi-select-toggle">
                        <input class="form-check-input m-0" type="checkbox" id="multi-select-toggle" onchange="toggleMultiSelectMode()">
                        <span>Chọn nhiều</span>
                    </label>
                @endif
                @if($permissions['tn_refund'])
                    <a href="{{ route($routePrefix . '.cancellations') }}" class="action-pill-btn btn-white">
                        <i class="fa-solid fa-arrow-rotate-left text-secondary"></i> Hủy phòng &amp; hoàn tiền
                        @if(($pendingRefunds ?? 0) > 0)
                            <span class="action-badge">{{ $pendingRefunds }}</span>
                        @endif
                    </a>
                @endif
            </div>
        </div>

        <!-- Tier 2: Segmented Status Pills & Attribute Filters -->
        <div class="operations-tier-2">
            <div class="status-segmented-group" role="group" aria-label="Lọc trạng thái phòng">
                <button type="button" class="legend-badge active-filter" data-status-val="Tất cả" onclick="toggleLegendFilter(this)">
                    <span>Tất cả</span>
                    <strong>{{ array_sum(array_map('count', $floors)) }}</strong>
                </button>
                <button type="button" class="legend-badge" data-status-val="available" onclick="toggleLegendFilter(this)">
                    <span class="status-dot dot-available"></span>
                    <span>Phòng trống</span>
                    <strong id="count-available">{{ $counts['available'] }}</strong>
                </button>
                <button type="button" class="legend-badge" data-status-val="occupied" onclick="toggleLegendFilter(this)">
                    <span class="status-dot dot-occupied"></span>
                    <span>Đang ở</span>
                    <strong id="count-occupied">{{ $counts['occupied'] }}</strong>
                </button>
                <button type="button" class="legend-badge" data-status-val="booked" onclick="toggleLegendFilter(this)">
                    <span class="status-dot" style="background: #8b5cf6"></span>
                    <span>Đã đặt</span>
                    <strong id="count-booked">{{ $counts['booked'] ?? 0 }}</strong>
                </button>
                <button type="button" class="legend-badge" data-status-val="cleaning" onclick="toggleLegendFilter(this)">
                    <span class="status-dot dot-cleaning"></span>
                    <span>Dọn phòng</span>
                    <strong id="count-cleaning">{{ $counts['cleaning'] }}</strong>
                </button>
                <button type="button" class="legend-badge" data-status-val="maintenance" onclick="toggleLegendFilter(this)">
                    <span class="status-dot" style="background: #b45309"></span><span>Bảo trì</span>
                    <strong id="count-maintenance">{{ $counts['maintenance'] }}</strong>
                </button>
                <button type="button" class="legend-badge" data-status-val="overdue" onclick="toggleLegendFilter(this)">
                    <span class="status-dot" style="background: #b91c1c"></span><span>Quá hạn</span>
                    <strong id="count-overdue">{{ $counts['overdue'] }}</strong>
                </button>
            </div>

            <div class="filter-dropdowns-group">
                <select id="filter-floor" class="d-none" aria-label="Lọc theo tầng" onchange="filterRooms()">
                    <option value="Tất cả">Tất cả tầng</option>
                    @foreach ($allFloors as $fl)
                        <option value="{{ $fl }}">Tầng {{ $fl }}</option>
                    @endforeach
                </select>

                <select id="filter-type" class="filter-select" aria-label="Lọc theo hạng phòng" onchange="filterRooms()">
                    <option value="Tất cả">Mọi hạng phòng</option>
                    @foreach ($uniqueTypes as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>

                <select id="filter-guests" class="filter-select" aria-label="Lọc theo sức chứa" onchange="filterRooms()">
                    <option value="Tất cả">Mọi sức chứa</option>
                    @foreach ($uniqueCapacities as $cap)
                        <option value="{{ $cap }}">{{ $cap }} người</option>
                    @endforeach
                    <option value="5+">5+ người</option>
                </select>

                <!-- Hidden select for programmatic binding with status buttons -->
                <select id="filter-status" class="d-none" onchange="filterRooms()">
                    <option value="Tất cả">Tất cả</option>
                    <option value="available">Trống</option>
                    <option value="occupied">Đang ở</option>
                    <option value="booked">Đã đặt</option>
                    <option value="cleaning">Dọn phòng</option>
                    <option value="maintenance">Bảo trì</option>
                    <option value="overdue">Quá hạn</option>
                </select>

                <button type="button" class="btn-reset-filters" onclick="resetFilters()" title="Đặt lại toàn bộ bộ lọc">
                    <i class="fa-solid fa-rotate-right"></i>
                    <span>Đặt lại</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Floors & Rooms Grid -->
    <div class="staff-room-layout">
    <nav class="staff-floor-nav" aria-label="Chọn tầng">
        <h2>Tầng</h2>
        <div class="staff-floor-list">
            <button type="button" data-floor-tab="Tất cả" onclick="selectFloorTab(this)" aria-pressed="true"><span>Tất cả tầng</span><small>{{ array_sum(array_map('count', $floors)) }} phòng</small></button>
            @foreach($allFloors as $floor)
                <button type="button" data-floor-tab="{{ $floor }}" onclick="selectFloorTab(this)" aria-pressed="false"><span>Tầng {{ $floor }}</span><small>{{ count($floors[$floor]) }} phòng</small></button>
            @endforeach
        </div>
    </nav>
    <div class="staff-room-results">
    <div id="room-grid-container" class="room-grid-container-scrollable">
        @foreach ($floors as $floor => $rooms)
            <div class="floor-section" data-floor-num="{{ $floor }}">
                <div class="floor-header">
                    <h6 class="floor-title">
                        <i class="fa-solid fa-layer-group"></i>
                        <span>Tầng {{ $floor }}</span>
                    </h6>
                    <span class="floor-counter">{{ count($rooms) }} phòng</span>
                </div>
                <div class="rooms-five-grid">
                    @foreach ($rooms as $room)
                        @php
                            $uiStatus = $room['status'] === 'available' && (int) $room['has_today_booking'] > 0 ? 'booked' : $room['status'];
                            [$statusText, $icon, $badgeClass] = match ($uiStatus) {
                                'occupied' => ['Đang ở', 'fa-user-check', 'badge-status-occupied'],
                                'cleaning' => ['Đang dọn', 'fa-broom', 'badge-status-cleaning'],
                                'maintenance' => ['Bảo trì', 'fa-screwdriver-wrench', 'badge-status-maintenance'],
                                'booked' => ['Đã đặt', 'fa-calendar-check', 'badge-status-booked'],
                                'overdue' => ['Quá hạn', 'fa-triangle-exclamation', 'badge-status-overdue'],
                                default => ['Trống', 'fa-door-open', 'badge-status-available'],
                            };
                            
                            $room['ui_status'] = $uiStatus;
                            $room['status_text'] = $statusText;
                        @endphp
                        <div class="room-card-wrapper">
                            <div class="room-card" role="button" tabindex="0" aria-label="Phòng {{ $room['room_number'] }}" onkeydown="if(event.key === 'Enter' || event.key === ' '){event.preventDefault();selectRoom(this)}"
                                 data-floor="{{ $room['floor'] }}"
                                 data-type="{{ $room['room_type_id'] }}"
                                 data-guests="{{ $room['max_guests'] }}"
                                 data-status="{{ $uiStatus }}"
                                 data-needs-cleaning="{{ !empty($room['needs_cleaning']) ? '1' : '0' }}"
                                 data-has-booking="{{ $room['has_today_booking'] ? '1' : '0' }}"
                                 data-search="{{ mb_strtolower($room['room_number'] . ' ' . $room['type_name'] . ' ' . ($room['customer_name'] ?? '') . ' ' . ($room['customer_phone'] ?? '') . ' ' . ($room['active_booking_id'] ?? '') . ' ' . ($room['today_booking_id'] ?? ''), 'UTF-8') }}"
                                 id="room-card-{{ $room['id'] }}"
                                 data-room="{{ json_encode($room) }}"
                                 onclick="selectRoom(this)">
                                
                                <div class="room-card-top">
                                    <h5 class="room-number">{{ htmlspecialchars($room['room_number']) }}</h5>
                                    <span class="room-status-badge {{ $badgeClass }}">
                                        <span class="badge-dot"></span>
                                        <span>{{ htmlspecialchars($statusText) }}</span>
                                    </span>
                                </div>

                                <div class="room-card-mid">
                                    <span class="room-type-name" title="{{ $room['type_name'] }}">{{ $room['type_name'] }}</span>
                                    <span class="room-capacity">
                                        <i class="fa-solid fa-user-group"></i> {{ $room['max_guests'] }}
                                    </span>
                                </div>

                                <div class="room-card-bottom">
                                    @if (!empty($room['customer_name']))
                                        <div class="room-guest-chip" title="Khách: {{ $room['customer_name'] }}">
                                            <i class="fa-solid fa-user"></i>
                                            <span>{{ $room['customer_name'] }}</span>
                                        </div>
                                    @elseif (!empty($room['has_today_booking']))
                                        <div class="room-booking-alert-badge" title="Đã có khách đặt hôm nay">
                                            <i class="fa-regular fa-calendar-check"></i>
                                            <span>Đã đặt hôm nay</span>
                                        </div>
                                    @else
                                        <div class="room-ready-chip">
                                            <i class="fa-solid fa-check"></i>
                                            <span>Sẵn sàng</span>
                                        </div>
                                    @endif
                                    @if(!empty($room['needs_cleaning']) && $uiStatus !== 'cleaning')
                                        <span class="room-cleaning-request-tag"><i class="fa-solid fa-bell-concierge"></i>Khách yêu cầu dọn</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
    <p id="room-filter-empty" class="staff-room-empty" hidden>Không có phòng phù hợp với bộ lọc.</p>
    </div>
    </div>
</main>

<!-- Right Sidebar (Details & Room Operations) -->
<aside class="right-panel shadow-sm" id="room-detail-panel" style="display: none; flex-direction: column; overflow-y: auto; overscroll-behavior: contain; -webkit-overflow-scrolling: touch;">
    <!-- macOS Inspector Header -->
    <div class="right-panel-header d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom" style="border-color: rgba(0,0,0,0.06) !important;">
        <div class="window-controls window-controls--panel d-flex align-items-center gap-1.5" style="pointer-events: none; margin: 0; padding: 0;" aria-hidden="true">
            <span class="ctrl-dot ctrl-red"></span>
            <span class="ctrl-dot ctrl-yellow"></span>
            <span class="ctrl-dot ctrl-green"></span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <h5 class="fw-bold m-0" id="detail-title" style="font-size: 1.05rem; color: #0f172a; letter-spacing: -0.01em;">Thông tin phòng</h5>
            <div id="detail-status-badge">
                <span class="badge rounded-pill px-2.5 py-1">---</span>
            </div>
        </div>
        <button type="button" class="btn-close m-0" onclick="closeDetailPanel()" aria-label="Đóng thông tin phòng" style="font-size: 0.75rem;"></button>
    </div>
    
    <!-- Single room details -->
    <div id="single-room-container" style="display: block; width: 100%;">
        <div class="position-relative overflow-hidden mb-3" style="border-radius: 14px; box-shadow: 0 4px 14px rgba(0,0,0,0.05); border: 1px solid rgba(0,0,0,0.06); background: #f8fafc;">
            <img src="" class="detail-img w-100" id="detail-img" alt="Room Image" style="height: 145px; object-fit: cover; display: block;" onerror="this.onerror=null;this.src='{{ asset('images/rooms/default.jpg') }}';">
        </div>

        <!-- Room Specs Card -->
        <div class="card border-0 mb-3" id="room-specs-card" style="border-radius: 14px; background: #f8fafc; border: 1px solid rgba(0,0,0,0.06) !important; padding: 6px 14px;">
            <div class="detail-row py-2 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,0.04);">
                <div class="detail-label text-muted" style="font-size: 0.8rem;"><i class="bi bi-door-closed me-1.5 text-secondary"></i> Loại phòng</div>
                <div class="detail-value fw-bold text-dark" id="detail-type" style="font-size: 0.84rem;">---</div>
            </div>
            <div class="detail-row py-2 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,0.04);">
                <div class="detail-label text-muted" style="font-size: 0.8rem;"><i class="bi bi-people me-1.5 text-secondary"></i> Sức chứa</div>
                <div class="detail-value fw-semibold text-dark" id="detail-capacity" style="font-size: 0.84rem;">--- người</div>
            </div>
            <div class="detail-row py-2 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,0.04);">
                <div class="detail-label text-muted" style="font-size: 0.8rem;"><i class="bi bi-tag me-1.5 text-secondary"></i> Giá phòng</div>
                <div class="detail-value fw-bold" id="detail-price" style="font-size: 0.92rem; color: #0071e3;">--- đ / đêm</div>
            </div>
            <div class="detail-row py-2 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,0.04);">
                <div class="detail-label text-muted" style="font-size: 0.8rem;"><i class="bi bi-stars me-1.5 text-secondary"></i> Tiện ích</div>
                <div class="detail-value text-muted text-end text-truncate" id="detail-amenities" style="font-size: 0.78rem; max-width: 190px;">---</div>
            </div>
            <div class="detail-row py-2 d-flex justify-content-between align-items-center" id="detail-booking-row" style="display: none;">
                <div class="detail-label text-danger fw-semibold" style="font-size: 0.8rem;"><i class="bi bi-calendar-event me-1.5"></i> Lịch hôm nay</div>
                <div class="detail-value text-danger fw-bold" id="detail-booking-text" style="font-size: 0.8rem;">ĐÃ ĐẶT</div>
            </div>
        </div>

        <!-- Occupied Guest Booking Info -->
        <div id="occupied-booking-info" style="display: none;">
            <div class="card border-0 mb-3" style="background: #f8fafc; border: 1px solid rgba(0, 113, 227, 0.14) !important; border-radius: 14px; padding: 12px 14px;">
                <div class="d-flex justify-content-between align-items-center pb-2 mb-2" style="border-bottom: 1px solid rgba(0, 113, 227, 0.08);">
                    <span class="fw-bold" style="font-size: 0.84rem; color: #0071e3;"><i class="bi bi-person-badge me-1"></i> Khách đang lưu trú</span>
                    <span class="badge" id="occupied-booking-id" style="background: #e0f2fe; color: #0284c7; font-size: 0.72rem; font-weight: 600; padding: 3px 8px; border-radius: 6px;">---</span>
                </div>
                <div class="detail-row py-1 d-flex justify-content-between align-items-center" style="font-size: 0.8rem;">
                    <span class="text-muted">Khách hàng</span>
                    <strong class="text-dark" id="occupied-customer-name">---</strong>
                </div>
                <div class="detail-row py-1 d-flex justify-content-between align-items-center" style="font-size: 0.8rem;">
                    <span class="text-muted">Điện thoại</span>
                    <span class="text-dark fw-medium" id="occupied-customer-phone">---</span>
                </div>
                <div class="detail-row py-1 d-flex justify-content-between align-items-center" style="font-size: 0.8rem;">
                    <span class="text-muted">Email</span>
                    <span class="text-muted text-truncate" id="occupied-customer-email" style="max-width: 170px;">---</span>
                </div>
                <div class="detail-row py-1 d-flex justify-content-between align-items-center" style="font-size: 0.8rem;">
                    <span class="text-muted">Kỳ nghỉ</span>
                    <span class="text-dark fw-medium" style="font-size: 0.76rem;"><span id="occupied-checkin">---</span> &rarr; <span class="text-danger fw-bold" id="occupied-checkout">---</span></span>
                </div>
                <div class="detail-row py-1 d-flex justify-content-between align-items-center" style="font-size: 0.8rem;">
                    <span class="text-muted">Số khách</span>
                    <span class="text-dark" id="occupied-guests">---</span>
                </div>
                <div class="detail-row pt-2 mt-1 d-flex justify-content-between align-items-center" style="border-top: 1px dashed rgba(0,0,0,0.08);">
                    <span class="fw-bold text-dark" style="font-size: 0.82rem;">Tổng tiền:</span>
                    <strong class="text-primary fs-6 fw-bold" id="occupied-total-price">---</strong>
                </div>
            </div>
        </div>

        <!-- Today Booking Info -->
        <div id="today-booking-info" style="display: none;">
            <div class="card border-0 mb-3" style="background: #fffdf5; border: 1px solid rgba(245, 158, 11, 0.22) !important; border-radius: 14px; padding: 12px 14px;">
                <div class="d-flex justify-content-between align-items-center pb-2 mb-2" style="border-bottom: 1px solid rgba(245, 158, 11, 0.1);">
                    <span class="fw-bold text-warning-emphasis" style="font-size: 0.84rem;"><i class="bi bi-calendar-check me-1 text-warning"></i> Lịch đặt hôm nay</span>
                    <span class="badge" id="today-booking-id" style="background: #fef3c7; color: #92400e; font-size: 0.72rem; font-weight: 600; padding: 3px 8px; border-radius: 6px;">---</span>
                </div>
                <div class="detail-row py-1 d-flex justify-content-between align-items-center" style="font-size: 0.8rem;">
                    <span class="text-muted">Khách đặt</span>
                    <strong class="text-dark" id="today-customer-name">---</strong>
                </div>
                <div class="detail-row py-1 d-flex justify-content-between align-items-center" style="font-size: 0.8rem;">
                    <span class="text-muted">Điện thoại</span>
                    <span class="text-dark fw-medium" id="today-customer-phone">---</span>
                </div>
                <div class="detail-row py-1 d-flex justify-content-between align-items-center" style="font-size: 0.8rem;">
                    <span class="text-muted">Email</span>
                    <span class="text-muted text-truncate" id="today-customer-email" style="max-width: 170px;">---</span>
                </div>
                <div class="detail-row py-1 d-flex justify-content-between align-items-center" style="font-size: 0.8rem;">
                    <span class="text-muted">Kỳ nghỉ</span>
                    <span class="text-dark fw-medium" style="font-size: 0.76rem;"><span id="today-checkin">---</span> &rarr; <span class="text-danger fw-bold" id="today-checkout">---</span></span>
                </div>
                <div class="detail-row py-1 d-flex justify-content-between align-items-center" style="font-size: 0.8rem;">
                    <span class="text-muted">Số khách</span>
                    <span class="text-dark" id="today-guests">---</span>
                </div>
                <div class="detail-row pt-2 mt-1 d-flex justify-content-between align-items-center" style="border-top: 1px dashed rgba(0,0,0,0.08);">
                    <span class="fw-bold text-dark" style="font-size: 0.82rem;">Tổng tiền:</span>
                    <strong class="text-primary fs-6 fw-bold" id="today-total-price">---</strong>
                </div>
            </div>
        </div>

        <!-- Operational Business Buttons -->
        <div class="mt-2">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem; letter-spacing: 0.06em;">Nghiệp vụ phòng</span>
            </div>
            <div class="d-flex flex-column gap-2">
                @if($permissions['bp_checkin_checkout'])
                    <button type="button" class="staff-action-btn staff-action-primary btn-action" id="btn-action-occupied" onclick="handleSingleCheckin()">
                        <i class="bi bi-box-arrow-in-right"></i>
                        <span>Check-in (Nhận phòng)</span>
                    </button>
                @endif
                @if($permissions['bp_checkin_checkout'] && $permissions['tn_collect_payment'])
                    <button type="button" class="staff-action-btn staff-action-success btn-action" id="btn-action-available" onclick="triggerStatusUpdate('available')">
                        <i class="bi bi-box-arrow-left"></i>
                        <span>Trả phòng</span>
                    </button>
                @endif
                @if($permissions['bp_clean_status'])
                    <button type="button" class="staff-action-btn staff-action-done btn-action" id="btn-action-cleaning-done" onclick="triggerStatusUpdate('available')">
                        <i class="bi bi-check2-circle"></i>
                        <span>Đã dọn dẹp xong</span>
                    </button>
                    <button type="button" class="staff-action-btn staff-action-done btn-action" id="btn-action-maintenance-done" onclick="triggerStatusUpdate('available')">
                        <i class="bi bi-tools"></i>
                        <span>Hoàn tất bảo trì</span>
                    </button>
                    <button type="button" class="staff-action-btn staff-action-warning btn-action" id="btn-action-cleaning-request-done" onclick="completeCleaningRequest()">
                        <i class="bi bi-check2-circle"></i>
                        <span>Hoàn tất yêu cầu dọn</span>
                    </button>
                    <button type="button" class="staff-action-btn staff-action-secondary btn-action" id="btn-action-maintenance-start" onclick="setRoomManualStatus('maintenance')">
                        <i class="bi bi-wrench-adjustable"></i>
                        <span>Chuyển sang bảo trì</span>
                    </button>
                @endif
                <button type="button" class="staff-action-btn staff-action-secondary btn-action" id="btn-action-face-id" onclick="openSelectedRoomFaceId()">
                    <i class="bi bi-person-bounding-box"></i>
                    <span>Đăng ký / quản lý Face ID</span>
                </button>
                @if($permissions['bp_extend_stay'])
                    <button type="button" class="staff-action-btn staff-action-secondary btn-action" id="btn-action-extend" onclick="openExtendStayModal()">
                        <i class="bi bi-calendar-plus" id="btn-action-extend-icon"></i>
                        <span id="btn-action-extend-label">Gia hạn lưu trú</span>
                    </button>
                @endif
            </div>
        </div>
        <div style="height: 28px; flex-shrink: 0;" aria-hidden="true"></div>
    </div>

    <!-- Multi-room list for walk-in guest -->
    <div id="multi-room-container" style="display: none; flex-direction: column; width: 100%; height: 100%;">
        <div class="p-3 mb-3 d-flex align-items-center gap-2" style="background: #f0f7ff; border: 1px solid rgba(0,113,227,0.15); border-radius: 12px; font-size: 0.82rem; color: #0071e3;">
            <i class="bi bi-info-circle-fill flex-shrink-0 fs-5"></i>
            <span>Đang chọn nhiều phòng cho 1 người đại diện tại quầy (hỗ trợ check-in ngay cả sau 18:00).</span>
        </div>
        
        <div class="d-flex align-items-center justify-content-between mb-1">
            <span class="text-muted small">Phòng đã chọn:</span>
            <span class="badge" style="background: #0f172a; color: #ffffff; border-radius: 999px; padding: 4px 10px; font-weight: 600;"><span id="multi-room-count">0</span> phòng</span>
        </div>
        <div class="text-muted mb-2" id="multi-room-capacity" style="font-size: 0.78rem;">Sức chứa tối đa: 0 khách</div>
        <div id="multi-room-list" class="mb-3" style="max-height: 240px; overflow-y: auto; border: 1px solid rgba(0,0,0,0.06); border-radius: 12px; padding: 10px; background: #f8fafc; display: flex; flex-direction: column; gap: 8px;">
            <!-- Render via JS -->
        </div>

        <div class="d-flex flex-column gap-2 mt-auto">
            @if($permissions['bp_checkin_checkout'])
                <button type="button" class="staff-action-btn staff-action-primary py-2.5" onclick="openWalkinCheckinModal('now')">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Check-in nhận phòng ngay
                </button>
            @else
                <button type="button" class="staff-action-btn staff-action-primary py-2.5" onclick="openWalkinCheckinModal('hold')">
                    <i class="bi bi-calendar-plus me-2"></i>Tạo đặt phòng tại quầy
                </button>
            @endif
        </div>
    </div>
</aside>

<!-- Right Sidebar Placeholder -->
<div class="right-panel empty-panel-flex text-muted shadow-sm" id="empty-detail-panel">
    <i class="fa-solid fa-bed text-secondary mb-3" style="font-size: 2.8rem; opacity: 0.4;"></i>
    <h6 class="fw-bold text-dark">Chưa chọn phòng</h6>
    <p class="text-center px-4 fs-7 text-muted" style="font-size: 0.8rem;">Hãy chọn một phòng bất kỳ trên sơ đồ để xem thông tin chi tiết và thao tác nghiệp vụ nhanh.</p>
</div>

<!-- Checkout Scope Modal -->
<div class="modal fade" id="checkoutScopeModal" tabindex="-1" aria-labelledby="checkoutScopeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 18px; border: 1px solid rgba(0,0,0,0.08); box-shadow: 0 20px 50px rgba(0,0,0,0.15); overflow: hidden; background: #ffffff;">
            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3" style="background: #ffffff; border-bottom: 1px solid rgba(0,0,0,0.06);">
                <div class="window-controls window-controls--modal d-flex align-items-center gap-1" style="pointer-events: none; margin: 0; padding: 0;" aria-hidden="true">
                    <span class="ctrl-dot ctrl-red"></span>
                    <span class="ctrl-dot ctrl-yellow"></span>
                    <span class="ctrl-dot ctrl-green"></span>
                </div>
                <h5 class="modal-title fw-bold text-dark m-0 fs-6 text-center flex-grow-1" id="checkoutScopeModalLabel" style="color: #0f172a;">Phạm vi trả phòng</h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Đóng trả phòng" style="font-size: 0.75rem;"></button>
            </div>
            <div class="modal-body p-4">
                <div class="p-3 mb-3" style="background: #f8fafc; border: 1px solid rgba(0,0,0,0.06); border-radius: 12px;">
                    <div class="fw-bold fs-5 mb-1" id="checkout-room-label" style="color: #0f172a;">---</div>
                    <p class="mb-0" style="color: #64748b; font-size: 0.88rem;">Booking này bao gồm nhiều phòng lưu trú cùng đợt.</p>
                </div>
                <p class="small mb-0" style="color: #475569;">Vui lòng chọn phạm vi bạn muốn thực hiện thủ tục trả phòng:</p>
            </div>
            <div class="modal-footer px-4 py-3 d-flex flex-column gap-2" style="background: #f8fafc; border-top: 1px solid rgba(0,0,0,0.06);">
                <button type="button" class="btn btn-outline-primary w-100 fw-semibold py-2 d-flex align-items-center justify-content-center gap-2" onclick="submitCheckout('room')" style="border-radius: 10px; font-size: 0.9rem;">
                    <i class="fa-solid fa-door-open"></i> Chỉ trả phòng này
                </button>
                <button type="button" class="btn btn-primary w-100 fw-semibold py-2 d-flex align-items-center justify-content-center gap-2" onclick="submitCheckout('booking')" style="border-radius: 10px; font-size: 0.9rem;">
                    <i class="fa-solid fa-people-roof"></i> Trả toàn bộ booking
                </button>
                <button type="button" class="btn btn-light w-100 fw-medium py-2" data-bs-dismiss="modal" style="border-radius: 10px; border: 1px solid rgba(0,0,0,0.08); color: #64748b; font-size: 0.88rem;">Hủy</button>
            </div>
        </div>
    </div>
</div>

<!-- Checkout Payment Modal -->
<div class="modal fade" id="checkoutPaymentModal" tabindex="-1" aria-labelledby="checkoutPaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 520px;">
        <div class="modal-content" style="border-radius: 18px; border: 1px solid rgba(0,0,0,0.08); box-shadow: 0 20px 50px rgba(0,0,0,0.15); overflow: hidden; background: #ffffff;">
            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3" style="background: #ffffff; border-bottom: 1px solid rgba(0,0,0,0.06);">
                <div class="window-controls window-controls--modal d-flex align-items-center gap-1" style="pointer-events: none; margin: 0; padding: 0;" aria-hidden="true">
                    <span class="ctrl-dot ctrl-red"></span>
                    <span class="ctrl-dot ctrl-yellow"></span>
                    <span class="ctrl-dot ctrl-green"></span>
                </div>
                <h5 class="modal-title fw-bold text-dark m-0 fs-6 text-center flex-grow-1" id="checkoutPaymentModalLabel" style="color: #0f172a;">Trả phòng &amp; Thanh toán</h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Đóng" style="font-size: 0.75rem;"></button>
            </div>
            <div class="modal-body p-3 px-4">
                <!-- Stay & Bill Summary Card -->
                <div class="p-3 mb-3" style="background: #f8fafc; border: 1px solid rgba(0,0,0,0.06); border-radius: 12px;">
                    <div class="row g-2 mb-2 pb-2" style="border-bottom: 1px dashed rgba(0,0,0,0.08); font-size: 0.82rem;">
                        <div class="col-7">
                            <span class="text-muted d-block" style="font-size: 0.72rem;">Khách hàng</span>
                            <strong id="mo-customer" class="text-dark d-block text-truncate">---</strong>
                        </div>
                        <div class="col-5 text-end">
                            <span class="text-muted d-block" style="font-size: 0.72rem;">Phòng lưu trú</span>
                            <strong id="mo-room" class="text-dark d-block">---</strong>
                        </div>
                        <div class="col-7">
                            <span class="text-muted d-block" style="font-size: 0.72rem;">Thời gian nhận - trả</span>
                            <span class="text-dark fw-medium" style="font-size: 0.76rem;"><span id="mo-checkin">---</span> &rarr; <span id="mo-checkout">---</span></span>
                        </div>
                        <div class="col-5 text-end">
                            <span class="text-muted d-block" style="font-size: 0.72rem;">Đã đặt cọc / thu</span>
                            <strong class="text-success" id="mo-paid" style="font-size: 0.82rem;">0 đ</strong>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-1 text-warning" id="mo-late-fee-row" style="font-size: 0.8rem;" hidden>
                        <span><i class="fa-solid fa-clock me-1"></i>Phụ thu trả muộn</span>
                        <strong id="mo-late-fee">0 đ</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-1">
                        <div>
                            <span class="text-muted d-block" style="font-size: 0.72rem;">Tổng cộng: <span id="mo-total" class="fw-semibold text-secondary">0 đ</span></span>
                            <span class="fw-bold text-dark" style="font-size: 0.86rem;">Còn lại cần thu:</span>
                        </div>
                        <div class="text-end">
                            <strong class="text-danger fs-5 fw-bold" id="mo-remaining" style="letter-spacing: -0.02em;">0 đ</strong>
                        </div>
                    </div>
                </div>

                <!-- Payment Methods Section -->
                <style>
                    #checkoutPaymentModal .staff-pay-logo-wrap {
                        border: none !important;
                        box-shadow: none !important;
                        background: transparent !important;
                        padding: 0 !important;
                        border-radius: 0 !important;
                        width: 48px !important;
                        height: 34px !important;
                    }
                    #checkoutPaymentModal .staff-pay-logo-img {
                        border: none !important;
                        box-shadow: none !important;
                        background: transparent !important;
                        max-width: 100%;
                        max-height: 100%;
                        object-fit: contain;
                    }
                </style>
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <label class="form-label fw-bold m-0" style="color: #0f172a; font-size: 0.84rem;">Phương thức thanh toán</label>
                        <span class="text-muted" style="font-size: 0.7rem;">Chọn cách thanh toán phần còn lại</span>
                    </div>
                    <div class="staff-payment-grid">
                        @foreach([
                            ['cash',    null,                                        'Tiền mặt',            'Thu trực tiếp tại quầy lễ tân', 'Tại quầy', '#f1f5f9', '#475569'],
                            ['vietqr',  asset('images/payment-methods/vietqr.png'),  'Chuyển khoản VietQR', 'Quét mã QR tất cả ngân hàng', 'Tự động', '#e0f2fe', '#0369a1'],
                            ['momo',    asset('images/payment-methods/momo.png'),    'Ví MoMo',             'Ứng dụng Ví MoMo', 'Ví điện tử', '#fdf2f8', '#be185d'],
                            ['zalopay', asset('images/payment-methods/zalopay.png'), 'Ví ZaloPay',          'Ứng dụng Ví ZaloPay', 'Ví điện tử', '#f0fdf4', '#15803d'],
                            ['vnpay',   asset('images/payment-methods/vnpay.png'),   'Cổng VNPay',          'Thẻ ATM nội địa & Quốc tế', 'Thẻ / Cổng', '#fef2f2', '#b91c1c'],
                        ] as [$val, $logo, $name, $desc, $badge, $badgeBg, $badgeFg])
                        <label class="payment-option-staff staff-pay-option" for="staff_method_{{ $val }}">
                            <input type="radio" class="staff-pay-radio" name="staff_payment_method" id="staff_method_{{ $val }}"
                                value="{{ $val }}" onchange="selectStaffMethod(this)">
                            <div class="staff-pay-logo-wrap">
                                @if($val === 'cash')
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 44 32" width="44" height="32" fill="none" aria-hidden="true" style="display: block;">
                                        <defs>
                                            <linearGradient id="staffCashFront" x1="2" y1="6" x2="40" y2="29" gradientUnits="userSpaceOnUse">
                                                <stop offset="0%" stop-color="#10b981"/>
                                                <stop offset="100%" stop-color="#047857"/>
                                            </linearGradient>
                                            <linearGradient id="staffCashBack" x1="6" y1="2" x2="42" y2="24" gradientUnits="userSpaceOnUse">
                                                <stop offset="0%" stop-color="#34d399"/>
                                                <stop offset="100%" stop-color="#059669"/>
                                            </linearGradient>
                                        </defs>
                                        <rect x="6" y="2.5" width="36" height="22" rx="4" transform="rotate(4 24 13.5)" fill="url(#staffCashBack)" opacity="0.85"/>
                                        <rect x="2" y="7" width="37" height="22.5" rx="4" fill="url(#staffCashFront)"/>
                                        <rect x="5" y="10" width="31" height="16.5" rx="2.2" stroke="#ecfdf5" stroke-opacity="0.55" stroke-width="1.1"/>
                                        <circle cx="20.5" cy="18.25" r="5.4" fill="#ecfdf5"/>
                                        <text x="20.5" y="21.2" text-anchor="middle" fill="#047857" font-family="Inter, Arial, sans-serif" font-size="9.5" font-weight="800">₫</text>
                                        <circle cx="8.5" cy="13.5" r="1.2" fill="#d1fae5" opacity="0.9"/>
                                        <circle cx="32.5" cy="23" r="1.2" fill="#d1fae5" opacity="0.9"/>
                                    </svg>
                                @else
                                    <img src="{{ $logo }}" alt="{{ $name }}" class="staff-pay-logo-img" onerror="this.style.display='none'">
                                @endif
                            </div>
                            <div class="staff-pay-meta">
                                <div class="staff-pay-name">{{ $name }}</div>
                                <div class="staff-pay-desc">{{ $desc }}</div>
                            </div>
                            <span class="staff-pay-tag" style="background: {{ $badgeBg }}; color: {{ $badgeFg }};">{{ $badge }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="modal-footer px-4 py-3 d-flex flex-column align-items-stretch gap-2" style="background: #f8fafc; border-top: 1px solid rgba(0,0,0,0.06);">
                <div class="form-check m-0" id="late-fee-waiver" hidden>
                    <input class="form-check-input" type="checkbox" id="waive-late-fee" onchange="toggleWaiveLateFee()">
                    <label class="form-check-label text-muted small" for="waive-late-fee" style="font-size: 0.78rem;">
                        Miễn phụ thu trả muộn cho khách
                    </label>
                </div>
                <div class="d-flex justify-content-end gap-2 w-100">
                    <button type="button" class="btn btn-light px-3 fw-medium" data-bs-dismiss="modal" style="border-radius: 10px; border: 1px solid rgba(0,0,0,0.1); color: #334155; font-size: 0.84rem;">Hủy</button>
                    <button type="button" class="btn btn-success px-3 fw-bold" onclick="submitCheckoutPayment()" style="border-radius: 10px; background: #10b981; border-color: #10b981; font-size: 0.84rem;">
                        <i class="fa-solid fa-check me-1"></i> Xác nhận thanh toán &amp; Trả phòng
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Extend Stay Modal -->
<div class="modal fade" id="extendStayModal" tabindex="-1" aria-labelledby="extendStayModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 18px; border: 1px solid rgba(0,0,0,0.08); box-shadow: 0 20px 50px rgba(0,0,0,0.15); overflow: hidden; background: #ffffff;">
            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3" style="background: #ffffff; border-bottom: 1px solid rgba(0,0,0,0.06);">
                <div class="window-controls window-controls--modal d-flex align-items-center gap-1" style="pointer-events: none; margin: 0; padding: 0;" aria-hidden="true">
                    <span class="ctrl-dot ctrl-red"></span>
                    <span class="ctrl-dot ctrl-yellow"></span>
                    <span class="ctrl-dot ctrl-green"></span>
                </div>
                <h5 class="modal-title fw-bold text-dark m-0 fs-6 text-center flex-grow-1" id="extendStayModalLabel" style="color: #0f172a;">Gia hạn lưu trú</h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Đóng" style="font-size: 0.75rem;"></button>
            </div>
            <div class="modal-body p-4">
                <div class="p-3 mb-3" style="background: #f8fafc; border: 1px solid rgba(0,0,0,0.06); border-radius: 12px;">
                    <div class="text-muted small fw-semibold mb-1" style="color: #64748b;">Phòng cần gia hạn</div>
                    <div class="fw-bold fs-5" id="extend-room-label" style="color: #0f172a;">---</div>
                </div>
                <div id="extend-blocked-alert" class="p-3 rounded d-none align-items-start gap-2" style="background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412; font-size: 0.86rem; border-radius: 10px;" role="alert">
                    <i class="fa-solid fa-triangle-exclamation flex-shrink-0 mt-1" aria-hidden="true"></i>
                    <div>
                        <div class="fw-bold mb-1">Không thể gia hạn phòng này</div>
                        <div id="extend-blocked-reason" style="line-height: 1.5;"></div>
                    </div>
                </div>
                <div id="extend-limit-alert" class="p-3 mb-3 rounded d-none align-items-start gap-2" style="background: #f0f9ff; border: 1px solid #bae6fd; color: #0369a1; font-size: 0.84rem; border-radius: 10px;">
                    <i class="fa-solid fa-circle-info flex-shrink-0 mt-1" aria-hidden="true"></i>
                    <span id="extend-limit-note"></span>
                </div>
                <div id="extend-controls-wrap">
                    <div class="mb-3">
                        <label for="extend-mode" class="form-label fw-semibold" style="color: #334155; font-size: 0.85rem;">Hình thức gia hạn</label>
                        <select id="extend-mode" class="form-select" onchange="syncExtendMode()" style="border-radius: 10px; border: 1px solid rgba(0,0,0,0.12); font-size: 0.9rem;">
                            <option value="hours">Theo giờ · 10% giá phòng/giờ</option>
                            <option value="days">Theo ngày · giá phòng hiện tại</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="extend-amount" class="form-label fw-semibold" id="extend-amount-label" style="color: #334155; font-size: 0.85rem;">Số giờ gia hạn</label>
                        <input type="number" id="extend-amount" class="form-control" inputmode="numeric" step="1" min="1" max="12" value="1" required oninput="updateStaffExtendPricingPreview()" onchange="updateStaffExtendPricingPreview()" style="border-radius: 10px; border: 1px solid rgba(0,0,0,0.12); font-size: 0.9rem;">
                        <div class="form-text" id="extend-help" style="color: #64748b; font-size: 0.8rem;">Tính 10% giá đêm/giờ đến 18:00; vượt mốc này hệ thống tính thành một đêm.</div>
                    </div>
                    <div id="extend-price-summary" class="p-3 mb-3 d-none" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; font-size: 0.84rem;">
                        <div class="d-flex justify-content-between gap-2 mb-1 text-secondary">
                            <span>Hạn trả phòng mới</span>
                            <strong id="staff-extend-preview-checkout" style="color: #0f172a;">--</strong>
                        </div>
                        <div id="staff-extend-convert-note" class="d-none p-2 my-2 rounded small" style="background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412;">
                            Vượt mốc 18:00, hệ thống tự động tính thành 1 đêm lưu trú.
                        </div>
                        <div class="d-flex justify-content-between gap-2 mb-1 text-secondary">
                            <span>Chi phí gia hạn thêm</span>
                            <strong id="staff-extend-preview-added" style="color: #047857;">+0 đ</strong>
                        </div>
                        <div class="d-flex justify-content-between gap-2 mb-1 text-secondary">
                            <span>Tổng giá trị đơn sau gia hạn</span>
                            <strong id="staff-extend-preview-total" style="color: #0f172a;">0 đ</strong>
                        </div>
                        <div class="d-flex justify-content-between gap-2 pt-2 mt-2" style="border-top: 1px dashed #cbd5e1; color: #0f172a; font-weight: 600;">
                            <span>Tổng tiền còn phải thu</span>
                            <strong id="staff-extend-preview-payable" style="font-size: 0.96rem;">0 đ</strong>
                        </div>
                    </div>
                    <div id="extend-default-info" class="p-3 rounded d-flex align-items-center gap-2" style="background: #f0f9ff; border: 1px solid #e0f2fe; color: #0369a1; font-size: 0.84rem; border-radius: 10px;">
                        <i class="fa-solid fa-circle-info flex-shrink-0"></i>
                        <span>Hệ thống sẽ kiểm tra lịch trùng trước khi gia hạn theo giờ hoặc theo ngày.</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer px-4 py-3 d-flex justify-content-end gap-2" style="background: #f8fafc; border-top: 1px solid rgba(0,0,0,0.06);">
                <button type="button" id="btn-cancel-extend-stay" class="btn btn-light px-4 fw-medium" data-bs-dismiss="modal" style="border-radius: 10px; border: 1px solid rgba(0,0,0,0.1); color: #334155; font-size: 0.88rem;">Hủy</button>
                <button type="button" id="btn-submit-extend-stay" class="btn btn-primary px-4 fw-bold" onclick="submitExtendStay()" style="border-radius: 10px; font-size: 0.88rem;">
                    <i class="fa-solid fa-check me-1"></i> Xác nhận gia hạn
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Single-Room Walk-in Check-in Modal (Original Compact Popup) -->
<div class="modal fade" id="singleWalkinCheckinModal" tabindex="-1" aria-labelledby="singleWalkinCheckinModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 18px; border: 1px solid rgba(0,0,0,0.08); box-shadow: 0 20px 50px rgba(0,0,0,0.15); overflow: hidden; background: #ffffff;">
            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3" style="background: #ffffff; border-bottom: 1px solid rgba(0,0,0,0.06);">
                <div class="window-controls window-controls--modal d-flex align-items-center gap-1" style="pointer-events: none; margin: 0; padding: 0;" aria-hidden="true">
                    <span class="ctrl-dot ctrl-red"></span>
                    <span class="ctrl-dot ctrl-yellow"></span>
                    <span class="ctrl-dot ctrl-green"></span>
                </div>
                <h5 class="modal-title fw-bold text-dark m-0 fs-6 text-center flex-grow-1" id="singleWalkinCheckinModalTitle" style="color: #0f172a;">Check-in Khách Vãng Lai</h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Đóng" style="font-size: 0.75rem;"></button>
            </div>
            <div class="modal-body p-4">
                <form id="single-walkin-checkin-form" onsubmit="event.preventDefault(); submitSingleWalkinCheckin();">
                    <div class="p-3 mb-3" style="background: #f8fafc; border: 1px solid rgba(0,0,0,0.06); border-radius: 12px; font-size: 0.9rem;">
                        <span class="fw-bold d-block mb-1" style="color: #334155; font-size: 0.85rem;">Các phòng Check-in:</span>
                        <div id="single-modal-rooms-list" class="mt-2 d-flex flex-wrap gap-2"></div>
                    </div>

                    <div class="mb-3">
                        <label for="single-walkin-name" class="form-label fw-semibold" style="color: #334155; font-size: 0.85rem;">Họ và tên khách hàng <span class="text-danger">*</span></label>
                        <input type="text" id="single-walkin-name" class="form-control" placeholder="Nguyễn Văn A" required style="border-radius: 10px; border: 1px solid rgba(0,0,0,0.12); font-size: 0.9rem;">
                    </div>
                    <div class="mb-3">
                        <label for="single-walkin-phone" class="form-label fw-semibold" style="color: #334155; font-size: 0.85rem;">Số điện thoại <span class="text-danger">*</span></label>
                        <input type="tel" id="single-walkin-phone" class="form-control" inputmode="numeric" pattern="0[0-9]{9}" maxlength="10" data-digits-only placeholder="0901234567" required style="border-radius: 10px; border: 1px solid rgba(0,0,0,0.12); font-size: 0.9rem;">
                    </div>
                    <div class="mb-3">
                        <label for="single-walkin-email" class="form-label fw-semibold" style="color: #334155; font-size: 0.85rem;">Email (Không bắt buộc)</label>
                        <input type="email" id="single-walkin-email" class="form-control" placeholder="nguyenvana@gmail.com" style="border-radius: 10px; border: 1px solid rgba(0,0,0,0.12); font-size: 0.9rem;">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6 col-6">
                            <label for="single-walkin-adults" class="form-label fw-semibold" style="color: #334155; font-size: 0.85rem;">Số người lớn <span class="text-danger">*</span></label>
                            <input type="number" id="single-walkin-adults" class="form-control" inputmode="numeric" step="1" value="1" min="1" required style="border-radius: 10px; border: 1px solid rgba(0,0,0,0.12); font-size: 0.9rem;">
                        </div>
                        <div class="col-md-6 col-6">
                            <label for="single-walkin-children" class="form-label fw-semibold" style="color: #334155; font-size: 0.85rem;">Số trẻ em</label>
                            <input type="number" id="single-walkin-children" class="form-control" inputmode="numeric" step="1" value="0" min="0" style="border-radius: 10px; border: 1px solid rgba(0,0,0,0.12); font-size: 0.9rem;">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label for="single-walkin-checkout" class="form-label fw-semibold" style="color: #334155; font-size: 0.85rem;">Ngày trả phòng <span class="text-danger">*</span></label>
                        <input type="date" id="single-walkin-checkout" class="form-control" required style="border-radius: 10px; border: 1px solid rgba(0,0,0,0.12); font-size: 0.9rem;">
                    </div>
                </form>
            </div>
            <div class="modal-footer px-4 py-3 d-flex justify-content-end gap-2" style="background: #f8fafc; border-top: 1px solid rgba(0,0,0,0.06);">
                <button type="button" class="btn btn-light px-4 fw-medium" data-bs-dismiss="modal" style="border-radius: 10px; border: 1px solid rgba(0,0,0,0.1); color: #334155; font-size: 0.88rem;">Hủy</button>
                <button type="button" id="single-walkin-submit-btn" class="btn btn-primary px-4 fw-bold" onclick="submitSingleWalkinCheckin()" style="border-radius: 10px; font-size: 0.88rem;">Xác nhận</button>
            </div>
        </div>
    </div>
</div>

<!-- Walk-in / Group Multi-Room Check-in Modal -->
<style>
    #walkinCheckinModal .modal-dialog {
        max-width: 780px !important;
        width: calc(100% - 28px);
    }
    #walkinCheckinModal .modal-content {
        border-radius: 20px !important;
        border: 1px solid rgba(15, 23, 42, 0.08) !important;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.18) !important;
        background: #ffffff !important;
        overflow: hidden;
    }
    #walkinCheckinModal :is(h5, div, span, p, label, input, button, strong, small) {
        font-family: 'Nunito Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
    }
    #walkinCheckinModal .modal-header {
        padding: 18px 24px !important;
        background: #ffffff !important;
        border-bottom: 1px solid rgba(15, 23, 42, 0.07) !important;
    }
    .modal .modal-header {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 12px !important;
    }
    .modal .modal-header .modal-title {
        flex: 1 1 auto !important;
        min-width: 0 !important;
        text-align: left !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }
    .modal .modal-header .btn-close {
        flex: 0 0 auto !important;
    }
    #walkinCheckinModal .modal-body {
        padding: 22px 24px !important;
        background: #ffffff !important;
    }
    #walkinCheckinModal .wk-footer {
        display: flex !important;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
        padding: 16px 24px !important;
        background: #f8fafc !important;
        border-top: 1px solid rgba(15, 23, 42, 0.07) !important;
    }
    #walkinCheckinModal .wk-section {
        padding: 18px 20px;
        border-radius: 16px;
        border: 1px solid rgba(15, 23, 42, 0.08);
        background: #ffffff;
        margin-bottom: 16px;
    }
    #walkinCheckinModal .wk-section--muted {
        background: #f8fafc !important;
    }
    #walkinCheckinModal .wk-section:last-child {
        margin-bottom: 0;
    }
    #walkinCheckinModal .wk-section-title {
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
        line-height: 1.35;
    }
    #walkinCheckinModal .wk-section-sub {
        font-size: 12px;
        color: #64748b;
        margin: 3px 0 0;
        line-height: 1.45;
    }
    #walkinCheckinModal .wk-mode-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        margin-top: 12px;
    }
    #walkinCheckinModal .wk-mode-card {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        width: 100%;
        padding: 14px 16px;
        border-radius: 14px;
        border: 1px solid rgba(15, 23, 42, 0.12);
        background: #ffffff;
        color: #0f172a;
        text-align: left;
        cursor: pointer;
        transition: all 0.16s ease;
    }
    #walkinCheckinModal .wk-mode-card:hover:not(:disabled):not(.is-active) {
        background: #f8fafc;
        border-color: rgba(15, 23, 42, 0.24);
    }
    #walkinCheckinModal .wk-mode-card.is-active {
        background: #070709;
        border-color: #070709;
        color: #ffffff;
        box-shadow: 0 6px 18px rgba(7, 7, 9, 0.14);
    }
    #walkinCheckinModal .wk-mode-card:disabled {
        background: #f8fafc;
        border-color: rgba(15, 23, 42, 0.07);
        color: #94a3b8;
        cursor: not-allowed;
        opacity: 0.72;
    }
    #walkinCheckinModal .wk-mode-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        background: #f1f5f9;
        color: #0f172a;
        font-size: 15px;
    }
    #walkinCheckinModal .wk-mode-card.is-active .wk-mode-icon {
        background: rgba(255, 255, 255, 0.14);
        color: #ffffff;
    }
    #walkinCheckinModal .wk-mode-title {
        display: block;
        font-size: 13.5px;
        font-weight: 700;
        line-height: 1.3;
        margin-bottom: 3px;
    }
    #walkinCheckinModal .wk-mode-desc {
        display: block;
        font-size: 11.8px;
        line-height: 1.45;
        color: #64748b;
        font-weight: 400;
    }
    #walkinCheckinModal .wk-mode-card.is-active .wk-mode-desc {
        color: rgba(255, 255, 255, 0.78);
    }
    #walkinCheckinModal .wk-notice {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 12px;
        padding: 10px 14px;
        border-radius: 10px;
        background: #f0f9ff;
        border: 1px solid #bae6fd;
        color: #0369a1;
        font-size: 12px;
        line-height: 1.45;
    }
    #walkinCheckinModal .wk-grid-3 {
        display: grid;
        grid-template-columns: 1.2fr 1fr 1fr;
        gap: 14px;
        margin-top: 16px;
    }
    #walkinCheckinModal .wk-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }
    #walkinCheckinModal .wk-field {
        display: flex;
        flex-direction: column;
        gap: 7px;
        min-width: 0;
    }
    #walkinCheckinModal .wk-label {
        font-size: 12.5px;
        font-weight: 600;
        color: #334155;
        margin: 0;
        line-height: 1.3;
    }
    #walkinCheckinModal .wk-input {
        width: 100%;
        height: 42px;
        padding: 0 14px !important;
        border-radius: 10px !important;
        border: 1px solid rgba(15, 23, 42, 0.14) !important;
        background: #ffffff !important;
        color: #0f172a !important;
        font-size: 13.5px !important;
        font-weight: 500 !important;
        box-shadow: none !important;
        transition: border-color 0.16s ease, box-shadow 0.16s ease;
        font-variant-numeric: tabular-nums;
    }
    #walkinCheckinModal .wk-input:focus {
        border-color: #070709 !important;
        box-shadow: 0 0 0 3px rgba(7, 7, 9, 0.08) !important;
        outline: none !important;
    }
    #walkinCheckinModal .wk-quick-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
        margin-bottom: 14px;
    }
    #walkinCheckinModal .wk-quick-title-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    #walkinCheckinModal .wk-avail-pill {
        display: inline-flex;
        align-items: center;
        height: 26px;
        padding: 0 11px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        background: #e2e8f0;
        color: #334155;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }
    #walkinCheckinModal .wk-quick-controls {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    #walkinCheckinModal .wk-quick-input {
        width: 158px !important;
        height: 38px !important;
        padding: 0 12px !important;
        font-size: 13px !important;
    }
    #walkinCheckinModal .wk-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        height: 38px;
        padding: 0 16px;
        border-radius: 999px;
        font-size: 12.8px;
        font-weight: 600;
        line-height: 1;
        white-space: nowrap;
        cursor: pointer;
        transition: all 0.16s ease;
        text-decoration: none;
    }
    #walkinCheckinModal .wk-btn-dark {
        background: #070709;
        border: 1px solid #070709;
        color: #ffffff;
    }
    #walkinCheckinModal .wk-btn-dark:hover:not(:disabled) {
        background: #1e293b;
        border-color: #1e293b;
    }
    #walkinCheckinModal .wk-btn-outline {
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.14);
        color: #334155;
    }
    #walkinCheckinModal .wk-btn-outline:hover:not(:disabled) {
        background: #f1f5f9;
        color: #0f172a;
        border-color: rgba(15, 23, 42, 0.24);
    }
    #walkinCheckinModal .wk-btn-clear {
        background: #ffffff;
        border: 1px solid rgba(220, 38, 38, 0.22);
        color: #b91c1c;
    }
    #walkinCheckinModal .wk-btn-clear:hover:not(:disabled) {
        background: #fef2f2;
        border-color: rgba(220, 38, 38, 0.4);
    }
    #walkinCheckinModal .wk-btn-footer-cancel {
        height: 42px;
        padding: 0 22px;
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.14);
        color: #334155;
    }
    #walkinCheckinModal .wk-btn-footer-cancel:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    #walkinCheckinModal .wk-btn-footer-submit {
        height: 42px;
        padding: 0 24px;
        background: #070709;
        border: 1px solid #070709;
        color: #ffffff;
        box-shadow: 0 4px 14px rgba(7, 7, 9, 0.16);
    }
    #walkinCheckinModal .wk-btn-footer-submit:hover:not(:disabled) {
        background: #1e293b;
        border-color: #1e293b;
    }
    #walkinCheckinModal .wk-btn-footer-submit:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    #walkinCheckinModal .wk-type-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    #walkinCheckinModal .wk-type-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 13px 16px;
        border-radius: 12px;
        background: #ffffff !important;
        border: 1px solid rgba(15, 23, 42, 0.08) !important;
    }
    #walkinCheckinModal .wk-type-info {
        min-width: 0;
        flex: 1;
    }
    #walkinCheckinModal .wk-type-head {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 4px;
    }
    #walkinCheckinModal .wk-type-name {
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
    }
    #walkinCheckinModal .wk-type-stock {
        display: inline-flex;
        align-items: center;
        height: 22px;
        padding: 0 9px;
        border-radius: 999px;
        background: #f1f5f9;
        color: #475569;
        font-size: 11.5px;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }
    #walkinCheckinModal .wk-type-meta {
        font-size: 12px;
        color: #64748b;
        line-height: 1.4;
        font-variant-numeric: tabular-nums;
    }
    #walkinCheckinModal .wk-stepper {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }
    #walkinCheckinModal .wk-step-btn {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        border: 1px solid rgba(15, 23, 42, 0.14);
        background: #ffffff;
        color: #0f172a;
        font-size: 16px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
        line-height: 1;
        transition: all 0.14s ease;
    }
    #walkinCheckinModal .wk-step-btn:hover:not(:disabled) {
        background: #f1f5f9;
        border-color: #0f172a;
    }
    #walkinCheckinModal .wk-step-btn:disabled {
        opacity: 0.38;
        cursor: not-allowed;
        background: #f8fafc;
    }
    #walkinCheckinModal .wk-step-input {
        width: 52px;
        height: 34px;
        padding: 0 4px !important;
        border-radius: 9px !important;
        border: 1px solid rgba(15, 23, 42, 0.14) !important;
        background: #f8fafc !important;
        color: #0f172a !important;
        font-size: 13.5px !important;
        font-weight: 700 !important;
        text-align: center;
        font-variant-numeric: tabular-nums;
        -moz-appearance: textfield;
    }
    #walkinCheckinModal .wk-step-input::-webkit-outer-spin-button,
    #walkinCheckinModal .wk-step-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    #walkinCheckinModal .wk-selected-area {
        margin-top: 14px;
        padding-top: 14px;
        border-top: 1px dashed rgba(15, 23, 42, 0.12);
    }
    #walkinCheckinModal .wk-selected-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 10px;
    }
    #walkinCheckinModal .wk-chips-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    #walkinCheckinModal .wk-room-chip {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        height: 32px;
        padding: 0 6px 0 12px;
        border-radius: 999px;
        background: #0f172a;
        color: #ffffff;
        font-size: 12.2px;
        font-weight: 600;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }
    #walkinCheckinModal .wk-room-chip-type {
        font-weight: 400;
        opacity: 0.78;
    }
    #walkinCheckinModal .wk-chip-remove {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        border: none;
        background: rgba(255, 255, 255, 0.18);
        color: #ffffff;
        font-size: 13px;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        cursor: pointer;
        transition: background 0.14s ease;
    }
    #walkinCheckinModal .wk-chip-remove:hover {
        background: rgba(255, 255, 255, 0.34);
    }
    #walkinCheckinModal .wk-specific-box {
        margin-top: 12px;
        padding: 14px;
        border-radius: 12px;
        background: #ffffff !important;
        border: 1px solid rgba(15, 23, 42, 0.08) !important;
        max-height: 175px;
        overflow-y: auto;
    }
    #walkinCheckinModal .wk-specific-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 8px;
    }
    #walkinCheckinModal .wk-room-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 34px;
        padding: 0 12px;
        border-radius: 9px;
        border: 1px solid rgba(15, 23, 42, 0.14);
        background: #f8fafc;
        color: #334155;
        font-size: 12.2px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.14s ease;
        font-variant-numeric: tabular-nums;
    }
    #walkinCheckinModal .wk-room-pill:hover {
        border-color: #0f172a;
        color: #0f172a;
    }
    #walkinCheckinModal .wk-room-pill.is-selected {
        background: #070709;
        border-color: #070709;
        color: #ffffff;
    }
    #walkinCheckinModal .wk-summary-bar {
        margin-top: 16px;
        padding: 14px 16px;
        border-radius: 12px;
        background: #ffffff !important;
        border: 1px solid rgba(15, 23, 42, 0.1) !important;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
    }
    #walkinCheckinModal .wk-summary-left {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        font-size: 12.8px;
        color: #475569;
    }
    #walkinCheckinModal .wk-status-pill {
        display: inline-flex;
        align-items: center;
        height: 25px;
        padding: 0 10px;
        border-radius: 999px;
        font-size: 11.8px;
        font-weight: 600;
        white-space: nowrap;
    }
    #walkinCheckinModal .wk-summary-right {
        font-size: 13.8px;
        font-weight: 700;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
    }
    @media (max-width: 640px) {
        #walkinCheckinModal .wk-mode-grid,
        #walkinCheckinModal .wk-grid-3,
        #walkinCheckinModal .wk-grid-2 {
            grid-template-columns: 1fr;
        }
        #walkinCheckinModal .wk-type-row {
            flex-direction: column;
            align-items: flex-start;
        }
        #walkinCheckinModal .wk-quick-controls {
            width: 100%;
        }
        #walkinCheckinModal .wk-quick-input {
            flex: 1;
        }
        #walkinCheckinModal .wk-footer {
            flex-direction: column-reverse;
        }
        #walkinCheckinModal .wk-footer .wk-btn {
            width: 100%;
        }
    }
</style>

<div class="modal fade" id="walkinCheckinModal" tabindex="-1" aria-labelledby="walkinCheckinModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header d-flex align-items-center justify-content-between">
                <div class="window-controls window-controls--modal d-flex align-items-center gap-1" style="pointer-events: none; margin: 0; padding: 0;" aria-hidden="true">
                    <span class="ctrl-dot ctrl-red"></span>
                </div>
                <h5 class="modal-title fw-bold text-dark m-0 text-center flex-grow-1" id="walkinCheckinModalTitle">Đặt &amp; Nhận Phòng Tại Quầy</h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Đóng" style="font-size: 0.78rem;"></button>
            </div>
            <div class="modal-body">
                <form id="walkin-checkin-form" onsubmit="event.preventDefault(); submitWalkinCheckin();">
                    <input type="hidden" id="walkin-type" value="now">

                    <!-- Khối 1: Thời gian lưu trú & Số lượng khách -->
                    <div class="wk-section">
                        <div class="wk-section-title">Thời gian lưu trú &amp; Số lượng khách đoàn</div>
                        <p class="wk-section-sub">Áp dụng đặt và nhận nhiều phòng ngay tại quầy 24/7 (kể cả sau 18:00).</p>

                        <div class="wk-grid-3">
                            <div class="wk-field">
                                <label for="walkin-checkout" class="wk-label">Ngày trả phòng <span class="text-danger">*</span></label>
                                <input type="date" id="walkin-checkout" class="wk-input" required onchange="onWalkinCheckoutChange()">
                            </div>
                            <div class="wk-field">
                                <label for="walkin-adults" class="wk-label">Tổng người lớn <span class="text-danger">*</span></label>
                                <input type="number" id="walkin-adults" class="wk-input" inputmode="numeric" step="1" value="1" min="1" max="200" required oninput="renderWalkinSummary()">
                            </div>
                            <div class="wk-field">
                                <label for="walkin-children" class="wk-label">Tổng trẻ em</label>
                                <input type="number" id="walkin-children" class="wk-input" inputmode="numeric" step="1" value="0" min="0" max="200" oninput="renderWalkinSummary()">
                            </div>
                        </div>
                    </div>

                    <!-- Khối 2: Chọn số lượng phòng -->
                    <div class="wk-section wk-section--muted">
                        <div class="wk-quick-head">
                            <div class="wk-quick-title-wrap">
                                <span class="wk-section-title" id="modal-rooms-label">Chọn phòng trống</span>
                                <span class="wk-avail-pill" id="walkin-avail-badge">Đang kiểm tra...</span>
                            </div>
                            <div class="wk-quick-controls">
                                <input type="number" id="walkin-quick-total-rooms" class="wk-input wk-quick-input" min="1" max="100" placeholder="Số phòng (VD: 10)" aria-label="Nhập nhanh tổng số phòng cần lấy">
                                <button type="button" class="wk-btn wk-btn-dark" onclick="applyQuickTotalWalkinRooms()">
                                    Chọn nhanh
                                </button>
                                <button type="button" class="wk-btn wk-btn-clear" onclick="clearWalkinModalRooms()">
                                    Bỏ chọn
                                </button>
                            </div>
                        </div>

                        <div id="walkin-type-qty-list" class="wk-type-list"></div>

                        <div class="wk-selected-area">
                            <div class="wk-selected-head">
                                <span class="wk-label" style="color: #475569;">Danh sách mã phòng gộp chung trong đơn:</span>
                                <button type="button" class="wk-btn wk-btn-outline" style="height: 32px; padding: 0 13px; font-size: 12px;" onclick="toggleWalkinSpecificRoomsBox()" id="walkin-toggle-specific-btn">
                                    <i class="bi bi-sliders2"></i>
                                    <span>Đổi mã phòng cụ thể</span>
                                </button>
                            </div>
                            <div id="modal-rooms-list" class="wk-chips-wrap"></div>

                            <div id="walkin-specific-rooms-box" class="wk-specific-box" style="display: none;">
                                <div class="wk-section-sub" style="margin: 0;">Bấm vào từng mã phòng bên dưới để bật hoặc tắt theo tầng mong muốn:</div>
                                <div id="walkin-specific-rooms-grid" class="wk-specific-grid"></div>
                            </div>
                        </div>

                        <div id="walkin-summary-bar" class="wk-summary-bar">
                            <div class="wk-summary-left">
                                <strong id="walkin-summary-rooms" style="color: #0f172a;">0 phòng đã chọn</strong>
                                <span style="color: #cbd5e1;">•</span>
                                <span id="walkin-summary-capacity">Sức chứa: 0 khách</span>
                                <span id="walkin-summary-status" class="wk-status-pill">Chưa chọn phòng</span>
                            </div>
                            <div class="wk-summary-right">
                                Tạm tính (<span id="walkin-summary-nights">1</span> đêm): <span id="walkin-summary-price">0 đ</span>
                            </div>
                        </div>
                    </div>

                    <!-- Khối 3: Người đại diện -->
                    <div class="wk-section">
                        <div style="margin-bottom: 14px;">
                            <div class="wk-section-title">Thông tin người đại diện đặt phòng</div>
                            <p class="wk-section-sub">Chỉ cần nhập thông tin 1 người đại diện duy nhất cho toàn bộ các phòng đã chọn.</p>
                        </div>
                        <div class="wk-grid-2">
                            <div class="wk-field">
                                <label for="walkin-name" class="wk-label">Họ và tên người đại diện <span class="text-danger">*</span></label>
                                <input type="text" id="walkin-name" class="wk-input" placeholder="Nguyễn Văn A" required>
                            </div>
                            <div class="wk-field">
                                <label for="walkin-phone" class="wk-label">Số điện thoại liên hệ <span class="text-danger">*</span></label>
                                <input type="tel" id="walkin-phone" class="wk-input" inputmode="numeric" pattern="0[0-9]{9}" maxlength="10" data-digits-only placeholder="0901234567" required>
                            </div>
                            <div class="wk-field" style="grid-column: 1 / -1;">
                                <label for="walkin-email" class="wk-label">Địa chỉ Email (Không bắt buộc)</label>
                                <input type="email" id="walkin-email" class="wk-input" placeholder="nguyenvana@gmail.com">
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="wk-footer">
                <button type="button" class="wk-btn wk-btn-footer-cancel" data-bs-dismiss="modal">Hủy bỏ</button>
                <button type="button" id="walkin-submit-btn" class="wk-btn wk-btn-footer-submit" onclick="submitWalkinCheckin()">Xác nhận nhận phòng ngay</button>
            </div>
        </div>
    </div>
</div>

<!-- Pre-booked Check-in Confirmation Modal -->
<div class="modal fade" id="prebookCheckinModal" tabindex="-1" aria-labelledby="prebookCheckinModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 18px; border: 1px solid rgba(0,0,0,0.08); box-shadow: 0 20px 50px rgba(0,0,0,0.15); overflow: hidden; background: #ffffff;">
            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3" style="background: #ffffff; border-bottom: 1px solid rgba(0,0,0,0.06);">
                <div class="window-controls window-controls--modal d-flex align-items-center gap-1" style="pointer-events: none; margin: 0; padding: 0;" aria-hidden="true">
                    <span class="ctrl-dot ctrl-red"></span>
                    <span class="ctrl-dot ctrl-yellow"></span>
                    <span class="ctrl-dot ctrl-green"></span>
                </div>
                <h5 class="modal-title fw-bold text-dark m-0 fs-6 text-center flex-grow-1" id="prebookCheckinModalLabel" style="color: #0f172a;">Xác nhận Đặt Phòng Trước</h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Đóng" style="font-size: 0.75rem;"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="prebook-id">
                
                <div class="p-3 mb-3" style="border-radius: 12px; background: #ffffff; border: 1px solid rgba(0,0,0,0.08);">
                    <div class="d-flex align-items-center mb-3">
                        <i class="fa-solid fa-user text-primary fs-3 me-3"></i>
                        <div>
                            <div class="text-muted small fw-medium" style="color: #64748b;">Khách hàng</div>
                            <h5 class="fw-bold mb-0 text-dark" id="prebook-name" style="color: #0f172a;">---</h5>
                        </div>
                    </div>
                    
                    <div class="row g-2 pt-2 border-top" style="border-color: rgba(0,0,0,0.06) !important;">
                        <div class="col-6">
                            <span class="text-muted small d-block" style="color: #64748b;">Số điện thoại</span>
                            <strong class="text-dark" id="prebook-phone" style="color: #0f172a;">---</strong>
                        </div>
                        <div class="col-6">
                            <span class="text-muted small d-block" style="color: #64748b;">Email</span>
                            <span class="text-dark fw-semibold" id="prebook-email" style="color: #0f172a; font-size: 0.85rem; word-break: break-all;">---</span>
                        </div>
                    </div>
                </div>
                
                <div class="p-3" style="border-radius: 12px; background: #ffffff; border: 1px solid rgba(0,0,0,0.08);">
                    <div class="mb-3">
                        <span class="text-muted small d-block mb-1" style="color: #64748b;"><i class="fa-solid fa-users me-1 text-secondary"></i> Số lượng khách</span>
                        <div class="fw-bold text-dark" id="prebook-guests" style="color: #0f172a;">---</div>
                    </div>
                    
                    <div class="row g-2 border-top pt-3" style="border-color: rgba(0,0,0,0.06) !important;">
                        <div class="col-6">
                            <span class="text-muted small d-block mb-1" style="color: #64748b;"><i class="fa-solid fa-calendar-days me-1 text-secondary"></i> Ngày trả phòng</span>
                            <strong class="text-dark" id="prebook-checkout" style="color: #0f172a;">---</strong>
                        </div>
                        <div class="col-6">
                            <span class="text-muted small d-block mb-1" style="color: #64748b;"><i class="fa-solid fa-money-bill-wave me-1 text-secondary"></i> Tổng số tiền</span>
                            <strong class="text-primary fs-5" id="prebook-price">---</strong>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer px-4 py-3 d-flex justify-content-end gap-2" style="background: #f8fafc; border-top: 1px solid rgba(0,0,0,0.06);">
                <button type="button" class="btn btn-light px-4 fw-medium" data-bs-dismiss="modal" style="border-radius: 10px; border: 1px solid rgba(0,0,0,0.1); color: #334155; font-size: 0.88rem;">Hủy</button>
                <button type="button" class="btn btn-primary px-4 fw-bold" onclick="confirmPrebookCheckin()" style="border-radius: 10px; font-size: 0.88rem;">Xác nhận Check-in</button>
            </div>
        </div>
    </div>
</div>

<!-- QR Scanner Modal -->
<div class="modal fade" id="qrScannerModal" tabindex="-1" aria-labelledby="qrScannerModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 18px; border: 1px solid rgba(0,0,0,0.08); box-shadow: 0 20px 50px rgba(0,0,0,0.15); overflow: hidden; background: #ffffff;">
            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3" style="background: #ffffff; border-bottom: 1px solid rgba(0,0,0,0.06);">
                <h5 class="modal-title fw-bold text-dark m-0 fs-6" id="qrScannerModalLabel" style="color: #0f172a;">Quét QR nhận phòng</h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Đóng" onclick="closeQRScanner()" style="font-size: 0.75rem;"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="mb-3 text-start">
                    <label for="qr-camera-select" class="form-label small fw-bold" style="color: #475569; font-size: 0.82rem;">Camera</label>
                    <select id="qr-camera-select" class="form-select" style="min-height: 44px; border-radius: 10px; border: 1px solid rgba(0,0,0,0.12); font-size: 0.85rem;" onchange="changeCamera(this.value)">
                        <option value="">Đang dò tìm camera...</option>
                    </select>
                </div>

                <div class="qr-scan-viewport-container mb-3 position-relative d-inline-block shadow-sm" style="width: 100%; max-width: 380px; aspect-ratio: 1; border-radius: 14px; overflow: hidden; background: #000;">
                    <div id="qr-reader" style="width: 100%; height: 100%;"></div>
                    <div class="qr-target-box">
                        <div class="corner top-left"></div>
                        <div class="corner top-right"></div>
                        <div class="corner bottom-left"></div>
                        <div class="corner bottom-right"></div>
                    </div>
                </div>

                <div class="qr-scan-actions">
                    <button type="button" id="qr-anti-glare-btn" class="qr-scan-action" aria-pressed="false" hidden onclick="toggleAntiGlare()">
                        <i class="bi bi-brightness-low" aria-hidden="true"></i>
                        <span>Giảm chói</span>
                    </button>
                    <label for="qr-image-input" class="qr-scan-action">
                        <i class="bi bi-image" aria-hidden="true"></i>
                        <span>Dùng ảnh QR</span>
                    </label>
                    <input type="file" id="qr-image-input" accept="image/png,image/jpeg,image/webp" hidden>
                </div>
                <p class="qr-scan-help">Giữ mã QR phẳng, nghiêng nhẹ để tránh phản sáng. Nếu màn hình khách quá sáng, hãy giảm độ sáng hoặc chọn ảnh QR đã lưu.</p>
                <div id="qr-scan-status" role="status" aria-live="polite">Căn mã QR vào khung màu xanh.</div>
                <div id="qr-scan-error" class="text-danger small mt-1" role="alert" style="display: none;"></div>
                <div class="mt-3 pt-3 border-top text-start" style="border-color: rgba(0,0,0,0.06) !important;">
                    <label for="manual-booking-id" class="form-label small fw-semibold mb-1" style="color: #475569; font-size: 0.78rem;">Nhập ID đặt phòng thủ công</label>
                    <div class="d-flex gap-2">
                        <input type="text" id="manual-booking-id" inputmode="numeric" class="form-control form-control-sm" placeholder="Ví dụ: 71 hoặc #71" autocomplete="off" style="min-height: 40px; border-radius: 10px;" onkeydown="if (event.key === 'Enter') { event.preventDefault(); lookupManualBookingId(); }">
                        <button type="button" id="manual-booking-submit-btn" class="btn btn-dark btn-sm px-3 fw-semibold" style="min-height: 40px; border-radius: 10px; white-space: nowrap;" onclick="lookupManualBookingId()">Tra cứu</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer px-4 py-3" style="background: #f8fafc; border-top: 1px solid rgba(0,0,0,0.06);">
                <button type="button" class="btn btn-light w-100 fw-medium" data-bs-dismiss="modal" style="border-radius: 10px; border: 1px solid rgba(0,0,0,0.08); color: #64748b;" onclick="closeQRScanner()">Hủy bỏ</button>
            </div>
        </div>
    </div>
</div>

<!-- QR Result Modal -->
<div class="modal fade" id="qrResultModal" tabindex="-1" aria-labelledby="qrResultModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius: 18px; border: 1px solid rgba(0,0,0,0.08); box-shadow: 0 20px 50px rgba(0,0,0,0.15); overflow: hidden; background: #ffffff;">
            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3" style="background: #ffffff; border-bottom: 1px solid rgba(0,0,0,0.06);">
                <h5 class="modal-title fw-bold text-dark m-0 fs-6" id="qrResultModalLabel" style="color: #0f172a;">Kết quả quét mã QR</h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Đóng" style="font-size: 0.75rem;"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="p-3 h-100" style="border-radius: 12px; background: #ffffff; border: 1px solid rgba(0,0,0,0.08);">
                            <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: #0f172a; border-color: rgba(0,0,0,0.06) !important;"><i class="fa-solid fa-address-card text-primary me-2"></i>Thông tin khách hàng</h6>
                            <div class="mb-3">
                                <span class="text-muted small d-block" style="color: #64748b;">Họ và Tên</span>
                                <strong class="fs-5" id="qr-guest-name" style="color: #0f172a;">---</strong>
                            </div>
                            <div class="mb-3">
                                <span class="text-muted small d-block" style="color: #64748b;">Số điện thoại</span>
                                <strong id="qr-guest-phone" style="color: #0f172a;">---</strong>
                            </div>
                            <div class="mb-3">
                                <span class="text-muted small d-block" style="color: #64748b;">Email</span>
                                <span class="fw-semibold" id="qr-guest-email" style="color: #0f172a; font-size: 0.9rem; word-break: break-all;">---</span>
                            </div>
                            <div class="row g-2 border-top pt-3 mt-1" style="border-color: rgba(0,0,0,0.06) !important;">
                                <div class="col-6">
                                    <span class="text-muted small d-block" style="color: #64748b;">Ngày nhận phòng</span>
                                    <strong id="qr-checkin-date" style="color: #0f172a;">---</strong>
                                </div>
                                <div class="col-6">
                                    <span class="text-muted small d-block" style="color: #64748b;">Ngày trả phòng</span>
                                    <strong id="qr-checkout-date" style="color: #0f172a;">---</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 h-100 d-flex flex-column" style="border-radius: 12px; background: #ffffff; border: 1px solid rgba(0,0,0,0.08);">
                            <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: #0f172a; border-color: rgba(0,0,0,0.06) !important;"><i class="fa-solid fa-bed text-primary me-2"></i>Thông tin phòng &amp; Thanh toán</h6>
                            <div class="mb-3 flex-grow-1">
                                <span class="text-muted small d-block mb-2" style="color: #64748b;">Danh sách phòng đặt:</span>
                                <div id="qr-room-list" class="d-flex flex-wrap gap-2"></div>
                            </div>
                            <div class="mb-3">
                                <span class="text-muted small d-block" style="color: #64748b;">Số lượng khách</span>
                                <strong id="qr-guest-counts" style="color: #0f172a;">---</strong>
                            </div>
                            <div class="border-top pt-3 mt-2" style="border-color: rgba(0,0,0,0.06) !important;">
                                <span class="text-muted small d-block" style="color: #64748b;">Tổng tiền thanh toán</span>
                                <strong class="text-primary fs-4" id="qr-total-price">---</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="qr-status-alert" class="alert mt-3 mb-0 py-3 d-flex align-items-center gap-3" style="display: none; border-radius: 12px; font-weight: 500;"></div>
            </div>
            <div class="modal-footer px-4 py-3 d-flex justify-content-end gap-2" style="background: #f8fafc; border-top: 1px solid rgba(0,0,0,0.06);">
                <button type="button" class="btn btn-light px-4 fw-medium" data-bs-dismiss="modal" style="border-radius: 10px; border: 1px solid rgba(0,0,0,0.08); color: #64748b;">Đóng</button>
                <button type="button" id="btn-qr-action" class="btn btn-primary px-4 fw-bold" style="border-radius: 10px; display: none;">Nhận phòng nhanh</button>
            </div>
        </div>
    </div>
</div>

@include('staff.partials.face-guest-manager')

<script>
    // Laravel Base URL & CSRF Token
    const BASE_URL = "{{ url('/') }}";
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const INTERNAL_CAPABILITIES = @json($permissions);

    let selectedRoomId = null;
    let selectedRoomData = null;
    let currentLateFee = 0;
    let isMultiSelectMode = false;
    let selectedRoomIds = [];
    let selectedRoomsData = [];
    function isOccupiedStatus(status) {
        return ['occupied', 'overdue'].includes(status);
    }


    function setRoomDetailOpen(open) {
        const workspace = document.querySelector('.staff-workspace');
        const mutate = () => workspace?.classList.toggle('has-room-detail', open);
        window.animateInternalRoomLayout ? window.animateInternalRoomLayout(mutate) : mutate();
    }

    const defaultImg = @json(asset('images/rooms/default.jpg'));

    function formatDateVi(value) {
        if (!value) return '---';
        const parts = String(value).split('-');
        return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : value;
    }
    function formatCheckinVi(value) {
        if (!value) return '---';
        const parts = String(value).split('-');
        return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]} 14:00` : value;
    }
    function formatCheckoutVi(value, scheduledIso = null) {
        if (scheduledIso) {
            const dt = new Date(scheduledIso);
            if (!Number.isNaN(dt.getTime())) {
                const parts = Object.fromEntries(new Intl.DateTimeFormat('en-GB', {
                    timeZone: 'Asia/Ho_Chi_Minh',
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false,
                }).formatToParts(dt).map(p => [p.type, p.value]));
                if (parts.day && parts.month && parts.year && parts.hour && parts.minute) {
                    return `${parts.day}/${parts.month}/${parts.year} ${parts.hour}:${parts.minute}`;
                }
            }
        }
        if (!value) return '---';
        const parts = String(value).split('-');
        return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]} 12:00` : value;
    }

    let boardRefreshController = null;
    let filterDebounceTimer = null;

    function refreshReceptionBoard({ reselectCurrentRoom = true } = {}) {
        const previousSelectedRoomId = selectedRoomId;
        const focusedRoomCardId = document.activeElement?.classList?.contains('room-card')
            ? document.activeElement.id
            : null;
        const previousFilters = {
            search: document.getElementById('search-input')?.value || '',
            floor: document.getElementById('filter-floor')?.value || 'Tất cả',
            type: document.getElementById('filter-type')?.value || 'Tất cả',
            guests: document.getElementById('filter-guests')?.value || 'Tất cả',
            status: document.getElementById('filter-status')?.value || 'Tất cả'
        };

        if (boardRefreshController) boardRefreshController.abort();
        boardRefreshController = new AbortController();

        return fetch(window.location.href, {
            cache: 'no-store',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: boardRefreshController.signal
        })
        .then(response => response.text())
        .then(html => {
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const replacements = [
                ['.operations-tier-2', '.operations-tier-2'],
                ['.staff-floor-nav', '.staff-floor-nav'],
                ['#room-grid-container', '#room-grid-container']
            ];

            replacements.forEach(([currentSelector, nextSelector]) => {
                const current = document.querySelector(currentSelector);
                const next = doc.querySelector(nextSelector);
                if (current && next) current.innerHTML = next.innerHTML;
            });

            const searchInput = document.getElementById('search-input');
            const floorSelect = document.getElementById('filter-floor');
            const typeSelect = document.getElementById('filter-type');
            const guestsSelect = document.getElementById('filter-guests');
            const statusSelect = document.getElementById('filter-status');

            if (searchInput) searchInput.value = previousFilters.search;
            const restoreSelect = (select, value) => {
                if (select) select.value = [...select.options].some(option => option.value === value) ? value : 'Tất cả';
            };
            restoreSelect(floorSelect, previousFilters.floor);
            restoreSelect(typeSelect, previousFilters.type);
            restoreSelect(guestsSelect, previousFilters.guests);
            restoreSelect(statusSelect, previousFilters.status);

            document.querySelectorAll('.legend-badge').forEach(el => {
                el.classList.toggle('active-filter', el.getAttribute('data-status-val') === previousFilters.status);
            });

            filterRooms();

            if (reselectCurrentRoom && previousSelectedRoomId && !isMultiSelectMode) {
                const card = document.getElementById(`room-card-${previousSelectedRoomId}`);
                if (card && card.closest('.room-card-wrapper')?.style.display !== 'none') {
                    card.click();
                    if (focusedRoomCardId) card.focus({ preventScroll: true });
                } else {
                    closeDetailPanel();
                }
            }
        })
        .catch(error => {
            if (error.name !== 'AbortError') console.error('Silent board refresh failed:', error);
        });
    }

    function toggleMultiSelectMode() {
        if (!INTERNAL_CAPABILITIES.bp_create_booking) return;
        const toggle = document.getElementById('multi-select-toggle');
        if (!toggle) return;
        isMultiSelectMode = toggle.checked;

        closeDetailPanel();
        selectedRoomIds = [];
        selectedRoomsData = [];
        document.querySelectorAll('.room-card').forEach(el => el.classList.remove('selected'));
    }

    function selectRoom(element, roomData) {
        if (!roomData) {
            roomData = JSON.parse(element.getAttribute('data-room'));
        }
        if (isMultiSelectMode) {
            const roomId = roomData.id;
            const index = selectedRoomIds.indexOf(roomId);

            if (index > -1) {
                selectedRoomIds.splice(index, 1);
                selectedRoomsData.splice(index, 1);
                element.classList.remove('selected');
            } else {
                if (roomData.ui_status !== 'available' || parseInt(roomData.has_today_booking) > 0) {
                    showToast('Trong chế độ chọn nhiều, chỉ được chọn các phòng đang trống!', 'bg-warning text-dark');
                    return;
                }
                selectedRoomIds.push(roomId);
                selectedRoomsData.push(roomData);
                element.classList.add('selected');
            }

            if (selectedRoomIds.length > 0) {
                setRoomDetailOpen(true);
                document.getElementById('empty-detail-panel').style.display = 'none';
                document.getElementById('room-detail-panel').style.display = 'flex';
                document.getElementById('room-detail-panel').classList.add('is-open');
                document.getElementById('single-room-container').style.display = 'none';
                document.getElementById('multi-room-container').style.display = 'flex';

                document.getElementById('detail-title').innerText = 'Đặt nhiều phòng';
                document.getElementById('multi-room-count').innerText = selectedRoomIds.length;
                const multiCapEl = document.getElementById('multi-room-capacity');
                if (multiCapEl) {
                    const totalGuestsCap = selectedRoomsData.reduce((s, r) => s + (parseInt(r.max_guests) || 0), 0);
                    const totalAdultsCap = selectedRoomsData.reduce((s, r) => s + (parseInt(r.max_adults) || 0), 0);
                    const totalChildrenCap = selectedRoomsData.reduce((s, r) => s + (parseInt(r.max_children) || 0), 0);
                    multiCapEl.innerText = `Sức chứa tối đa: ${totalGuestsCap} khách (${totalAdultsCap} NL, ${totalChildrenCap} TE)`;
                }

                const listContainer = document.getElementById('multi-room-list');
                listContainer.innerHTML = '';
                selectedRoomsData.forEach(r => {
                    const item = document.createElement('div');
                    item.className = 'd-flex justify-content-between align-items-center p-2 bg-white border rounded';
                    item.style.fontSize = '0.85rem';
                    item.innerHTML = `
                        <div>
                            <strong>Phòng ${r.room_number}</strong> 
                            <span class="text-muted" style="font-size:0.75rem;">(${r.type_name})</span>
                        </div>
                        <span class="badge bg-success">Đang trống</span>
                    `;
                    listContainer.appendChild(item);
                });
            } else {
                closeDetailPanel();
            }
        } else {
            setRoomDetailOpen(true);
            selectedRoomId = roomData.id;
            selectedRoomData = roomData;

            document.querySelectorAll('.room-card').forEach(el => el.classList.remove('selected'));
            element.classList.add('selected');

            if (detailCloseTimer) {
                clearTimeout(detailCloseTimer);
                detailCloseTimer = null;
            }
            document.getElementById('empty-detail-panel').style.display = 'none';
            document.getElementById('room-detail-panel').style.display = 'flex';
            document.getElementById('room-detail-panel').classList.add('is-open');
            document.getElementById('single-room-container').style.display = 'block';
            document.getElementById('multi-room-container').style.display = 'none';

            document.getElementById('detail-title').innerText = 'Phòng ' + roomData.room_number;
            document.getElementById('detail-type').innerText = roomData.type_name;
            document.getElementById('detail-capacity').innerText = roomData.max_guests + ' người';
            document.getElementById('detail-price').innerText = new Intl.NumberFormat('vi-VN').format(roomData.price) + ' đ / đêm';
            document.getElementById('detail-amenities').innerText = roomData.amenities_list || 'Không có';
            document.getElementById('detail-img').src = roomData.image_url || defaultImg;
            document.getElementById('detail-img').alt = roomData.type_name || ('Phòng ' + roomData.room_number);
            document.getElementById('detail-capacity').innerText = `${roomData.max_guests} khách tối đa (${roomData.max_adults} người lớn, ${roomData.max_children} trẻ em)`;

            let badgeClass = 'bg-secondary';
            let statusText = '';
                switch(roomData.ui_status || roomData.status) {
                case 'available': badgeClass = 'bg-success text-white'; statusText = 'Đang trống'; break;
                case 'occupied': badgeClass = 'bg-primary'; statusText = 'Đang lưu trú'; break;
                case 'cleaning': badgeClass = 'bg-warning text-dark'; statusText = 'Đang dọn dẹp'; break;
                case 'maintenance': badgeClass = 'bg-danger'; statusText = 'Bảo trì'; break;
                case 'booked': badgeClass = 'bg-warning text-dark'; statusText = 'Đã đặt'; break;
                case 'overdue': badgeClass = 'bg-danger'; statusText = 'Quá giờ trả'; break;
            }
            document.getElementById('detail-status-badge').innerHTML = `<span class="badge ${badgeClass} rounded-pill px-3">${statusText}</span>`;

    const isOccupiedLike = isOccupiedStatus(roomData.ui_status || roomData.status) || (parseInt(roomData.has_active_booking) > 0);
    const specsCard = document.getElementById('room-specs-card');
    if (specsCard) {
        specsCard.style.setProperty('display', isOccupiedLike ? 'none' : 'block', 'important');
    }
            ['detail-type', 'detail-capacity', 'detail-price', 'detail-amenities'].forEach(id => {
                const el = document.getElementById(id);
                if (el && el.parentElement) {
                    el.parentElement.style.display = isOccupiedLike ? 'none' : 'flex';
                }
            });

            const occupiedInfo = document.getElementById('occupied-booking-info');
            if (occupiedInfo) {
                occupiedInfo.style.display = isOccupiedLike ? 'block' : 'none';
            }

            if (isOccupiedLike) {
                if (parseInt(roomData.has_active_booking) > 0) {
                    document.getElementById('occupied-booking-id').innerText = '# ' + roomData.active_booking_id;
                    document.getElementById('occupied-customer-name').innerText = roomData.customer_name || '---';
                    document.getElementById('occupied-customer-phone').innerText = roomData.customer_phone || '---';
                    document.getElementById('occupied-customer-email').innerText = roomData.active_customer_email || '---';
                    document.getElementById('occupied-checkin').innerText = formatCheckinVi(roomData.active_check_in);
                    document.getElementById('occupied-checkout').innerText = formatCheckoutVi(roomData.active_check_out, roomData.active_scheduled_checkout_at);

                    const adults = parseInt(roomData.active_adult_count) || 0;
                    const children = parseInt(roomData.active_child_count) || 0;
                    document.getElementById('occupied-guests').innerText = `${adults} người lớn` + (children > 0 ? `, ${children} trẻ em` : '');
                    
                    const total = Number(roomData.active_total_price || 0);
                    document.getElementById('occupied-total-price').innerText = new Intl.NumberFormat('vi-VN').format(total) + ' đ';
                } else {
                    document.getElementById('occupied-booking-id').innerText = 'Chưa có booking';
                    document.getElementById('occupied-customer-name').innerText = 'Phòng đang được sử dụng';
                    document.getElementById('occupied-customer-phone').innerText = '---';
                    document.getElementById('occupied-customer-email').innerText = '---';
                    document.getElementById('occupied-checkin').innerText = '---';
                    document.getElementById('occupied-checkout').innerText = '---';
                    document.getElementById('occupied-guests').innerText = '---';
                    document.getElementById('occupied-total-price').innerText = '---';
                }
            }

            const todayInfo = document.getElementById('today-booking-info');
            if (todayInfo) {
                const hasTodayBooking = parseInt(roomData.has_today_booking) > 0;
                todayInfo.style.display = hasTodayBooking ? 'block' : 'none';
                if (hasTodayBooking) {
                    document.getElementById('today-booking-id').innerText = '# ' + (roomData.today_booking_id || '---');
                    document.getElementById('today-customer-name').innerText = roomData.today_customer_name || '---';
                    document.getElementById('today-customer-phone').innerText = roomData.today_customer_phone || '---';
                    document.getElementById('today-customer-email').innerText = roomData.today_customer_email || 'Chưa cung cấp';
                    document.getElementById('today-checkin').innerText = formatCheckinVi(roomData.today_check_in);
                    document.getElementById('today-checkout').innerText = formatCheckoutVi(roomData.today_check_out);

                    const adults = parseInt(roomData.today_adult_count) || 0;
                    const children = parseInt(roomData.today_child_count) || 0;
                    document.getElementById('today-guests').innerText = `${adults} người lớn` + (children > 0 ? `, ${children} trẻ em` : '');
                    
                    const total = Number(roomData.today_total_price || 0);
                    document.getElementById('today-total-price').innerText = new Intl.NumberFormat('vi-VN').format(total) + ' đ';
                }
            }

            const bookingRow = document.getElementById('detail-booking-row');
            if (bookingRow) {
                bookingRow.style.display = parseInt(roomData.has_today_booking) > 0 ? 'flex' : 'none';
            }

            resetActionButtons(roomData.ui_status || roomData.status);
        }
    }

    let detailCloseTimer = null;

    function closeDetailPanel() {
        const panel = document.getElementById('room-detail-panel');
        if (detailCloseTimer) {
            clearTimeout(detailCloseTimer);
            detailCloseTimer = null;
        }
        setRoomDetailOpen(false);
        panel.classList.remove('is-open');
        detailCloseTimer = setTimeout(() => {
            if (!panel.classList.contains('is-open')) {
                panel.style.display = 'none';
            }
            detailCloseTimer = null;
        }, 220);
        document.getElementById('empty-detail-panel').style.display = 'none';
        document.getElementById('single-room-container').style.display = 'block';
        document.getElementById('multi-room-container').style.display = 'none';
        document.querySelectorAll('.room-card').forEach(el => el.classList.remove('selected'));
        selectedRoomId = null;
        selectedRoomData = null;
        if (isMultiSelectMode) {
            selectedRoomIds = [];
            selectedRoomsData = [];
        }
    }

    function resetActionButtons(currentStatus) {
        const btnAvailable = document.getElementById('btn-action-available');
        const btnOccupied = document.getElementById('btn-action-occupied');
        const btnExtend = document.getElementById('btn-action-extend');
        const btnCleaningDone = document.getElementById('btn-action-cleaning-done');
        const btnMaintenanceDone = document.getElementById('btn-action-maintenance-done');
        const btnCleaningRequestDone = document.getElementById('btn-action-cleaning-request-done');
        const btnMaintenanceStart = document.getElementById('btn-action-maintenance-start');
        const btnFaceId = document.getElementById('btn-action-face-id');
        const extendIcon = document.getElementById('btn-action-extend-icon');
        const extendLabel = document.getElementById('btn-action-extend-label');

        if (btnAvailable) { btnAvailable.style.display = 'none'; btnAvailable.disabled = false; }
        if (btnOccupied) { btnOccupied.style.display = 'none'; btnOccupied.disabled = false; }
        if (btnExtend) { btnExtend.style.display = 'none'; btnExtend.disabled = false; }
        if (extendIcon) extendIcon.className = 'bi bi-calendar-plus';
        if (extendLabel) extendLabel.textContent = 'Gia hạn lưu trú';
        if (btnCleaningDone) { btnCleaningDone.style.display = 'none'; btnCleaningDone.disabled = false; }
        if (btnMaintenanceDone) { btnMaintenanceDone.style.display = 'none'; btnMaintenanceDone.disabled = false; }
        if (btnCleaningRequestDone) { btnCleaningRequestDone.style.display = 'none'; btnCleaningRequestDone.disabled = false; }
        if (btnMaintenanceStart) { btnMaintenanceStart.style.display = 'none'; btnMaintenanceStart.disabled = false; }
        if (btnFaceId) { btnFaceId.style.display = 'none'; btnFaceId.disabled = false; }

        const isOccupied = isOccupiedStatus(currentStatus) || (selectedRoomData && parseInt(selectedRoomData.has_active_booking) > 0);

        if (currentStatus === 'available' || currentStatus === 'booked') {
            const hasTodayBooking = selectedRoomData && parseInt(selectedRoomData.has_today_booking) > 0;
            const canCheckInSelectedRoom = INTERNAL_CAPABILITIES.bp_checkin_checkout
                && (hasTodayBooking || INTERNAL_CAPABILITIES.bp_create_booking);
            if (btnOccupied && canCheckInSelectedRoom) btnOccupied.style.display = 'inline-flex';
            if (btnMaintenanceStart && currentStatus === 'available' && !hasTodayBooking && INTERNAL_CAPABILITIES.bp_clean_status) {
                btnMaintenanceStart.style.display = 'inline-flex';
            }
        } else if (isOccupied) {
            if (btnAvailable) btnAvailable.style.display = 'inline-flex';
            if (btnFaceId && selectedRoomData?.active_booking_id) btnFaceId.style.display = 'inline-flex';
            if (btnExtend) {
                btnExtend.style.display = 'inline-flex';
                const hasActiveBooking = Boolean(selectedRoomData && parseInt(selectedRoomData.has_active_booking) > 0);
                btnExtend.disabled = !hasActiveBooking;
                const isBlocked = hasActiveBooking && selectedRoomData.extension_can_extend === false;
                if (extendIcon) extendIcon.className = isBlocked ? 'bi bi-lock-fill' : 'bi bi-calendar-plus';
                if (extendLabel) extendLabel.textContent = isBlocked ? 'Không thể gia hạn' : 'Gia hạn lưu trú';
            }
            if (btnCleaningRequestDone && selectedRoomData?.needs_cleaning) {
                btnCleaningRequestDone.style.display = 'inline-flex';
            }
        } else if (currentStatus === 'cleaning') {
            if (btnCleaningDone) btnCleaningDone.style.display = 'inline-flex';
        } else if (currentStatus === 'maintenance') {
            if (btnMaintenanceDone) btnMaintenanceDone.style.display = 'inline-flex';
        }
    }

    async function setRoomManualStatus(targetStatus) {
        if (!INTERNAL_CAPABILITIES.bp_clean_status || !selectedRoomId) return;
        const button = document.getElementById('btn-action-maintenance-start');
        if (button) button.disabled = true;
        const url = @json(route($routePrefix . '.room.status', ['id' => '__ROOM__']))
            .replace('__ROOM__', encodeURIComponent(selectedRoomId));
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: JSON.stringify({ status: targetStatus }),
                cache: 'no-store',
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Không thể cập nhật trạng thái phòng.');
            }
            showToast(result.message, 'bg-success');
            await refreshReceptionBoard();
        } catch (error) {
            showToast(error.message || 'Không thể cập nhật trạng thái phòng.', 'bg-danger');
        } finally {
            if (button) button.disabled = false;
        }
    }

    function openSelectedRoomFaceId() {
        if (!selectedRoomData?.active_booking_id || !selectedRoomData?.id) {
            showToast('Chỉ đăng ký Face ID cho phòng đang có khách lưu trú.', 'bg-warning text-dark');
            return;
        }

        window.openFaceGuestManager?.({
            bookingId: selectedRoomData.active_booking_id,
            roomId: selectedRoomData.id,
            roomNumber: selectedRoomData.room_number,
            customerName: selectedRoomData.customer_name,
            customerPhone: selectedRoomData.customer_phone,
        });
    }

    async function completeCleaningRequest() {
        if (!INTERNAL_CAPABILITIES.bp_clean_status) return;
        if (!selectedRoomId || !selectedRoomData?.needs_cleaning) return;
        const button = document.getElementById('btn-action-cleaning-request-done');
        if (button) button.disabled = true;
        const url = @json(route($routePrefix . '.room.cleaning.complete', ['roomId' => '__ROOM__']))
            .replace('__ROOM__', encodeURIComponent(selectedRoomId));
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                cache: 'no-store',
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Không thể hoàn tất yêu cầu dọn phòng.');
            showToast(result.message, 'bg-success');
            await refreshReceptionBoard();
        } catch (error) {
            showToast(error.message, 'bg-danger');
        } finally {
            if (button) button.disabled = false;
        }
    }

    function openExtendStayModal() {
        if (!INTERNAL_CAPABILITIES.bp_extend_stay) return;
        if (!selectedRoomData) return;

        const currentStatus = selectedRoomData.ui_status || selectedRoomData.status;
        if (!isOccupiedStatus(currentStatus) && parseInt(selectedRoomData.has_active_booking) <= 0) {
            showToast('Chỉ có thể gia hạn phòng đang sử dụng.', 'bg-warning text-dark');
            return;
        }

        if (parseInt(selectedRoomData.has_active_booking) <= 0) {
            showToast('Phòng chưa có booking checked-in để gia hạn.', 'bg-warning text-dark');
            return;
        }

        const canExtend = selectedRoomData.extension_can_extend !== false;
        const blockReason = selectedRoomData.extension_block_reason || '';
        const limitNote = selectedRoomData.extension_limit_note || '';
        const blockedAlert = document.getElementById('extend-blocked-alert');
        const blockedReasonEl = document.getElementById('extend-blocked-reason');
        const limitAlert = document.getElementById('extend-limit-alert');
        const limitNoteEl = document.getElementById('extend-limit-note');
        const controlsWrap = document.getElementById('extend-controls-wrap');
        const modeEl = document.getElementById('extend-mode');
        const amountEl = document.getElementById('extend-amount');
        const submitBtn = document.getElementById('btn-submit-extend-stay');
        const cancelBtn = document.getElementById('btn-cancel-extend-stay');

        document.getElementById('extend-room-label').innerText = 'Phòng ' + selectedRoomData.room_number;

        if (!canExtend) {
            if (blockedAlert) {
                blockedAlert.classList.remove('d-none');
                blockedAlert.classList.add('d-flex');
            }
            if (blockedReasonEl) {
                blockedReasonEl.textContent = blockReason || 'Phòng hiện không đủ điều kiện gia hạn theo nghiệp vụ.';
            }
            if (limitAlert) {
                limitAlert.classList.add('d-none');
                limitAlert.classList.remove('d-flex');
            }
            if (controlsWrap) controlsWrap.classList.add('d-none');
            if (modeEl) modeEl.disabled = true;
            if (amountEl) amountEl.disabled = true;
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.classList.add('d-none');
            }
            if (cancelBtn) cancelBtn.textContent = 'Đóng';
        } else {
            if (blockedAlert) {
                blockedAlert.classList.add('d-none');
                blockedAlert.classList.remove('d-flex');
            }
            if (controlsWrap) controlsWrap.classList.remove('d-none');
            if (modeEl) {
                modeEl.disabled = false;
                modeEl.value = 'hours';
            }
            if (amountEl) {
                amountEl.disabled = false;
                amountEl.value = 1;
            }
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.classList.remove('d-none');
            }
            if (cancelBtn) cancelBtn.textContent = 'Hủy';
            if (limitAlert && limitNoteEl) {
                if (limitNote) {
                    limitNoteEl.textContent = limitNote;
                    limitAlert.classList.remove('d-none');
                    limitAlert.classList.add('d-flex');
                } else {
                    limitAlert.classList.add('d-none');
                    limitAlert.classList.remove('d-flex');
                }
            }
            syncExtendMode();
        }

        const modal = new bootstrap.Modal(document.getElementById('extendStayModal'));
        modal.show();
    }

    function formatStaffVnd(value) {
        return Math.max(0, Math.round(Number(value) || 0)).toLocaleString('vi-VN') + ' đ';
    }

    function updateStaffExtendPricingPreview() {
        const box = document.getElementById('extend-price-summary');
        if (!box) return;
        const pricing = selectedRoomData?.extension_pricing || null;
        if (!pricing || selectedRoomData?.extension_can_extend === false) {
            box.classList.add('d-none');
            return;
        }

        const mode = document.getElementById('extend-mode')?.value || 'hours';
        const amountEl = document.getElementById('extend-amount');
        const rawAmount = parseInt(amountEl?.value || '', 10);
        const max = Math.max(1, parseInt(amountEl?.max || (mode === 'hours' ? '12' : '30'), 10) || 1);
        const options = mode === 'hours' ? pricing.hourly : pricing.daily;
        const entry = Number.isInteger(rawAmount) && rawAmount >= 1 && rawAmount <= max && options
            ? options[String(rawAmount)]
            : null;

        const currentTotal = Number(pricing.current_total_price || 0);
        const paidAmount = Number(pricing.paid_amount || 0);
        const lateFee = Number(pricing.late_checkout_fee || 0);
        const convertNote = document.getElementById('staff-extend-convert-note');

        box.classList.remove('d-none');
        if (!entry) {
            document.getElementById('staff-extend-preview-checkout').textContent = '--';
            document.getElementById('staff-extend-preview-added').textContent = '--';
            document.getElementById('staff-extend-preview-total').textContent = formatStaffVnd(currentTotal);
            document.getElementById('staff-extend-preview-payable').textContent = formatStaffVnd(Math.max(0, currentTotal + lateFee - paidAmount));
            if (convertNote) convertNote.classList.add('d-none');
            return;
        }

        const added = Number(entry.added_amount || 0);
        const newTotal = Math.round(currentTotal + added);
        const payable = Math.max(0, Math.round(newTotal + lateFee - paidAmount));
        document.getElementById('staff-extend-preview-checkout').textContent = entry.new_checkout || '--';
        document.getElementById('staff-extend-preview-added').textContent = '+' + formatStaffVnd(added);
        document.getElementById('staff-extend-preview-total').textContent = formatStaffVnd(newTotal);
        document.getElementById('staff-extend-preview-payable').textContent = formatStaffVnd(payable);
        if (convertNote) {
            convertNote.classList.toggle('d-none', !(mode === 'hours' && entry.converts_to_night));
        }
    }

    function syncExtendMode() {
        const mode = document.getElementById('extend-mode').value;
        const amount = document.getElementById('extend-amount');
        const maxHours = Math.max(1, parseInt(selectedRoomData?.extension_max_hours || '12', 10) || 12);
        const maxDays = Math.max(1, parseInt(selectedRoomData?.extension_max_days || '30', 10) || 30);
        document.getElementById('extend-amount-label').textContent = mode === 'hours' ? 'Số giờ gia hạn' : 'Số ngày gia hạn';
        document.getElementById('extend-help').textContent = mode === 'hours'
            ? 'Tính 10% giá đêm/giờ đến 18:00; vượt mốc này hệ thống tính thành một đêm.'
            : `Từ 1 đến ${maxDays} ngày, tính theo giá phòng hiện tại.`;
        amount.max = mode === 'hours' ? maxHours : maxDays;
        if (Number(amount.value) > Number(amount.max)) {
            amount.value = 1;
        }
        updateStaffExtendPricingPreview();
    }

    function submitExtendStay() {
        if (!INTERNAL_CAPABILITIES.bp_extend_stay) return;
        if (!selectedRoomId) return;
        if (selectedRoomData && selectedRoomData.extension_can_extend === false) {
            showToast(selectedRoomData.extension_block_reason || 'Phòng không thể gia hạn do đã có lịch đặt kế tiếp.', 'bg-warning text-dark');
            return;
        }

        const mode = document.getElementById('extend-mode').value;
        const amountInput = document.getElementById('extend-amount');
        const amount = parseInt(amountInput.value, 10);
        const max = mode === 'hours'
            ? Math.max(1, parseInt(selectedRoomData?.extension_max_hours || '12', 10) || 12)
            : Math.max(1, parseInt(selectedRoomData?.extension_max_days || '30', 10) || 30);

        if (!amount || amount < 1 || amount > max) {
            showToast(`Số ${mode === 'hours' ? 'giờ' : 'ngày'} gia hạn phải từ 1 đến ${max}.`, 'bg-warning text-dark');
            amountInput.focus();
            return;
        }

        fetch("{{ route($routePrefix . '.reception.extend') }}", {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            body: JSON.stringify({ room_id: selectedRoomId, mode, amount })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const modalEl = document.getElementById('extendStayModal');
                const modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();

                showToast(data.message, 'bg-success');
                refreshReceptionBoard();
            } else {
                showToast('Lỗi: ' + data.message, 'bg-danger');
            }
        })
        .catch(error => {
            console.error(error);
            showToast('Lỗi hệ thống khi gia hạn lưu trú.', 'bg-danger');
        });
    }

    function handleSingleCheckin() {
        if (!INTERNAL_CAPABILITIES.bp_checkin_checkout) return;
        if (!selectedRoomData) return;
        
        if (parseInt(selectedRoomData.has_today_booking) > 0) {
            fetch(`{{ route($routePrefix . '.reception.today-booking') }}?room_id=${selectedRoomData.id}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const b = data.booking;
                    document.getElementById('prebook-id').value = b.id;
                    document.getElementById('prebook-name').innerText = b.customer_name;
                    document.getElementById('prebook-phone').innerText = b.customer_phone;
                    document.getElementById('prebook-email').innerText = b.customer_email || 'Chưa cung cấp';
                    document.getElementById('prebook-guests').innerText = `${b.adult_count} người lớn, ${b.child_count} trẻ em`;
                    
                    const parts = b.check_out.split('-');
                    const formattedCheckOut = parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : b.check_out;
                    document.getElementById('prebook-checkout').innerText = formattedCheckOut;
                    document.getElementById('prebook-price').innerText = Number(b.total_price).toLocaleString('vi-VN') + ' đ';
                    
                    const modal = new bootstrap.Modal(document.getElementById('prebookCheckinModal'));
                    modal.show();
                } else {
                    showToast('Lỗi: ' + data.message, 'bg-danger');
                }
            })
            .catch(error => {
                console.error(error);
                showToast('Lỗi hệ thống khi lấy thông tin lịch đặt trước.', 'bg-danger');
            });
        } else {
            openSingleWalkinModal();
        }
    }

    let isSubmittingSingleWalkin = false;

    function openSingleWalkinModal() {
        if (!INTERNAL_CAPABILITIES.bp_create_booking || !INTERNAL_CAPABILITIES.bp_checkin_checkout) return;
        if (!selectedRoomData) {
            showToast('Vui lòng chọn một phòng trống.', 'bg-danger');
            return;
        }
        if (selectedRoomData.ui_status !== 'available') {
            showToast('Chỉ có thể check-in phòng đang trống.', 'bg-danger');
            return;
        }

        const listEl = document.getElementById('single-modal-rooms-list');
        if (listEl) {
            listEl.innerHTML = '';
            const span = document.createElement('span');
            span.className = 'badge bg-primary px-3 py-2 fs-6';
            span.innerText = 'Phòng ' + selectedRoomData.room_number;
            listEl.appendChild(span);
        }

        const tomorrowStr = getHanoiTomorrowDateString();
        const checkoutEl = document.getElementById('single-walkin-checkout');
        if (checkoutEl) {
            checkoutEl.min = tomorrowStr;
            checkoutEl.value = tomorrowStr;
        }

        document.getElementById('single-walkin-name').value = '';
        document.getElementById('single-walkin-phone').value = '';
        document.getElementById('single-walkin-email').value = '';
        document.getElementById('single-walkin-adults').value = 1;
        document.getElementById('single-walkin-children').value = 0;

        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('singleWalkinCheckinModal'));
        modal.show();
    }

    function submitSingleWalkinCheckin() {
        if (!INTERNAL_CAPABILITIES.bp_create_booking || !INTERNAL_CAPABILITIES.bp_checkin_checkout || isSubmittingSingleWalkin) return;
        if (!selectedRoomData) return;

        const name = document.getElementById('single-walkin-name').value.trim();
        const phone = document.getElementById('single-walkin-phone').value.trim();
        const email = document.getElementById('single-walkin-email').value.trim();
        const adults = parseInt(document.getElementById('single-walkin-adults').value, 10) || 1;
        const children = parseInt(document.getElementById('single-walkin-children').value, 10) || 0;
        const checkout = document.getElementById('single-walkin-checkout').value;

        if (!name || !phone || !checkout) {
            showToast('Vui lòng điền đầy đủ các thông tin bắt buộc.', 'bg-danger');
            return;
        }

        const submitBtn = document.getElementById('single-walkin-submit-btn');
        isSubmittingSingleWalkin = true;
        if (submitBtn) submitBtn.disabled = true;

        fetch("{{ route($routePrefix . '.reception.walkin') }}", {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                room_ids: [selectedRoomData.id],
                customer_name: name,
                customer_phone: phone,
                customer_email: email,
                adult_count: adults,
                child_count: children,
                walkin_type: 'now',
                check_out: checkout
            })
        })
        .then(response => response.json().then(data => ({ ok: response.ok, data })))
        .then(({ ok, data }) => {
            if (ok && data.success) {
                const modalEl = document.getElementById('singleWalkinCheckinModal');
                const modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();

                showToast(data.message, 'bg-success');
                refreshReceptionBoard({ reselectCurrentRoom: true });
            } else {
                const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                showToast('Lỗi: ' + (firstErr || data?.message || 'Không thể nhận phòng.'), 'bg-danger');
            }
        })
        .catch(error => {
            console.error(error);
            showToast('Lỗi hệ thống khi thực hiện Check-in.', 'bg-danger');
        })
        .finally(() => {
            isSubmittingSingleWalkin = false;
            if (submitBtn) submitBtn.disabled = false;
        });
    }

    function confirmPrebookCheckin() {
        if (!INTERNAL_CAPABILITIES.bp_checkin_checkout) return;
        checkInSelectedRoom();
    }

    async function checkInSelectedRoom() {
        if (!INTERNAL_CAPABILITIES.bp_checkin_checkout || !selectedRoomId) return;

        const url = @json(route($routePrefix . '.room.checkin', ['id' => '__ROOM__']))
            .replace('__ROOM__', encodeURIComponent(selectedRoomId));
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
            });
            const data = await response.json();
            if (!response.ok || !data.success) {
                showToast(data.message || 'Không thể nhận phòng.', 'bg-danger');
                return;
            }

            const modalEl = document.getElementById('prebookCheckinModal');
            const modal = modalEl ? bootstrap.Modal.getInstance(modalEl) : null;
            modal?.hide();
            showToast(data.message, 'bg-success');
            refreshReceptionBoard();
        } catch (error) {
            console.error(error);
            showToast('Lỗi hệ thống khi nhận phòng.', 'bg-danger');
        }
    }

    let walkinAvailableRooms = [];
    let walkinAvailableByType = [];
    let walkinModalSelectedIds = [];
    let walkinNights = 1;
    let walkinCanHold = true;
    let walkinFetchController = null;
    let isSubmittingWalkin = false;

    function escapeWalkinHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getHanoiTomorrowDateString() {
        const nowHanoiStr = new Intl.DateTimeFormat('en-CA', {
            timeZone: 'Asia/Ho_Chi_Minh',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
        }).format(new Date());
        const [y, m, d] = nowHanoiStr.split('-').map(Number);
        const dt = new Date(Date.UTC(y, m - 1, d + 1));
        return [
            dt.getUTCFullYear(),
            String(dt.getUTCMonth() + 1).padStart(2, '0'),
            String(dt.getUTCDate()).padStart(2, '0')
        ].join('-');
    }

    function setWalkinMode(mode) {
        if (!INTERNAL_CAPABILITIES.bp_create_booking) return;
        const resolvedMode = INTERNAL_CAPABILITIES.bp_checkin_checkout ? 'now' : 'hold';
        const typeInput = document.getElementById('walkin-type');
        if (typeInput) typeInput.value = resolvedMode;

        const titleEl = document.getElementById('walkinCheckinModalTitle');
        if (titleEl) {
            titleEl.innerText = resolvedMode === 'now'
                ? 'Đặt & Nhận Nhiều Phòng Tại Quầy'
                : 'Tạo Đặt Phòng Tại Quầy';
        }
        renderWalkinSummary();
    }

    function openWalkinCheckinModal(walkinType = null) {
        if (!INTERNAL_CAPABILITIES.bp_create_booking) return;
        const resolvedMode = INTERNAL_CAPABILITIES.bp_checkin_checkout ? 'now' : 'hold';

        let preselectedRooms = [];
        if (isMultiSelectMode) {
            preselectedRooms = selectedRoomsData.filter(r => r.ui_status === 'available' && !(parseInt(r.has_today_booking) > 0));
        }

        const tomorrowStr = getHanoiTomorrowDateString();
        const checkoutEl = document.getElementById('walkin-checkout');
        if (checkoutEl) {
            checkoutEl.min = tomorrowStr;
            checkoutEl.value = tomorrowStr;
        }

        document.getElementById('walkin-name').value = '';
        document.getElementById('walkin-phone').value = '';
        document.getElementById('walkin-email').value = '';
        document.getElementById('walkin-adults').value = Math.max(1, preselectedRooms.length);
        document.getElementById('walkin-children').value = 0;
        const quickInput = document.getElementById('walkin-quick-total-rooms');
        if (quickInput) quickInput.value = preselectedRooms.length > 0 ? preselectedRooms.length : '';

        const specificBox = document.getElementById('walkin-specific-rooms-box');
        if (specificBox) specificBox.style.display = 'none';

        walkinModalSelectedIds = preselectedRooms.map(r => Number(r.id));
        setWalkinMode(resolvedMode);

        const modalEl = document.getElementById('walkinCheckinModal');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();

        loadAvailableWalkinRooms(tomorrowStr, {
            preserveSelection: true,
            defaultOneIfEmpty: preselectedRooms.length === 0
        });
    }

    function onWalkinCheckoutChange() {
        const checkoutEl = document.getElementById('walkin-checkout');
        if (!checkoutEl || !checkoutEl.value) return;
        loadAvailableWalkinRooms(checkoutEl.value, { preserveSelection: true, defaultOneIfEmpty: false });
    }

    function loadAvailableWalkinRooms(checkoutDate, options = {}) {
        const availBadge = document.getElementById('walkin-avail-badge');
        if (availBadge) availBadge.innerText = 'Đang kiểm tra phòng trống...';

        if (walkinFetchController) walkinFetchController.abort();
        walkinFetchController = new AbortController();

        const url = new URL(@json(route($routePrefix . '.reception.available-rooms')), window.location.origin);
        url.searchParams.set('check_out', checkoutDate);

        fetch(url.toString(), {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            signal: walkinFetchController.signal
        })
        .then(res => res.json().then(body => ({ ok: res.ok, body })))
        .then(({ ok, body }) => {
            if (!ok || !body.success) {
                walkinAvailableRooms = [];
                walkinAvailableByType = [];
                walkinModalSelectedIds = [];
                if (availBadge) availBadge.innerText = '0 phòng khả dụng';
                showToast(body.message || 'Không thể kiểm tra phòng trống cho ngày đã chọn.', 'bg-danger');
                renderWalkinRoomSelector();
                return;
            }

            walkinAvailableRooms = Array.isArray(body.rooms) ? body.rooms : [];
            walkinAvailableByType = Array.isArray(body.by_type) ? body.by_type : [];
            walkinNights = Number(body.nights || 1);
            walkinCanHold = Boolean(body.can_hold);

            const currentMode = document.getElementById('walkin-type')?.value || 'now';
            setWalkinMode(currentMode);

            const validSet = new Set(walkinAvailableRooms.map(r => Number(r.id)));
            if (options.preserveSelection) {
                walkinModalSelectedIds = walkinModalSelectedIds.filter(id => validSet.has(Number(id)));
            }
            if (options.defaultOneIfEmpty && walkinModalSelectedIds.length === 0 && walkinAvailableRooms.length > 0) {
                walkinModalSelectedIds = [Number(walkinAvailableRooms[0].id)];
            }

            if (availBadge) {
                availBadge.innerText = `Còn ${walkinAvailableRooms.length} phòng trống khả dụng`;
                availBadge.style.background = walkinAvailableRooms.length > 0 ? '#dcfce7' : '#fee2e2';
                availBadge.style.color = walkinAvailableRooms.length > 0 ? '#166534' : '#991b1b';
            }

            renderWalkinRoomSelector();
        })
        .catch(err => {
            if (err.name !== 'AbortError') {
                console.error(err);
                showToast('Lỗi kết nối khi tải danh sách phòng trống.', 'bg-danger');
            }
        });
    }

    function renderWalkinRoomSelector() {
        const typeListEl = document.getElementById('walkin-type-qty-list');
        const chipsEl = document.getElementById('modal-rooms-list');
        const gridEl = document.getElementById('walkin-specific-rooms-grid');
        const selectedSet = new Set(walkinModalSelectedIds.map(Number));

        if (typeListEl) {
            if (walkinAvailableByType.length === 0) {
                typeListEl.innerHTML = `<div style="padding: 12px 14px; border-radius: 10px; background: #fef2f2; color: #991b1b; font-size: 12.5px; font-weight: 500;">Hiện không còn phòng trống nào khả dụng trong khoảng ngày lưu trú này.</div>`;
            } else {
                typeListEl.innerHTML = walkinAvailableByType.map(group => {
                    const selectedInType = group.room_ids.filter(id => selectedSet.has(Number(id))).length;
                    const priceText = new Intl.NumberFormat('vi-VN').format(group.stay_price) + ' đ';
                    return `
                        <div class="wk-type-row">
                            <div class="wk-type-info">
                                <div class="wk-type-head">
                                    <span class="wk-type-name">${escapeWalkinHtml(group.type_name)}</span>
                                    <span class="wk-type-stock">Trống ${group.available_count} phòng</span>
                                </div>
                                <div class="wk-type-meta">
                                    Tối đa ${group.max_guests} khách (${group.max_adults} người lớn, ${group.max_children} trẻ em)/phòng · <strong style="color: #0f172a;">${priceText}</strong>/phòng
                                </div>
                            </div>
                            <div class="wk-stepper">
                                <button type="button" class="wk-step-btn" onclick="adjustWalkinTypeQty(${group.room_type_id}, -1)" ${selectedInType <= 0 ? 'disabled' : ''} aria-label="Giảm số phòng ${escapeWalkinHtml(group.type_name)}">&minus;</button>
                                <input type="number" class="wk-step-input" min="0" max="${group.available_count}" value="${selectedInType}" onchange="setWalkinTypeQty(${group.room_type_id}, this.value)" aria-label="Số lượng ${escapeWalkinHtml(group.type_name)}">
                                <button type="button" class="wk-step-btn" onclick="adjustWalkinTypeQty(${group.room_type_id}, 1)" ${selectedInType >= group.available_count ? 'disabled' : ''} aria-label="Tăng số phòng ${escapeWalkinHtml(group.type_name)}">+</button>
                            </div>
                        </div>
                    `;
                }).join('');
            }
        }

        const selectedRoomObjects = walkinAvailableRooms.filter(r => selectedSet.has(Number(r.id)));
        if (chipsEl) {
            if (selectedRoomObjects.length === 0) {
                chipsEl.innerHTML = `<span style="color: #64748b; font-size: 12.2px;">Chưa chọn phòng nào. Hãy nhập tổng số phòng hoặc chọn số lượng từng hạng phòng ở trên.</span>`;
            } else {
                chipsEl.innerHTML = selectedRoomObjects.map(r => `
                    <span class="wk-room-chip">
                        <span>P.${escapeWalkinHtml(r.room_number)} <span class="wk-room-chip-type">(${escapeWalkinHtml(r.type_name)})</span></span>
                        <button type="button" class="wk-chip-remove" onclick="toggleWalkinRoomId(${r.id})" aria-label="Bỏ chọn phòng ${escapeWalkinHtml(r.room_number)}">&times;</button>
                    </span>
                `).join('');
            }
        }

        if (gridEl) {
            gridEl.innerHTML = walkinAvailableRooms.map(r => {
                const active = selectedSet.has(Number(r.id));
                return `
                    <button type="button" class="wk-room-pill ${active ? 'is-selected' : ''}" onclick="toggleWalkinRoomId(${r.id})">
                        Tầng ${r.floor} · P.${escapeWalkinHtml(r.room_number)}
                    </button>
                `;
            }).join('');
        }

        renderWalkinSummary();
    }

    function adjustWalkinTypeQty(roomTypeId, delta) {
        const group = walkinAvailableByType.find(g => Number(g.room_type_id) === Number(roomTypeId));
        if (!group) return;
        const selectedSet = new Set(walkinModalSelectedIds.map(Number));
        const currentQty = group.room_ids.filter(id => selectedSet.has(Number(id))).length;
        setWalkinTypeQty(roomTypeId, currentQty + delta);
    }

    function setWalkinTypeQty(roomTypeId, rawQty) {
        const group = walkinAvailableByType.find(g => Number(g.room_type_id) === Number(roomTypeId));
        if (!group) return;
        const targetQty = Math.max(0, Math.min(group.available_count, parseInt(rawQty, 10) || 0));
        const typeRoomSet = new Set(group.room_ids.map(Number));

        const otherTypeIds = walkinModalSelectedIds.filter(id => !typeRoomSet.has(Number(id)));
        const existingSameType = walkinModalSelectedIds.filter(id => typeRoomSet.has(Number(id)));

        let nextSameType = existingSameType.slice(0, targetQty);
        if (nextSameType.length < targetQty) {
            const pickedSet = new Set(nextSameType.map(Number));
            for (const candidateId of group.room_ids) {
                if (nextSameType.length >= targetQty) break;
                if (!pickedSet.has(Number(candidateId))) {
                    nextSameType.push(Number(candidateId));
                    pickedSet.add(Number(candidateId));
                }
            }
        }

        walkinModalSelectedIds = [...otherTypeIds, ...nextSameType];
        const adultsInput = document.getElementById('walkin-adults');
        if (adultsInput && (parseInt(adultsInput.value, 10) || 0) < walkinModalSelectedIds.length) {
            adultsInput.value = walkinModalSelectedIds.length;
        }
        renderWalkinRoomSelector();
    }

    function toggleWalkinRoomId(roomId) {
        roomId = Number(roomId);
        const idx = walkinModalSelectedIds.indexOf(roomId);
        if (idx > -1) {
            walkinModalSelectedIds.splice(idx, 1);
        } else {
            walkinModalSelectedIds.push(roomId);
        }
        renderWalkinRoomSelector();
    }

    function toggleWalkinSpecificRoomsBox() {
        const box = document.getElementById('walkin-specific-rooms-box');
        if (!box) return;
        box.style.display = box.style.display === 'none' ? 'block' : 'none';
    }

    function clearWalkinModalRooms() {
        walkinModalSelectedIds = [];
        const quickInput = document.getElementById('walkin-quick-total-rooms');
        if (quickInput) quickInput.value = '';
        renderWalkinRoomSelector();
    }

    function applyQuickTotalWalkinRooms() {
        const quickInput = document.getElementById('walkin-quick-total-rooms');
        const desired = parseInt(quickInput?.value, 10) || 0;
        if (desired <= 0) {
            showToast('Vui lòng nhập số lượng phòng muốn đặt (ví dụ: 10).', 'bg-warning text-dark');
            return;
        }
        if (walkinAvailableRooms.length === 0) {
            showToast('Hiện không còn phòng trống nào khả dụng.', 'bg-danger');
            return;
        }
        if (desired > walkinAvailableRooms.length) {
            showToast(`Khách sạn hiện chỉ còn ${walkinAvailableRooms.length} phòng trống khả dụng (yêu cầu ${desired} phòng).`, 'bg-danger');
            return;
        }

        const existingValid = walkinModalSelectedIds.slice(0, desired);
        const picked = new Set(existingValid.map(Number));
        for (const room of walkinAvailableRooms) {
            if (existingValid.length >= desired) break;
            if (!picked.has(Number(room.id))) {
                existingValid.push(Number(room.id));
                picked.add(Number(room.id));
            }
        }
        walkinModalSelectedIds = existingValid;

        const adultsInput = document.getElementById('walkin-adults');
        if (adultsInput && (parseInt(adultsInput.value, 10) || 0) < desired) {
            adultsInput.value = desired;
        }
        renderWalkinRoomSelector();
    }

    function renderWalkinSummary() {
        const selectedSet = new Set(walkinModalSelectedIds.map(Number));
        const selectedRooms = walkinAvailableRooms.filter(r => selectedSet.has(Number(r.id)));
        const count = selectedRooms.length;
        const adults = Math.max(1, parseInt(document.getElementById('walkin-adults')?.value, 10) || 1);
        const children = Math.max(0, parseInt(document.getElementById('walkin-children')?.value, 10) || 0);

        const maxGuests = selectedRooms.reduce((s, r) => s + r.max_guests, 0);
        const maxAdults = selectedRooms.reduce((s, r) => s + r.max_adults, 0);
        const maxChildren = selectedRooms.reduce((s, r) => s + r.max_children, 0);
        const totalPrice = selectedRooms.reduce((s, r) => s + r.stay_price, 0);

        const roomsEl = document.getElementById('walkin-summary-rooms');
        const capEl = document.getElementById('walkin-summary-capacity');
        const statusEl = document.getElementById('walkin-summary-status');
        const nightsEl = document.getElementById('walkin-summary-nights');
        const priceEl = document.getElementById('walkin-summary-price');
        const submitBtn = document.getElementById('walkin-submit-btn');
        const mode = document.getElementById('walkin-type')?.value || 'now';

        if (roomsEl) roomsEl.innerText = `${count} phòng đã chọn`;
        if (capEl) capEl.innerText = `Sức chứa tối đa: ${maxGuests} khách (${maxAdults} NL, ${maxChildren} TE)`;
        if (nightsEl) nightsEl.innerText = String(walkinNights);
        if (priceEl) priceEl.innerText = new Intl.NumberFormat('vi-VN').format(totalPrice) + ' đ';

        if (statusEl) {
            if (count === 0) {
                statusEl.innerText = 'Chưa chọn phòng';
                statusEl.style.background = '#e2e8f0';
                statusEl.style.color = '#475569';
            } else if (maxGuests >= adults + children && maxAdults >= adults && maxChildren >= children) {
                statusEl.innerText = 'Đủ sức chứa';
                statusEl.style.background = '#dcfce7';
                statusEl.style.color = '#166534';
            } else {
                statusEl.innerText = 'Chưa đủ sức chứa (cần thêm phòng)';
                statusEl.style.background = '#fee2e2';
                statusEl.style.color = '#991b1b';
            }
        }

        if (submitBtn && !isSubmittingWalkin) {
            const actionLabel = mode === 'now' ? 'Xác nhận nhận phòng ngay' : 'Xác nhận giữ phòng';
            submitBtn.innerText = count > 0 ? `${actionLabel} (${count} phòng)` : actionLabel;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const quickInput = document.getElementById('walkin-quick-total-rooms');
        if (quickInput) {
            quickInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    applyQuickTotalWalkinRooms();
                }
            });
        }
    });

    function submitWalkinCheckin() {
        if (!INTERNAL_CAPABILITIES.bp_create_booking || isSubmittingWalkin) return;
        const name = document.getElementById('walkin-name').value.trim();
        const phone = document.getElementById('walkin-phone').value.trim();
        const email = document.getElementById('walkin-email').value.trim();
        const walkinType = document.getElementById('walkin-type').value;
        if (walkinType === 'now' && !INTERNAL_CAPABILITIES.bp_checkin_checkout) return;
        const adults = parseInt(document.getElementById('walkin-adults').value, 10) || 1;
        const children = parseInt(document.getElementById('walkin-children').value, 10) || 0;
        const checkout = document.getElementById('walkin-checkout').value;

        if (walkinModalSelectedIds.length === 0) {
            showToast('Vui lòng chọn ít nhất 1 phòng trống.', 'bg-danger');
            return;
        }
        if (!name || !phone || !checkout) {
            showToast('Vui lòng điền đầy đủ họ tên, số điện thoại người đại diện và ngày trả phòng.', 'bg-danger');
            return;
        }
        if (!/^0[0-9]{9}$/.test(phone)) {
            showToast('Số điện thoại người đại diện phải gồm đúng 10 chữ số và bắt đầu bằng số 0.', 'bg-danger');
            return;
        }

        const selectedSet = new Set(walkinModalSelectedIds.map(Number));
        const selectedRooms = walkinAvailableRooms.filter(r => selectedSet.has(Number(r.id)));
        if (selectedRooms.length > 0) {
            const maxGuests = selectedRooms.reduce((s, r) => s + r.max_guests, 0);
            const maxAdults = selectedRooms.reduce((s, r) => s + r.max_adults, 0);
            const maxChildren = selectedRooms.reduce((s, r) => s + r.max_children, 0);
            if (maxGuests < adults + children || maxAdults < adults || maxChildren < children) {
                showToast(`Số phòng đã chọn (${selectedRooms.length} phòng, tối đa ${maxAdults} NL / ${maxChildren} TE) chưa đủ cho ${adults} người lớn, ${children} trẻ em. Vui lòng chọn thêm phòng.`, 'bg-danger');
                return;
            }
        }

        const submitBtn = document.getElementById('walkin-submit-btn');
        isSubmittingWalkin = true;
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerText = 'Đang xử lý...';
        }

        fetch("{{ route($routePrefix . '.reception.walkin') }}", {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                room_ids: walkinModalSelectedIds,
                customer_name: name,
                customer_phone: phone,
                customer_email: email,
                adult_count: adults,
                child_count: children,
                walkin_type: walkinType,
                check_out: checkout
            })
        })
        .then(response => response.json().then(data => ({ ok: response.ok, data })))
        .then(({ ok, data }) => {
            if (ok && data.success) {
                const modalEl = document.getElementById('walkinCheckinModal');
                const modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();

                showToast(data.message, 'bg-success');
                if (isMultiSelectMode) {
                    const toggle = document.getElementById('multi-select-toggle');
                    if (toggle) toggle.checked = false;
                    toggleMultiSelectMode();
                }
                refreshReceptionBoard({ reselectCurrentRoom: false });
            } else {
                const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                showToast('Lỗi: ' + (firstErr || data?.message || 'Không thể xử lý yêu cầu.'), 'bg-danger');
                if (checkout) {
                    loadAvailableWalkinRooms(checkout, { preserveSelection: true, defaultOneIfEmpty: false });
                }
            }
        })
        .catch(error => {
            console.error(error);
            showToast('Lỗi hệ thống khi thực hiện Check-in.', 'bg-danger');
        })
        .finally(() => {
            isSubmittingWalkin = false;
            if (submitBtn) submitBtn.disabled = false;
            renderWalkinSummary();
        });
    }

    function openCheckoutScopeModal() {
        if (!INTERNAL_CAPABILITIES.bp_checkin_checkout || !INTERNAL_CAPABILITIES.tn_collect_payment) return;
        if (!selectedRoomData) return;
        document.getElementById('checkout-room-label').innerText = 'Phòng ' + selectedRoomData.room_number;
        const modal = new bootstrap.Modal(document.getElementById('checkoutScopeModal'));
        modal.show();
    }

    function submitCheckout(scope) {
        if (!INTERNAL_CAPABILITIES.bp_checkin_checkout || !INTERNAL_CAPABILITIES.tn_collect_payment) return;
        const modalEl = document.getElementById('checkoutScopeModal');
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();

        if (scope === 'room') {
            // Chỉ trả phòng lẻ: Nếu đây là phòng occupied cuối cùng trong booking, bắt buộc phải thanh toán!
            const occupiedCount = parseInt(selectedRoomData.active_booking_occupied_room_count) || 0;
            if (occupiedCount <= 1) {
                openCheckoutPaymentModal();
            } else {
                triggerStatusUpdate('cleaning', 'room');
            }
        } else {
            // Trả toàn bộ booking: Cần chọn phương thức thanh toán nốt số tiền còn lại
            openCheckoutPaymentModal();
        }
    }

    function selectStaffMethod(radio) {
        document.querySelectorAll('.payment-option-staff').forEach(el => {
            el.classList.remove('is-selected');
            el.style.borderColor = '';
            el.style.background  = '';
        });
        const label = radio.closest('.payment-option-staff');
        if (label) {
            label.classList.add('is-selected');
        }
    }

    function openCheckoutPaymentModal() {
        if (!INTERNAL_CAPABILITIES.bp_checkin_checkout || !INTERNAL_CAPABILITIES.tn_collect_payment) return;
        if (!selectedRoomData) return;
        if (parseInt(selectedRoomData.has_active_booking) <= 0) {
            // Không có booking hoạt động, chuyển thẳng sang dọn dẹp
            triggerStatusUpdate('cleaning', 'room');
            return;
        }

        const baseTotal = Number(selectedRoomData.active_total_price || 0);
        const paid = Number(selectedRoomData.active_paid_amount || 0);

        const now = new Date();
        const scheduledCheckoutAt = selectedRoomData.active_scheduled_checkout_at
            ? new Date(selectedRoomData.active_scheduled_checkout_at)
            : selectedRoomData.active_check_out
                ? new Date('' + selectedRoomData.active_check_out + 'T12:00:00+07:00')
                : null;
        const lateDeadline = scheduledCheckoutAt
            ? new Date(scheduledCheckoutAt.getTime() + 60 * 60 * 1000)
            : null;
        const nightRate = Number(selectedRoomData.active_room_price_per_night || 0);
        const lateFee = lateDeadline && now > lateDeadline && nightRate > 0
            ? Math.round(nightRate * 0.5)
            : 0;
        currentLateFee = lateFee;

        const remaining = (baseTotal - paid) + lateFee;

        const lateFeeRow = document.getElementById('mo-late-fee-row');
        document.getElementById('late-fee-waiver').hidden = lateFee <= 0;
        if (lateFee > 0) {
            lateFeeRow.hidden = false;
            document.getElementById('mo-late-fee').innerText = new Intl.NumberFormat('vi-VN').format(lateFee) + ' đ';
        } else {
            lateFeeRow.hidden = true;
        }

        document.getElementById('mo-customer').innerText = selectedRoomData.customer_name || '---';
        document.getElementById('mo-room').innerText = 'Phòng ' + selectedRoomData.room_number;
        document.getElementById('mo-checkin').innerText = formatCheckinVi(selectedRoomData.active_check_in);
        document.getElementById('mo-checkout').innerText = formatCheckoutVi(selectedRoomData.active_check_out, selectedRoomData.active_scheduled_checkout_at);
        
        document.getElementById('mo-total').innerText = new Intl.NumberFormat('vi-VN').format(baseTotal) + ' đ';
        document.getElementById('mo-paid').innerText = new Intl.NumberFormat('vi-VN').format(paid) + ' đ';
        document.getElementById('mo-remaining').innerText = new Intl.NumberFormat('vi-VN').format(remaining) + ' đ';
        document.getElementById('waive-late-fee').checked = false;

        // Reset payment options
        document.querySelectorAll('input[name="staff_payment_method"]').forEach(el => el.checked = false);
        document.querySelectorAll('.payment-option-staff').forEach(el => {
            el.classList.remove('is-selected');
            el.style.borderColor = '';
            el.style.background  = '';
        });

        // Show checkout payment modal
        const modal = new bootstrap.Modal(document.getElementById('checkoutPaymentModal'));
        modal.show();
    }

    function submitCheckoutPayment() {
        if (!INTERNAL_CAPABILITIES.bp_checkin_checkout || !INTERNAL_CAPABILITIES.tn_collect_payment) return;
        if (!selectedRoomData) return;
        const bookingId = selectedRoomData.active_booking_id;
        if (!bookingId) return;

        const selectedRadio = document.querySelector('input[name="staff_payment_method"]:checked');
        if (!selectedRadio) {
            showToast('Vui lòng chọn phương thức thanh toán.', 'bg-warning text-dark');
            return;
        }

        const paymentMethod = selectedRadio.value;

        // Hide checkout payment modal
        const modalEl = document.getElementById('checkoutPaymentModal');
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();

        const checkoutPaymentUrl = @json(route($routePrefix . '.bookings.checkout-payment', ['id' => '__BOOKING__']))
            .replace('__BOOKING__', encodeURIComponent(bookingId));
        fetch(checkoutPaymentUrl, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            body: JSON.stringify({
                payment_method: paymentMethod,
                waive_late_fee: document.getElementById('waive-late-fee').checked,
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }
                showToast(data.message, 'bg-success');
                refreshReceptionBoard();
            } else {
                showToast('Lỗi: ' + data.message, 'bg-danger');
            }
        })
        .catch(error => {
            console.error(error);
            showToast('Lỗi hệ thống khi thực hiện trả phòng & thanh toán.', 'bg-danger');
        });
    }

    function triggerStatusUpdate(newStatus, checkoutScope = null) {
        if (!selectedRoomId) return;

        const currentStatus = selectedRoomData ? (selectedRoomData.ui_status || selectedRoomData.status) : '';
        const isCheckout = newStatus === 'available'
            && (isOccupiedStatus(currentStatus) || parseInt(selectedRoomData?.has_active_booking) > 0);
        const isPartialCheckout = newStatus === 'cleaning' && checkoutScope === 'room';
        if (newStatus === 'occupied' && !INTERNAL_CAPABILITIES.bp_checkin_checkout) return;
        if (newStatus === 'cleaning' && !isPartialCheckout && !INTERNAL_CAPABILITIES.bp_clean_status) return;
        if (isPartialCheckout
            && (!INTERNAL_CAPABILITIES.bp_checkin_checkout || !INTERNAL_CAPABILITIES.tn_collect_payment)) return;
        if (newStatus === 'available' && isCheckout
            && (!INTERNAL_CAPABILITIES.bp_checkin_checkout || !INTERNAL_CAPABILITIES.tn_collect_payment)) return;
        if (newStatus === 'available' && !isCheckout && !INTERNAL_CAPABILITIES.bp_clean_status) return;
        if (newStatus === 'available' && (isOccupiedStatus(currentStatus) || parseInt(selectedRoomData?.has_active_booking) > 0) && checkoutScope === null) {
            const roomCount = parseInt(selectedRoomData.active_booking_room_count) || 0;
            if (roomCount > 1) {
                openCheckoutScopeModal();
            } else {
                openCheckoutPaymentModal();
            }
            return;
        }

        const optimisticCard = document.getElementById(`room-card-${selectedRoomId}`);
        const optimisticSnapshot = optimisticCard ? {
            status: optimisticCard.dataset.status,
            className: optimisticCard.className,
            label: optimisticCard.querySelector('.room-status-text')?.textContent
        } : null;
        const labels = { available: 'Đang trống', occupied: 'Đang lưu trú', cleaning: 'Đang dọn dẹp', maintenance: 'Bảo trì', booked: 'Đã đặt', overdue: 'Quá giờ trả' };
        if (optimisticCard) {
            optimisticCard.className = optimisticCard.className.replace(/status-(available|occupied|cleaning|maintenance|overdue|booked)/, `status-${newStatus}`);
            optimisticCard.dataset.status = newStatus;
            const label = optimisticCard.querySelector('.room-status-text');
            if (label) label.textContent = labels[newStatus] || newStatus;
            optimisticCard.classList.add('is-syncing');
        }
        const rollbackOptimisticCard = () => {
            if (!optimisticCard || !optimisticSnapshot) return;
            optimisticCard.className = optimisticSnapshot.className;
            optimisticCard.dataset.status = optimisticSnapshot.status;
            const label = optimisticCard.querySelector('.room-status-text');
            if (label) label.textContent = optimisticSnapshot.label;
        };

        fetch("{{ route($routePrefix . '.reception.update-status') }}", {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            body: JSON.stringify({
                room_id: selectedRoomId,
                status: newStatus,
                checkout_scope: checkoutScope
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const prebookModalEl = document.getElementById('prebookCheckinModal');
                if (prebookModalEl) {
                    const prebookModal = bootstrap.Modal.getInstance(prebookModalEl);
                    if (prebookModal) prebookModal.hide();
                }

                showToast(data.message, 'bg-success');
                refreshReceptionBoard();
            } else {
                rollbackOptimisticCard();
                showToast('Lỗi: ' + data.message, 'bg-danger');
            }
        })
        .catch(error => {
            rollbackOptimisticCard();
            console.error(error);
            showToast('Lỗi hệ thống khi cập nhật trạng thái phòng.', 'bg-danger');
        });
    }

    // Toast thông báo booking huỷ cần xử lý
    @if(($pendingRefunds ?? 0) > 0)
    document.addEventListener('DOMContentLoaded', function () {
        setTimeout(function () {
            showToast(
                '🔴 Có {{ $pendingRefunds }} booking huỷ cần xử lý hoàn tiền!',
                'bg-danger'
            );
        }, 800);
    });
    @endif

    function showToast(message, typeOrClass = 'bg-success') {
        const value = String(typeOrClass);
        const type = /danger|error/.test(value) ? 'error' : /warning/.test(value) ? 'warning' : 'success';
        window.royalToast(message, type);
    }

    function filterRooms() {
        const searchVal = document.getElementById('search-input').value.toLowerCase().trim().replace(/^#/, '');
        const floorVal = document.getElementById('filter-floor').value;
        const typeVal = document.getElementById('filter-type').value;
        const guestsVal = document.getElementById('filter-guests').value;
        const statusVal = document.getElementById('filter-status').value;

        document.querySelectorAll('[data-floor-tab]').forEach(tab => {
            tab.classList.toggle('is-active', tab.dataset.floorTab === floorVal);
            tab.setAttribute('aria-pressed', String(tab.dataset.floorTab === floorVal));
        });
        document.querySelectorAll('.legend-badge').forEach(tab => {
            const active = tab.dataset.statusVal === statusVal;
            tab.classList.toggle('active-filter', active);
            tab.setAttribute('aria-pressed', String(active));
        });
        
        document.querySelectorAll('.room-card-wrapper').forEach(wrapper => {
            const card = wrapper.querySelector('.room-card');
            const floor = card.getAttribute('data-floor');
            const type = card.getAttribute('data-type');
            const guests = parseInt(card.getAttribute('data-guests'));
            const status = card.getAttribute('data-status');
            const search = card.getAttribute('data-search');
            
            let match = true;
            
            if (searchVal && !search.includes(searchVal)) match = false;
            if (floorVal !== 'Tất cả' && floor !== floorVal) match = false;
            if (typeVal !== 'Tất cả' && type !== typeVal) match = false;
            
            if (guestsVal !== 'Tất cả') {
                if (guestsVal === '5+') {
                    if (guests < 5) match = false;
                } else {
                    if (guests !== parseInt(guestsVal)) match = false;
                }
            }
            
            if (statusVal !== 'Tất cả' && status !== statusVal) match = false;
            
            wrapper.style.display = match ? 'block' : 'none';
        });
        
        let visibleCount = 0;
        document.querySelectorAll('.floor-section').forEach(section => {
            const visibleRooms = Array.from(section.querySelectorAll('.room-card-wrapper')).filter(el => el.style.display !== 'none');
            visibleCount += visibleRooms.length;
            const counter = section.querySelector('.floor-counter');
            if (counter) counter.textContent = `${visibleRooms.length} phòng`;
            section.style.display = visibleRooms.length === 0 ? 'none' : 'block';
        });
        const empty = document.getElementById('room-filter-empty');
        if (empty) empty.hidden = visibleCount > 0;

        const params = new URLSearchParams();
        if (searchVal) params.set('q', searchVal);
        if (floorVal !== 'Tất cả') params.set('floor', floorVal);
        if (typeVal !== 'Tất cả') params.set('type', typeVal);
        if (guestsVal !== 'Tất cả') params.set('guests', guestsVal);
        if (statusVal !== 'Tất cả') params.set('status', statusVal);
        history.replaceState({ roomFilters: true }, '', `${location.pathname}${params.size ? '?' + params : ''}${location.hash}`);
    }

    function selectFloorTab(button) {
        const floorFilter = document.getElementById('filter-floor');
        if (!floorFilter) return;
        floorFilter.value = button.dataset.floorTab;
        filterRooms();
    }

    function debounceFilterRooms() {
        clearTimeout(filterDebounceTimer);
        filterDebounceTimer = setTimeout(filterRooms, 180);
    }

    function restoreFiltersFromUrl() {
        const params = new URLSearchParams(location.search);
        const values = {
            'search-input': params.get('q') || params.get('search') || '',
            'filter-floor': params.get('floor') || 'Tất cả',
            'filter-type': params.get('type') || 'Tất cả',
            'filter-guests': params.get('guests') || 'Tất cả',
            'filter-status': params.get('status') || 'Tất cả'
        };
        Object.entries(values).forEach(([id, value]) => {
            const field = document.getElementById(id);
            if (field && (id === 'search-input' || [...(field.options || [])].some(option => option.value === value))) field.value = value;
        });
        filterRooms();
    }

    function focusRoomFromHash() {
        const hash = decodeURIComponent(location.hash || '');
        if (!hash.startsWith('#room-card-')) return;
        const card = document.querySelector(hash);
        if (!card) return;
        const wrapper = card.closest('.room-card-wrapper');
        if (wrapper) wrapper.style.display = 'block';
        card.scrollIntoView({ block: 'center', behavior: 'smooth' });
        card.focus({ preventScroll: true });
    }

    function toggleLegendFilter(element) {
        document.getElementById('filter-status').value = element.dataset.statusVal;
        filterRooms();
    }

    function resetFilters() {
        document.getElementById('search-input').value = '';
        document.getElementById('filter-floor').value = 'Tất cả';
        document.getElementById('filter-type').value = 'Tất cả';
        document.getElementById('filter-guests').value = 'Tất cả';
        document.getElementById('filter-status').value = 'Tất cả';
        
        filterRooms();
    }

    window.addEventListener('DOMContentLoaded', () => {
        restoreFiltersFromUrl();
        focusRoomFromHash();
        const syncRoomBoardWhenSafe = () => {
            const activeField = document.activeElement?.matches('input, select, textarea, [contenteditable="true"]');
            if (document.hidden || isMultiSelectMode || activeField || document.querySelector('.modal.show')) return;
            refreshReceptionBoard();
        };
        window.setInterval(syncRoomBoardWhenSafe, 15000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) syncRoomBoardWhenSafe();
        });
        document.getElementById('qr-image-input')?.addEventListener('change', event => {
            const file = event.target.files?.[0];
            if (file) scanQrImage(file);
        });
        document.getElementById('qrScannerModal')?.addEventListener('hidden.bs.modal', stopQRScanner);
    });
    window.addEventListener('popstate', restoreFiltersFromUrl);

    let html5QrCode = null;
    let qrCameras = [];
    let antiGlareEnabled = false;
    let antiGlareRange = null;
    let defaultExposure = 0;

    function createQrScannerInstance() {
        const opts = {
            experimentalFeatures: { useBarCodeDetectorIfSupported: true },
        };
        if (window.Html5QrcodeSupportedFormats?.QR_CODE !== undefined) {
            opts.formatsToSupport = [window.Html5QrcodeSupportedFormats.QR_CODE];
        }
        return new Html5Qrcode("qr-reader", opts);
    }

    function qrScanConfig(cameraSource) {
        const isDeviceId = typeof cameraSource === 'string';
        const config = {
            fps: 15,
            qrbox: (width, height) => {
                const minEdge = Math.min(width, height);
                const size = Math.max(180, Math.floor(minEdge * 0.78));
                return { width: size, height: size };
            },
            aspectRatio: 1.0,
        };
        if (isDeviceId) {
            config.videoConstraints = {
                deviceId: { exact: cameraSource },
                width: { ideal: 1280 },
                height: { ideal: 720 },
            };
        }
        return config;
    }

    async function populateCameraDropdown(activeDeviceId = '') {
        try {
            const devices = await Html5Qrcode.getCameras();
            if (!devices || devices.length === 0) return;
            qrCameras = devices;
            const selectEl = document.getElementById('qr-camera-select');
            if (!selectEl) return;
            selectEl.innerHTML = '';
            devices.forEach((device, index) => {
                const option = document.createElement('option');
                option.value = device.id;
                option.text = device.label || `Camera ${index + 1}`;
                selectEl.appendChild(option);
            });
            if (activeDeviceId && devices.some(d => d.id === activeDeviceId)) {
                selectEl.value = activeDeviceId;
            }
        } catch (err) {
            // Keep camera running even if device enumeration is restricted
        }
    }

    function openQRScannerModal() {
        if (!INTERNAL_CAPABILITIES.bp_checkin_checkout) return;
        const modal = new bootstrap.Modal(document.getElementById('qrScannerModal'));
        modal.show();

        setQrScanError('');
        setQrScanStatus('Đang mở camera...');
        const imageInput = document.getElementById('qr-image-input');
        if (imageInput) imageInput.value = '';
        resetAntiGlareControl();

        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            const selectEl = document.getElementById('qr-camera-select');
            if (selectEl) selectEl.innerHTML = '<option value="">Camera yêu cầu kết nối HTTPS</option>';
            setQrScanStatus('Trình duyệt yêu cầu kết nối HTTPS để mở camera. Bạn có thể chọn ảnh QR đã lưu.');
            setQrScanError('Đang truy cập qua HTTP không bảo mật nên trình duyệt chặn camera. Hãy mở bản HTTPS hoặc tải ảnh QR.');
            return;
        }

        // Start directly with facingMode: environment (works reliably on iOS Safari, Android Chrome, and laptops)
        startScanning({ facingMode: 'environment' });
    }

    async function startScanning(cameraSource) {
        await stopQRScanner();
        initScanner(cameraSource);
    }

    function initScanner(cameraSource) {
        html5QrCode = createQrScannerInstance();
        const isConstraintObj = typeof cameraSource === 'object' && cameraSource !== null;
        const sourceArg = isConstraintObj
            ? cameraSource
            : cameraSource;

        html5QrCode.start(
            sourceArg,
            qrScanConfig(cameraSource),
            handleDecodedQr,
            () => {
                // Ignore silent scanning noise
            }
        ).then(async () => {
            await configureCameraForQr();
            const activeId = html5QrCode.getRunningTrackSettings?.()?.deviceId || (typeof cameraSource === 'string' ? cameraSource : '');
            await populateCameraDropdown(activeId);
        }).catch(async (err) => {
            // Fallback from rear-camera constraint to any available camera (e.g. desktop webcam)
            if (isConstraintObj && cameraSource.facingMode === 'environment') {
                try {
                    const devices = await Html5Qrcode.getCameras();
                    if (devices && devices.length > 0) {
                        qrCameras = devices;
                        const preferred = devices.find(d => /(back|rear|environment|sau)/i.test(d.label)) || devices[0];
                        await populateCameraDropdown(preferred.id);
                        initScanner(preferred.id);
                        return;
                    }
                } catch (_) {
                    // Fall through to permission error below
                }
            }
            const selectEl = document.getElementById('qr-camera-select');
            if (selectEl) selectEl.innerHTML = '<option value="">Không có quyền truy cập camera</option>';
            setQrScanError('Không thể khởi động camera. Hãy cấp quyền camera cho trình duyệt hoặc tải ảnh QR lên.');
            setQrScanStatus('Camera chưa sẵn sàng. Bạn có thể dùng ảnh QR đã lưu.');
            console.error(err);
        });
    }

    function changeCamera(cameraId) {
        if (cameraId) {
            resetAntiGlareControl();
            startScanning(cameraId);
        }
    }

    async function stopQRScanner() {
        if (html5QrCode && html5QrCode.isScanning) {
            try {
                await html5QrCode.stop();
            } catch (err) {
                console.error(err);
            }
        }
    }

    function closeQRScanner() {
        stopQRScanner();
    }

    async function configureCameraForQr() {
        setQrScanStatus('Căn mã QR vào khung màu xanh.');
        setQrScanError('');

        try {
            const capabilities = html5QrCode.getRunningTrackCapabilities();
            const settings = html5QrCode.getRunningTrackSettings();
            const advanced = [];
            if (Array.isArray(capabilities.focusMode) && capabilities.focusMode.includes('continuous')) {
                advanced.push({ focusMode: 'continuous' });
            }
            if (advanced.length > 0) {
                await html5QrCode.applyVideoConstraints({ advanced });
            }

            const exposure = capabilities.exposureCompensation;
            if (exposure && Number.isFinite(exposure.min) && Number.isFinite(exposure.max) && exposure.min < 0) {
                antiGlareRange = exposure;
                defaultExposure = Number.isFinite(settings.exposureCompensation) ? settings.exposureCompensation : 0;
                document.getElementById('qr-anti-glare-btn').hidden = false;
            }
        } catch (error) {
            resetAntiGlareControl();
        }
    }

    async function toggleAntiGlare() {
        if (!html5QrCode?.isScanning || !antiGlareRange) return;

        const button = document.getElementById('qr-anti-glare-btn');
        const nextEnabled = !antiGlareEnabled;
        const step = antiGlareRange.step || 0.1;
        const desired = nextEnabled ? -0.7 : defaultExposure;
        const clamped = Math.max(antiGlareRange.min, Math.min(antiGlareRange.max, desired));
        const exposureValue = antiGlareRange.min
            + Math.round((clamped - antiGlareRange.min) / step) * step;

        try {
            await html5QrCode.applyVideoConstraints({ advanced: [{ exposureCompensation: exposureValue }] });
            antiGlareEnabled = nextEnabled;
            button.setAttribute('aria-pressed', nextEnabled ? 'true' : 'false');
            button.querySelector('span').textContent = nextEnabled ? 'Đang giảm chói' : 'Giảm chói';
            setQrScanStatus(nextEnabled
                ? 'Đã giảm phơi sáng camera. Tiếp tục giữ QR trong khung.'
                : 'Đã trả camera về độ sáng ban đầu.');
        } catch (error) {
            setQrScanError('Camera này không hỗ trợ giảm chói. Hãy nghiêng mã QR hoặc dùng ảnh QR.');
        }
    }

    function resetAntiGlareControl() {
        antiGlareEnabled = false;
        antiGlareRange = null;
        defaultExposure = 0;
        const button = document.getElementById('qr-anti-glare-btn');
        if (!button) return;
        button.hidden = true;
        button.setAttribute('aria-pressed', 'false');
        button.querySelector('span').textContent = 'Giảm chói';
    }

    async function scanQrImage(file) {
        if (!file.type.startsWith('image/') || file.size > 10 * 1024 * 1024) {
            setQrScanError('Ảnh QR phải là tệp PNG, JPG hoặc WebP không quá 10 MB.');
            return;
        }

        setQrScanError('');
        setQrScanStatus('Đang đọc mã từ ảnh...');
        await stopQRScanner();

        try {
            if (!html5QrCode) html5QrCode = new Html5Qrcode('qr-reader');
            const decodedText = await html5QrCode.scanFile(file, true);
            await handleDecodedQr(decodedText);
        } catch (error) {
            setQrScanError('Không tìm thấy QR hợp lệ trong ảnh. Hãy chọn ảnh rõ, không bị cắt mép.');
            setQrScanStatus('Chưa đọc được mã QR.');
            const selectedCamera = document.getElementById('qr-camera-select')?.value;
            if (selectedCamera) startScanning(selectedCamera);
        } finally {
            const input = document.getElementById('qr-image-input');
            if (input) input.value = '';
        }
    }

    async function handleDecodedQr(decodedText) {
        if (navigator.vibrate) navigator.vibrate(100);
        await stopQRScanner();
        const modalEl = document.getElementById('qrScannerModal');
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) modalInstance.hide();
        processScannedText(decodedText);
    }

    function setQrScanStatus(message) {
        const status = document.getElementById('qr-scan-status');
        if (status) status.textContent = message;
    }

    function setQrScanError(message) {
        const error = document.getElementById('qr-scan-error');
        if (!error) return;
        error.textContent = message;
        error.style.display = message ? 'block' : 'none';
    }

    function processScannedText(text) {
        const normalizedText = String(text || '').trim();
        if (!/^(ROYAL|POSH|ROSA)-CHECKIN:/.test(normalizedText)) {
            showToast('Mã QR không đúng định dạng nhận phòng Royal.', 'bg-danger');
            return;
        }
        
        fetch(`{{ route($routePrefix . '.reception.booking-by-scan') }}?payload=${encodeURIComponent(normalizedText)}`)
        .then(response => {
            if (!response.ok) {
                return response.json().then(err => { throw new Error(err.message || 'Lỗi liên kết dữ liệu'); });
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                showQRResult(data.booking, data.rooms, data.checkin_token);
            } else {
                showToast(data.message || 'Không tìm thấy thông tin đặt phòng.', 'bg-danger');
            }
        })
        .catch(error => {
            showToast(error.message || 'Không tìm thấy thông tin đặt phòng.', 'bg-danger');
        });
    }

    async function lookupManualBookingId() {
        const inputEl = document.getElementById('manual-booking-id');
        const rawVal = String(inputEl?.value || '').trim().replace(/^#/, '').trim();
        if (!/^\d+$/.test(rawVal) || Number(rawVal) <= 0) {
            setQrScanError('Vui lòng nhập ID đặt phòng hợp lệ (ví dụ: 71).');
            inputEl?.focus();
            return;
        }

        setQrScanError('');
        await stopQRScanner();
        const modalEl = document.getElementById('qrScannerModal');
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) modalInstance.hide();
        if (inputEl) inputEl.value = '';

        fetch(`{{ route($routePrefix . '.reception.booking-by-scan') }}?booking_id=${encodeURIComponent(rawVal)}`)
            .then(response => {
                if (!response.ok) {
                    return response.json().then(err => { throw new Error(err.message || 'Không tìm thấy đơn đặt phòng'); });
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    showQRResult(data.booking, data.rooms, data.checkin_token || null);
                } else {
                    showToast(data.message || 'Không tìm thấy thông tin đặt phòng.', 'bg-danger');
                }
            })
            .catch(error => {
                showToast(error.message || 'Không tìm thấy thông tin đặt phòng.', 'bg-danger');
            });
    }

    function showQRResult(booking, rooms, checkinToken) {
        const modalTitleEl = document.getElementById('qrResultModalLabel');
        if (modalTitleEl) {
            modalTitleEl.innerText = `Thông tin đơn đặt phòng #${booking.id}`;
        }
        document.getElementById('qr-guest-name').innerText = booking.customer_name;
        document.getElementById('qr-guest-phone').innerText = booking.customer_phone;
        document.getElementById('qr-guest-email').innerText = booking.customer_email || '---';

        const checkinDate = String(booking.check_in || '').slice(0, 10);
        const checkoutDate = String(booking.check_out || '').slice(0, 10);
        const formatCivilDate = value => {
            const [year, month, day] = value.split('-');
            return year && month && day ? `${day}/${month}/${year}` : 'Không xác định';
        };
        document.getElementById('qr-checkin-date').innerText = formatCivilDate(checkinDate);
        document.getElementById('qr-checkout-date').innerText = formatCivilDate(checkoutDate);
        
        document.getElementById('qr-guest-counts').innerText = `${booking.adult_count} Người lớn` + (booking.child_count > 0 ? `, ${booking.child_count} Trẻ em` : '');
        document.getElementById('qr-total-price').innerText = new Intl.NumberFormat('vi-VN').format(booking.total_price) + ' đ';
        
        const roomListContainer = document.getElementById('qr-room-list');
        roomListContainer.innerHTML = '';
        rooms.forEach(r => {
            const span = document.createElement('span');
            let statusBadge = '';
            if (r.room_status === 'available') {
                statusBadge = '<span class="badge bg-success ms-1" style="font-size:0.7rem;">Trống</span>';
            } else if (r.room_status === 'occupied') {
                statusBadge = '<span class="badge bg-primary ms-1" style="font-size:0.7rem;">Đang ở</span>';
            } else if (r.room_status === 'cleaning') {
                statusBadge = '<span class="badge bg-warning text-dark ms-1" style="font-size:0.7rem;">Đang dọn</span>';
            }
            
            span.className = 'badge bg-light text-dark border p-2 d-flex align-items-center';
            span.style.fontSize = '0.9rem';
            span.innerHTML = `<i class="fa-solid fa-door-closed me-1 text-primary"></i> Phòng ${r.room_number} ${statusBadge}`;
            roomListContainer.appendChild(span);
        });
        
        const todayParts = Object.fromEntries(new Intl.DateTimeFormat('en', {
            timeZone: 'Asia/Ho_Chi_Minh',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
        }).formatToParts(new Date()).filter(part => part.type !== 'literal').map(part => [part.type, part.value]));
        const todayStr = `${todayParts.year}-${todayParts.month}-${todayParts.day}`;
        const isToday = checkinDate === todayStr;
        
        const alertContainer = document.getElementById('qr-status-alert');
        const btnAction = document.getElementById('btn-qr-action');
        
        btnAction.style.display = 'none';
        btnAction.onclick = null;
        alertContainer.style.display = 'flex';
        alertContainer.className = 'alert mt-4 mb-0 py-3 d-flex align-items-center gap-3';
        
        if (booking.status === 'confirmed') {
            if (isToday) {
                alertContainer.classList.add('alert-info');
                alertContainer.innerHTML = `<i class="fa-solid fa-circle-info fs-4 text-info"></i><div>Đơn đặt phòng hợp lệ. Có thể tiến hành nhận phòng nhanh cho toàn bộ ${rooms.length} phòng hôm nay.</div>`;
                btnAction.style.display = 'block';
                btnAction.onclick = () => performQuickCheckin(checkinToken, booking.id);
            } else {
                alertContainer.classList.add('alert-warning');
                alertContainer.innerHTML = `<i class="fa-solid fa-triangle-exclamation fs-4 text-warning"></i><div>Cảnh báo: Ngày nhận phòng là ${formatCivilDate(checkinDate)} (không phải hôm nay).</div>`;
            }
        } else if (booking.status === 'cancelled' || booking.status === 'rejected') {
            alertContainer.classList.add('alert-danger');
            alertContainer.innerHTML = `<i class="fa-solid fa-ban fs-4 text-danger"></i><div><strong>Đơn đặt phòng này đã bị hủy</strong> · Không thể làm thủ tục nhận phòng.</div>`;
        } else if (booking.status === 'pending') {
            alertContainer.classList.add('alert-warning');
            alertContainer.innerHTML = `<i class="fa-solid fa-hourglass-half fs-4 text-warning"></i><div>Đơn đặt phòng đang chờ thanh toán tiền cọc · Chưa đủ điều kiện nhận phòng.</div>`;
        } else if (booking.status === 'checked_in') {
            alertContainer.classList.add('alert-success');
            alertContainer.innerHTML = `<i class="fa-solid fa-circle-check fs-4 text-success"></i><div>Đơn đặt phòng này đã được nhận phòng trước đó.</div>`;
        } else if (booking.status === 'completed' || booking.status === 'checked_out') {
            alertContainer.classList.add('alert-secondary');
            alertContainer.innerHTML = `<i class="fa-solid fa-circle-minus fs-4 text-secondary"></i><div>Đơn đặt phòng này đã hoàn tất thanh toán và trả phòng.</div>`;
        }
        
        const resultModal = new bootstrap.Modal(document.getElementById('qrResultModal'));
        resultModal.show();
    }

    async function performQuickCheckin(checkinToken, bookingId = null) {
        if (!await window.confirmOperation('Xác nhận nhận phòng nhanh cho tất cả các phòng thuộc đơn đặt này?')) return;
        
        fetch("{{ route($routePrefix . '.reception.quick-checkin') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            body: JSON.stringify({ token: checkinToken || '', booking_id: bookingId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'bg-success');
                const modalEl = document.getElementById('qrResultModal');
                const modalInstance = bootstrap.Modal.getInstance(modalEl);
                if (modalInstance) modalInstance.hide();
                refreshReceptionBoard({ reselectCurrentRoom: false });
            } else {
                showToast(data.message || 'Lỗi nhận phòng nhanh.', 'bg-danger');
            }
        })
        .catch(error => {
            console.error(error);
            showToast('Lỗi hệ thống khi nhận phòng.', 'bg-danger');
        });
        }

    function toggleWaiveLateFee() {
        const waived = document.getElementById('waive-late-fee').checked;
        const baseTotal = Number(selectedRoomData.active_total_price || 0);
        const paid = Number(selectedRoomData.active_paid_amount || 0);
        const fee = waived ? 0 : currentLateFee;

        const lateFeeRow = document.getElementById('mo-late-fee-row');
        if (fee > 0) {
            lateFeeRow.hidden = false;
            document.getElementById('mo-late-fee').innerText = new Intl.NumberFormat('vi-VN').format(fee) + ' đ';
        } else {
            lateFeeRow.hidden = true;
        }
        document.getElementById('mo-remaining').innerText =
            new Intl.NumberFormat('vi-VN').format((baseTotal - paid) + fee) + ' đ';
    }

</script>
<script src="{{ asset('js/face-guest-manager.js') }}?v={{ filemtime(public_path('js/face-guest-manager.js')) }}" defer></script>
@endsection
