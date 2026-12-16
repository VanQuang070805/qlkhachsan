@php
    $toolUserId = session('staff_user_id') ?: session('auth_user_id');
    $toolUser = $toolUserId ? \App\Models\User::find($toolUserId) : null;
    $toolIsAdmin = $toolUser?->isAdmin() ?? (session('user.role') === 'admin' || session('staff_user.role') === 'admin');
    $toolCanViewRoomSchedule = $toolIsAdmin || ($toolUser?->hasInternalPermission('bp_view_schedule') ?? false);
    $toolCanCheckInOut = $toolIsAdmin || ($toolUser?->hasInternalPermission('bp_checkin_checkout') ?? false);
    $toolCanManageRefunds = $toolIsAdmin || ($toolUser?->hasInternalPermission('tn_refund') ?? false);
    $toolCanViewReports = $toolIsAdmin || ($toolUser?->hasInternalPermission('rp_view_reports') ?? false);
@endphp
<dialog class="operation-confirm" id="operationConfirm" aria-labelledby="operationConfirmTitle">
    <form method="dialog">
        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: rgba(0,0,0,0.06) !important;">
            <div class="window-controls window-controls--dialog d-flex align-items-center gap-1" style="pointer-events: none;" aria-hidden="true">
                <span class="ctrl-dot ctrl-red"></span>
                <span class="ctrl-dot ctrl-yellow"></span>
                <span class="ctrl-dot ctrl-green"></span>
            </div>
            <h2 id="operationConfirmTitle" class="m-0 fs-6 fw-bold text-dark text-center flex-grow-1" style="color: #0f172a;">Xác nhận thao tác</h2>
            <button type="submit" class="btn-close m-0" value="cancel" aria-label="Đóng hộp thoại" style="font-size: 0.75rem;"></button>
        </div>
        <p data-confirm-message style="color: #475569; font-size: 0.92rem;"></p>
        <div class="d-flex justify-content-end gap-2 mt-4">
            <button type="submit" class="btn btn-light px-3 fw-medium" value="cancel" autofocus style="border-radius: 10px; border: 1px solid rgba(0,0,0,0.1); color: #334155; font-size: 0.88rem;">Quay lại</button>
            <button type="submit" class="btn btn-primary px-3 fw-medium" value="confirm" style="border-radius: 10px; font-size: 0.88rem;">Xác nhận</button>
        </div>
    </form>
</dialog>
<div class="command-palette" id="commandPalette" hidden>
    <button class="command-backdrop" type="button" data-command-close aria-label="Đóng"></button>
    <section class="command-dialog" role="dialog" aria-modal="true" aria-label="Lệnh nhanh">
        <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom" style="border-color: rgba(0,0,0,0.06) !important;">
            <div class="window-controls window-controls--dialog d-flex align-items-center gap-1" style="pointer-events: none;" aria-hidden="true">
                <span class="ctrl-dot ctrl-red"></span>
                <span class="ctrl-dot ctrl-yellow"></span>
                <span class="ctrl-dot ctrl-green"></span>
            </div>
            <span class="fw-semibold text-muted small">Lệnh nhanh</span>
            <button type="button" class="btn-close m-0" data-command-close aria-label="Đóng lệnh nhanh" style="font-size: 0.75rem;"></button>
        </div>
        <label class="command-search-bar" for="commandInput" style="display: flex !important; align-items: center !important; gap: 10px !important; height: 52px !important; padding: 0 16px !important; margin: 0 !important; border: 0 !important; border-bottom: 1px solid #e2e8f0 !important; background: #ffffff !important; outline: none !important; box-shadow: none !important;">
            <i class="bi bi-search command-search-icon" aria-hidden="true" style="font-size: 0.95rem !important; color: #64748b !important; flex: 0 0 auto !important; background: transparent !important; border: 0 !important; outline: none !important; box-shadow: none !important; padding: 0 !important;"></i>
            <input id="commandInput" type="text" placeholder="Tìm tính năng hoặc nhập lệnh…" autocomplete="off" spellcheck="false" style="flex: 1 1 auto !important; min-width: 0 !important; height: 100% !important; border: 0 !important; outline: none !important; box-shadow: none !important; background: transparent !important; padding: 0 !important; font-size: 0.9rem !important; color: #0f172a !important;">
            <kbd class="command-esc-badge" style="flex: 0 0 auto !important; margin-left: auto !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; height: 20px !important; min-width: 24px !important; padding: 0 6px !important; font-size: 0.65rem !important; font-weight: 700 !important; border-radius: 5px !important; background: #f1f5f9 !important; color: #64748b !important; border: 1px solid rgba(0,0,0,0.14) !important; box-shadow: 0 1px 1px rgba(0,0,0,0.05) !important;">ESC</kbd>
        </label>
        <div class="command-results">
            @php($toolPrefix = $toolIsAdmin ? 'admin' : 'staff')
            @if($toolIsAdmin)
                <a href="{{ route('admin.reports') }}"><i class="bi bi-graph-up"></i><span>Báo cáo tài chính<small>Doanh thu và công suất phòng</small></span></a>
                <a href="{{ route('admin.users.index') }}"><i class="bi bi-people"></i><span>Người dùng & RBAC<small>Tài khoản và phân quyền</small></span></a>
                <a href="{{ route('admin.rooms.index') }}"><i class="bi bi-door-open"></i><span>Phòng &amp; hạng phòng<small>Thêm, chỉnh sửa phòng và tiện nghi</small></span></a>
                <a href="{{ route('admin.price-settings.index') }}"><i class="bi bi-sliders"></i><span>Điều chỉnh giá<small>Giá theo mùa và sự kiện</small></span></a>
            @endif
            @if($toolCanViewReports && !$toolIsAdmin)
                <a href="{{ route('staff.reports') }}"><i class="bi bi-graph-up"></i><span>Báo cáo &amp; doanh thu<small>Chỉ số tổng hợp</small></span></a>
            @endif
            @if($toolCanViewRoomSchedule)
                <a href="{{ route($toolPrefix.'.bookings') }}"><i class="bi bi-grid-3x3-gap"></i><span>Sơ đồ phòng<small>Tra cứu và thao tác tại quầy</small></span></a>
                <a href="{{ route($toolPrefix.'.booking-calendar') }}"><i class="bi bi-calendar2-week"></i><span>Lịch đặt phòng<small>Danh sách lịch đặt và nhận phòng</small></span></a>
            @endif
            @if($toolCanManageRefunds)
                <a href="{{ route($toolPrefix.'.cancellations') }}"><i class="bi bi-arrow-counterclockwise"></i><span>Hủy phòng &amp; hoàn tiền<small>Danh sách hủy và xử lý hoàn tiền</small></span></a>
            @endif
            @if($toolCanCheckInOut)
                <a href="{{ route($toolPrefix.'.iot') }}"><i class="bi bi-person-bounding-box"></i><span>Face ID &amp; IoT<small>Nhận diện và thiết bị dọn phòng</small></span></a>
            @endif
            <a href="{{ route($toolPrefix.'.profile') }}"><i class="bi bi-person"></i><span>Hồ sơ cá nhân<small>Thông tin và mật khẩu</small></span></a>
        </div>
    </section>
</div>
<script>
(() => {
    const root = document.body;
    localStorage.removeItem('royal-internal-theme');
    root.dataset.theme = 'light';
    root.classList.remove('sidebar-collapsed', 'sidebar-hover-open');
    const palette = document.getElementById('commandPalette');
    const input = document.getElementById('commandInput');
    const openPalette = () => { palette.hidden = false; requestAnimationFrame(() => palette.classList.add('is-open')); setTimeout(() => input.focus(), 30); };
    const closePalette = () => { palette.classList.remove('is-open'); setTimeout(() => { palette.hidden = true; input.value = ''; filterCommands(''); }, 160); };
    const filterCommands = value => document.querySelectorAll('.command-results a').forEach(link => link.hidden = !link.textContent.toLowerCase().includes(value.toLowerCase()));
    document.querySelector('[data-command-open]')?.addEventListener('click', openPalette);
    document.querySelectorAll('[data-command-close]').forEach(button => button.addEventListener('click', closePalette));
    input?.addEventListener('input', event => filterCommands(event.target.value));
    document.addEventListener('keydown', event => { if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); palette.hidden ? openPalette() : closePalette(); } if (event.key === 'Escape' && !palette.hidden) closePalette(); });
})();
</script>
