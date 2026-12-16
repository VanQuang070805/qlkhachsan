@php
    $topbarUserId = session('staff_user_id') ?: session('admin_user_id') ?: session('auth_user_id');
    $topbarUser = $topbarUserId ? \App\Models\User::find($topbarUserId) : auth()->user();
    $topbarCanViewSchedule = $topbarUser?->hasInternalPermission('bp_view_schedule') ?? false;
    $topbarIsAdmin = $topbarUser?->isAdmin() ?? false;
    $topbarRoutePrefix = $topbarIsAdmin && (
        request()->is('admin*')
        || in_array((int) request()->getPort(), [18082, 10802], true)
        || strtolower((string) (request()->header('X-Portal-Context') ?: config('services.portal.context', ''))) === 'admin'
        || str_contains(strtolower(request()->getHost()), 'admin')
        || $topbarIsAdmin
    ) ? 'admin' : 'staff';
@endphp
<style>
.internal-notifications {
    position: relative;
}
.internal-notifications .notification-trigger {
    position: relative;
    width: 38px;
    height: 38px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #ffffff;
    color: #334155;
    cursor: pointer;
    transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}
.internal-notifications .notification-trigger:hover,
.internal-notifications .notification-trigger[aria-expanded="true"] {
    background: #f8fafc;
    border-color: #cbd5e1;
    color: #0f172a;
}
.internal-notifications .notification-trigger i {
    font-size: 16px;
}
.internal-notifications .notification-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    min-width: 19px;
    height: 19px;
    padding: 0 5px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 2px solid #ffffff;
    border-radius: 999px;
    background: #dc2626;
    color: #ffffff;
    font-size: 10px;
    font-weight: 700;
    line-height: 1;
    font-variant-numeric: tabular-nums;
}
.internal-notifications .notification-panel {
    position: absolute;
    z-index: 120;
    top: 46px;
    right: 0;
    width: min(410px, calc(100vw - 24px));
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    background: #ffffff;
    box-shadow: 0 18px 42px rgba(15, 23, 42, 0.12);
    overflow: hidden;
}
.internal-notifications .notification-panel[hidden] {
    display: none !important;
}
.internal-notifications .notification-panel > header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 15px 18px;
    background: #ffffff;
    border-bottom: 1px solid #edf2f7;
}
.internal-notifications .notification-panel > header div {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
}
.internal-notifications .notification-panel > header strong {
    font-size: 0.94rem;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.3;
}
.internal-notifications .notification-panel > header span {
    font-size: 0.76rem;
    color: #64748b;
    line-height: 1.35;
}
.internal-notifications .notification-panel > header button {
    width: 32px;
    height: 32px;
    flex: 0 0 auto;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    background: #ffffff;
    color: #475569;
    cursor: pointer;
    transition: background-color 0.15s ease, color 0.15s ease;
}
.internal-notifications .notification-panel > header button:hover {
    background: #f1f5f9;
    color: #0f172a;
}
.internal-notifications .notification-list {
    max-height: min(420px, 62vh);
    overflow-y: auto;
    overscroll-behavior: contain;
    background: #ffffff;
}
.internal-notifications .notification-item {
    display: grid;
    grid-template-columns: 38px minmax(0, 1fr);
    gap: 12px;
    align-items: flex-start;
    padding: 13px 18px;
    border-bottom: 1px solid #f1f5f9;
    color: #0f172a;
    text-decoration: none;
    transition: background-color 0.14s ease;
}
.internal-notifications .notification-item:last-child {
    border-bottom: none;
}
.internal-notifications .notification-item:hover {
    background: #f8fafc;
}
.internal-notifications .notification-item > i {
    width: 38px;
    height: 38px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    font-size: 16px;
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #dbeafe;
}
.internal-notifications .notification-item.is-cleaning > i {
    background: #fffbeb;
    color: #b45309;
    border-color: #fde68a;
}
.internal-notifications .notification-item > span {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 3px;
}
.internal-notifications .notification-item strong {
    font-size: 0.84rem;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.35;
}
.internal-notifications .notification-item span span {
    font-size: 0.78rem;
    color: #475569;
    line-height: 1.45;
    overflow-wrap: anywhere;
}
.internal-notifications .notification-item small {
    font-size: 0.72rem;
    color: #94a3b8;
    font-weight: 500;
    font-variant-numeric: tabular-nums;
    margin-top: 2px;
}
.internal-notifications .notification-empty {
    padding: 36px 20px;
    color: #64748b;
    font-size: 0.84rem;
    text-align: center;
}
.internal-notifications .notification-panel > footer {
    padding: 12px 18px;
    background: #f8fafc;
    border-top: 1px solid #edf2f7;
}
.internal-notifications .notification-panel > footer a {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 36px;
    border-radius: 9px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #0f172a;
    font-size: 0.8rem;
    font-weight: 600;
    text-decoration: none;
    transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}
.internal-notifications .notification-panel > footer a:hover {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff;
}
</style>

<header class="internal-topbar">
    <div class="topbar-left">
        <button type="button" class="sidebar-mobile-toggle" aria-label="Mở danh mục điều hướng" id="sidebarMobileToggle">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>
        <div class="topbar-breadcrumb">
            <span class="topbar-brand-label" style="display: inline-flex; align-items: center; gap: 6px;">
                <img src="{{ asset('images/branding/rosa_mascot_flamingo_transparent.png') }}" alt="Rosaliza Hotel" style="height: 22px; width: auto; object-fit: contain;">
                <span>Rosaliza Hotel</span>
            </span>
            <span class="topbar-sep">/</span>
            <span class="topbar-current-page">@hasSection('page-title')@yield('page-title')@else @yield('title', 'Vận hành')@endif</span>
        </div>
    </div>
    
    <div class="topbar-center">
        <button class="topbar-search command-trigger" type="button" data-command-open aria-label="Tìm kiếm trang và tính năng">
            <i class="bi bi-search"></i>
            <span>Tìm kiếm nhanh…</span>
            <kbd>Ctrl K</kbd>
        </button>
    </div>

    <div class="topbar-right">
        @if($topbarCanViewSchedule)
            <div class="internal-notifications" data-notifications data-index-url="{{ route($topbarRoutePrefix.'.notifications.index') }}" data-read-url="{{ route($topbarRoutePrefix.'.notifications.read') }}">
                <button class="notification-trigger" type="button" data-notification-trigger aria-label="Thông báo nhân viên" aria-expanded="false" aria-controls="internalNotificationPanel">
                    <i class="bi bi-bell" aria-hidden="true"></i>
                    <span class="notification-badge" data-notification-count hidden>0</span>
                </button>
                <section class="notification-panel" id="internalNotificationPanel" data-notification-panel hidden aria-label="Thông báo mới">
                    <header>
                        <div><strong>Thông báo</strong><span>Booking mới và yêu cầu dọn phòng</span></div>
                        <button type="button" data-notification-close aria-label="Đóng thông báo"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                    </header>
                    <div class="notification-list" data-notification-list role="list"></div>
                    <div class="notification-empty" data-notification-empty hidden>Chưa có thông báo mới.</div>
                    <footer><a href="{{ route($topbarRoutePrefix.'.booking-calendar') }}">Mở lịch đặt phòng</a></footer>
                </section>
            </div>
        @endif
        <div class="topbar-clock" id="topbarLiveClock" title="Thời gian hiện tại">
            <i class="bi bi-clock text-primary"></i>
            <span id="topbarClockText">--:--:--</span>
        </div>
        <div class="topbar-status-chip" title="Hệ thống đang hoạt động trực tuyến">
            <i class="bi bi-shield-check text-success" aria-hidden="true"></i>
            <span>Trực tuyến</span>
        </div>
        <div class="topbar-user-chip">
            <div class="topbar-user-meta">
                <span class="topbar-user-name">{{ $topbarUser?->fullname ?: session('user.fullname', 'Nhân viên') }}</span>
                <span class="topbar-user-role">{{ $topbarUser?->role_label ?? auth()->user()?->role_label ?? (session('user.role') === 'admin' ? 'Quản trị viên' : 'Lễ tân') }}</span>
            </div>
        </div>
    </div>
</header>

<script>
(() => {
    const toggle = document.getElementById('sidebarMobileToggle');
    const sidebar = document.getElementById('workspaceSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    if (!toggle || !sidebar || toggle.dataset.sidebarBound === 'true') return;

    const close = () => {
        sidebar.classList.remove('is-open');
        backdrop?.classList.remove('is-open');
        document.body.classList.remove('sidebar-mobile-open');
        toggle.setAttribute('aria-expanded', 'false');
    };

    toggle.dataset.sidebarBound = 'true';
    toggle.setAttribute('aria-controls', sidebar.id);
    toggle.setAttribute('aria-expanded', 'false');
    window.toggleInternalSidebar = event => {
        event.stopPropagation();
        const open = !sidebar.classList.contains('is-open');
        sidebar.classList.toggle('is-open', open);
        backdrop?.classList.toggle('is-open', open);
        document.body.classList.toggle('sidebar-mobile-open', open);
        toggle.setAttribute('aria-expanded', String(open));
    };
    window.addEventListener('click', event => {
        if (!(event.target instanceof Element)) return;
        if (event.target.closest('#sidebarMobileToggle')) window.toggleInternalSidebar(event);
        else if (event.target.closest('#sidebarBackdrop')) close();
    }, { capture: true });
    backdrop?.addEventListener('click', close);
    sidebar.querySelectorAll('nav a').forEach(link => link.addEventListener('click', () => {
        if (window.innerWidth <= 768) close();
    }));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && sidebar.classList.contains('is-open')) close();
    });
})();
</script>
