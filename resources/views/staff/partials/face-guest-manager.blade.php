@php
    $facePrefix = (
        request()->is('admin*')
        || in_array((int) request()->getPort(), [18082, 10802], true)
        || strtolower((string) (request()->header('X-Portal-Context') ?: config('services.portal.context', ''))) === 'admin'
        || str_contains(strtolower(request()->getHost()), 'admin')
    ) ? 'admin' : 'staff';
@endphp
<div id="face-guest-manager"
     data-profiles-url="{{ route($facePrefix.'.face-id.profiles.index') }}"
     data-update-url="{{ route($facePrefix.'.face-id.profiles.update', ['profile' => '__PROFILE__']) }}"
     data-delete-url="{{ route($facePrefix.'.face-id.profiles.delete', ['profile' => '__PROFILE__']) }}"
     data-create-session-url="{{ route($facePrefix.'.face-id.sessions.create') }}"
     data-sample-url="{{ route($facePrefix.'.face-id.samples.store', ['sessionId' => '__SESSION__']) }}"
     data-cancel-url="{{ route($facePrefix.'.face-id.sessions.cancel', ['sessionId' => '__SESSION__']) }}">
    <div class="modal fade" id="faceGuestModal" tabindex="-1" aria-labelledby="faceGuestModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden; background: #ffffff;">
                <div class="modal-header border-bottom py-3 px-4 d-flex align-items-center justify-content-between gap-3" style="background: #ffffff;">
                    <div class="text-start">
                        <h2 class="modal-title h6 fw-bold mb-0" id="faceGuestModalLabel" style="color: #0f172a;">Đăng ký Face ID khách</h2>
                        <div class="small text-secondary" id="face-room-label">Chọn phòng đang lưu trú</div>
                    </div>
                    <button type="button" class="face-modal-close-btn" data-bs-dismiss="modal" data-face-modal-close aria-label="Đóng cửa sổ Face ID" style="width: 36px; height: 36px; border-radius: 10px; border: 1px solid #cbd5e1; background: #ffffff; color: #334155; font-size: 1.35rem; line-height: 1; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; cursor: pointer;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="face-guest-layout">
                        <section>
                            <h3 class="h6 fw-bold mb-3" id="face-form-title">Thêm khách và khuôn mặt</h3>
                            <label class="form-label small fw-medium text-secondary" for="face-guest-name">Họ tên khách</label>
                            <input class="form-control mb-3" id="face-guest-name" maxlength="255" autocomplete="name" placeholder="Ví dụ: Nguyễn Văn A">
                            <div class="face-guest-fields mb-3">
                                <div class="col-sm-6">
                                    <label class="form-label small fw-medium text-secondary" for="face-guest-cccd">CCCD (không bắt buộc)</label>
                                    <input class="form-control" id="face-guest-cccd" maxlength="12" inputmode="numeric" autocomplete="off" placeholder="12 số căn cước">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label small fw-medium text-secondary" for="face-guest-phone">Điện thoại</label>
                                    <input class="form-control" id="face-guest-phone" maxlength="30" inputmode="tel" autocomplete="tel" placeholder="09xxxxxxxx">
                                </div>
                            </div>
                            <div id="face-enrollment-controls">
                                <div class="face-camera-preview mb-3">
                                    <video id="face-guest-camera" autoplay muted playsinline hidden aria-label="Camera đăng ký Face ID"></video>
                                    <span>Camera đăng ký đang tắt</span>
                                </div>
                                <label class="form-check mb-3">
                                    <input class="form-check-input" id="face-guest-consent" type="checkbox">
                                    <span class="form-check-label small text-secondary">Khách đã đồng ý lưu Face ID trong thời gian lưu trú.</span>
                                </label>
                                <div class="progress mb-2" style="height:8px; border-radius: 999px;">
                                    <div id="face-sample-progress" class="progress-bar bg-primary" role="progressbar" style="width:0" aria-valuemin="0" aria-valuemax="15" aria-valuenow="0"></div>
                                </div>
                            </div>
                            <p id="face-guest-status" class="face-status small text-secondary mb-3" role="status" aria-live="polite">Điền thông tin và chỉ tiếp tục khi khách đồng ý.</p>
                            <div class="iot-actions face-guest-actions">
                                <button class="btn btn-outline-secondary" id="face-start-camera" type="button">Bật camera</button>
                                <button class="btn btn-primary" id="face-register-guest" type="button">Đăng ký khách</button>
                                <button class="btn btn-primary d-none" id="face-save-guest" type="button">Lưu thông tin</button>
                                <button class="btn btn-outline-secondary d-none" id="face-cancel-edit" type="button">Hủy sửa</button>
                                <button class="btn btn-outline-danger" id="face-cancel-enrollment" type="button" disabled>Hủy đăng ký</button>
                                <button class="btn btn-outline-secondary" id="face-stop-camera" type="button" disabled>Tắt camera</button>
                            </div>
                        </section>
                        <section>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h3 class="h6 fw-bold mb-0">Khách đã đăng ký</h3>
                                <span class="badge text-bg-secondary" id="face-guest-count">0 khách</span>
                            </div>
                            <div class="face-guest-list-wrap border rounded-3">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th>Khách</th>
                                            <th>CCCD</th>
                                            <th>Điện thoại</th>
                                            <th class="text-end">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody id="face-guest-list">
                                        <tr>
                                            <td colspan="4" class="text-center text-secondary py-4">Chưa có dữ liệu.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                </div>
                <div class="modal-footer border-top py-3 px-4 d-flex justify-content-end" style="background: #f8fafc;">
                    <button type="button" class="btn btn-light border px-4 fw-semibold" data-bs-dismiss="modal" data-face-modal-close style="border-radius: 10px; min-height: 40px;">Đóng</button>
                </div>
            </div>
        </div>
    </div>
</div>
