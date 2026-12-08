@extends('layouts.dashboard')
@section('title', 'Hoàn tiền · Rosaliza Hotel')
@section('content')
@php
    $cancelledBookings = collect($cancellations);
    $refunds = $cancelledBookings->whereIn('refund_status', ['eligible', 'processing', 'refunded']);
    $pending = $refunds->where('refund_status', 'eligible');
@endphp
<section class="refund-workspace internal-main">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1" style="color: #0f172a; letter-spacing: -0.03em;">Hủy phòng &amp; hoàn tiền</h1>
            <p class="text-muted small mb-0" style="color: #64748b;">Danh sách booking đã hủy và các khoản cần xử lý hoàn.</p>
        </div>
        <span class="badge" style="background: #f1f5f9; color: #475569; font-weight: 600; font-size: 0.76rem; padding: 6px 12px; border-radius: 999px;">
            <i class="bi bi-shield-check me-1 text-primary"></i> {{ $cancelledBookings->count() }} booking đã hủy
        </span>
    </div>

    @if(session('success'))<div class="alert alert-success border-0 mb-3" role="status" style="border-radius: 12px;">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger border-0 mb-3" role="alert" style="border-radius: 12px;">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger border-0 mb-3" role="alert" style="border-radius: 12px;">{{ $errors->first() }}</div>@endif

    <div class="d-flex gap-2 mb-3" role="tablist" aria-label="Danh sách hủy phòng và hoàn tiền">
        <button type="button" class="btn btn-sm btn-dark" data-cancellation-tab="cancellations" aria-selected="true">
            Hủy phòng <span class="ms-1">{{ $cancelledBookings->count() }}</span>
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-cancellation-tab="refunds" aria-selected="false">
            Hoàn tiền <span class="ms-1">{{ $refunds->count() }}</span>
        </button>
    </div>

    <div data-cancellation-panel="cancellations">
        @if($cancelledBookings->isEmpty())
            <div class="card border-0 p-5 text-center my-4" style="border-radius: 16px; background: #ffffff; border: 1px solid rgba(0,0,0,0.06) !important;">
                <i class="bi bi-calendar2-x text-muted fs-1 mb-2"></i>
                <h2 class="h6 fw-bold text-dark mb-1">Chưa có booking bị hủy</h2>
            </div>
        @else
            <form class="report-filter-bar mb-3" onsubmit="return false;">
                <div class="report-filter-inputs">
                    <label class="report-filter-field report-filter-field--search">
                        <span>Tìm booking đã hủy</span>
                        <input type="search" data-cancellation-search class="report-input-pill report-search-input" placeholder="Mã đặt phòng, tên khách, số phòng…">
                    </label>
                    <label class="report-filter-field">
                        <span>Trạng thái hoàn</span>
                        <select data-cancellation-status class="report-select-pill">
                            <option value="">Tất cả trạng thái</option>
                            <option value="eligible">Chờ hoàn tiền</option>
                            <option value="processing">Đang xử lý</option>
                            <option value="refunded">Đã hoàn tiền</option>
                            <option value="none">Không hoàn tiền</option>
                        </select>
                    </label>
                </div>
            </form>
            <div class="table-responsive card border-0 p-2 d-none d-md-block" style="border-radius: 16px; background:#fff; border:1px solid rgba(0,0,0,.06)!important;">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Booking</th><th>Khách hàng</th><th>Phòng</th><th>Kỳ nghỉ</th><th>Lý do hủy</th><th>Hoàn tiền</th></tr></thead>
                    <tbody>
                    @foreach($cancelledBookings as $cancelled)
                        @php
                            $nonRefundNote = $cancelled->nonRefundReason();
                        @endphp
                        <tr data-cancellation-record data-status="{{ $cancelled->refund_status }}" data-search="{{ $cancelled->id }} {{ $cancelled->customer_name }} {{ $cancelled->customer_phone }} {{ $cancelled->room_numbers }} {{ $nonRefundNote }}">
                            <td class="font-monospace fw-semibold">#{{ $cancelled->id }}<div class="small text-muted">{{ optional($cancelled->cancelled_at)->format('d/m/Y H:i') ?: 'Chưa cập nhật' }}</div></td>
                            <td>{{ $cancelled->customer_name }}<div class="small text-muted">{{ $cancelled->customer_phone }}</div></td>
                            <td>{{ $cancelled->room_numbers ?: 'Chưa gán phòng' }}</td>
                            <td>{{ \Carbon\Carbon::parse($cancelled->check_in)->format('d/m/Y') }} &rarr; {{ \Carbon\Carbon::parse($cancelled->check_out)->format('d/m/Y') }}</td>
                            <td>{{ $cancelled->cancellation_reason ?: 'Không ghi lý do' }}</td>
                            <td>
                                <div class="fw-semibold" style="color: {{ $cancelled->refund_status === 'eligible' ? '#b45309' : ($cancelled->refund_status === 'refunded' ? '#047857' : '#334155') }};">
                                    {{ config('statuses.refund.'.$cancelled->refund_status, 'Chưa xác định') }}
                                    @if((float) $cancelled->refund_amount > 0)
                                        · {{ number_format((float) $cancelled->refund_amount, 0, ',', '.') }} đ
                                    @endif
                                </div>
                                @if($cancelled->refund_account_number)
                                    <div class="small text-muted mt-1">
                                        {{ $cancelled->refund_bank_name }} · <span class="font-monospace">{{ $cancelled->refund_account_number }}</span> ({{ $cancelled->refund_account_holder }})
                                    </div>
                                @endif
                                @if($nonRefundNote)
                                    <div class="small mt-1" style="color: #92400e; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 6px 9px; line-height: 1.45; max-width: 380px;">
                                        <strong>Lý do không hoàn:</strong> {{ $nonRefundNote }}
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <tr data-cancellation-empty hidden><td colspan="6" class="text-center text-muted py-4">Không có booking phù hợp</td></tr>
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cancellation Cards (Mobile <= 768px) --}}
            <div class="cancellations-cards-mobile d-md-none d-flex flex-column gap-3">
                @foreach($cancelledBookings as $cancelled)
                    @php
                        $mobileNonRefundNote = $cancelled->nonRefundReason();
                    @endphp
                    <article class="card border-0 p-3" data-cancellation-record data-status="{{ $cancelled->refund_status }}" data-search="{{ $cancelled->id }} {{ $cancelled->customer_name }} {{ $cancelled->customer_phone }} {{ $cancelled->room_numbers }} {{ $mobileNonRefundNote }}" style="border-radius: 16px; border: 1px solid rgba(0,0,0,0.06) !important; background: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.01);">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="font-monospace fw-bold text-dark" style="font-size: 0.92rem;">#{{ $cancelled->id }}</span>
                            <span class="badge" style="background: {{ $cancelled->refund_status === 'eligible' ? '#fffbeb' : ($cancelled->refund_status === 'refunded' ? '#ecfdf5' : '#f8fafc') }}; color: {{ $cancelled->refund_status === 'eligible' ? '#b45309' : ($cancelled->refund_status === 'refunded' ? '#047857' : '#64748b') }}; font-size: 0.72rem; font-weight: 600; padding: 4px 8px; border-radius: 999px;">
                                {{ config('statuses.refund.'.$cancelled->refund_status, 'Chưa xác định') }}
                            </span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom">
                            <div>
                                <strong class="d-block text-dark" style="font-size: 0.88rem;">{{ $cancelled->customer_name }}</strong>
                                <small class="text-muted" style="font-size: 0.75rem;">{{ $cancelled->customer_phone }}</small>
                            </div>
                            <span class="badge bg-light text-slate-700 border" style="font-size: 0.75rem;">{{ $cancelled->room_numbers ?: 'Chưa gán phòng' }}</span>
                        </div>
                        <div class="d-flex flex-column gap-1 text-muted" style="font-size: 0.78rem;">
                            <div><i class="bi bi-calendar-event me-1"></i>{{ \Carbon\Carbon::parse($cancelled->check_in)->format('d/m/Y') }} &rarr; {{ \Carbon\Carbon::parse($cancelled->check_out)->format('d/m/Y') }}</div>
                            <div><i class="bi bi-chat-left-text me-1"></i>{{ $cancelled->cancellation_reason ?: 'Không ghi lý do' }}</div>
                            @if($cancelled->refund_account_number)
                                <div class="text-dark"><i class="bi bi-bank me-1"></i>{{ $cancelled->refund_bank_name }} · <span class="font-monospace">{{ $cancelled->refund_account_number }}</span> ({{ $cancelled->refund_account_holder }})</div>
                            @endif
                            @if($mobileNonRefundNote)
                                <div class="mt-1" style="color: #92400e; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 6px 9px; line-height: 1.45;">
                                    <strong>Lý do không hoàn:</strong> {{ $mobileNonRefundNote }}
                                </div>
                            @endif
                            <div class="text-slate-400" style="font-size: 0.72rem;"><i class="bi bi-clock me-1"></i>Hủy lúc: {{ optional($cancelled->cancelled_at)->format('d/m/Y H:i') ?: 'Chưa cập nhật' }}</div>
                        </div>
                    </article>
                @endforeach
                <div class="card border-0 p-4 text-center text-muted" data-cancellation-empty hidden style="border-radius: 16px; border: 1px solid rgba(0,0,0,0.06) !important; background: #ffffff;">
                    Không có booking phù hợp
                </div>
            </div>
        @endif
    </div>

    <div data-cancellation-panel="refunds" hidden>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 p-3 h-100" style="border-radius: 16px; border: 1px solid rgba(0,0,0,0.06) !important; background: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.01);">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold" style="font-size: 0.75rem;">Chờ xử lý</span>
                    <i class="bi bi-clock-history text-warning" style="font-size: 1rem;"></i>
                </div>
                <div class="fs-4 fw-bold text-dark" style="letter-spacing: -0.02em;">{{ $pending->count() }}</div>
                <small class="text-muted" style="font-size: 0.72rem;">Yêu cầu đủ điều kiện</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 p-3 h-100" style="border-radius: 16px; border: 1px solid rgba(0,0,0,0.06) !important; background: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.01);">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold" style="font-size: 0.75rem;">Số tiền cần hoàn</span>
                    <i class="bi bi-cash-stack text-danger" style="font-size: 1rem;"></i>
                </div>
                <div class="fs-4 fw-bold text-danger" data-count-up="{{ (int) $pending->sum('refund_amount') }}" style="letter-spacing: -0.02em;">{{ number_format($pending->sum('refund_amount'), 0, ',', '.') }} đ</div>
                <small class="text-muted" style="font-size: 0.72rem;">Chưa xác nhận chuyển khoản</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 p-3 h-100" style="border-radius: 16px; border: 1px solid rgba(0,0,0,0.06) !important; background: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.01);">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold" style="font-size: 0.75rem;">Đã hoàn thành</span>
                    <i class="bi bi-check2-circle text-success" style="font-size: 1rem;"></i>
                </div>
                <div class="fs-4 fw-bold text-success" data-count-up="{{ (int) $refunds->where('refund_status', 'refunded')->sum('refund_amount') }}" style="letter-spacing: -0.02em;">{{ number_format($refunds->where('refund_status', 'refunded')->sum('refund_amount'), 0, ',', '.') }} đ</div>
                <small class="text-muted" style="font-size: 0.72rem;">{{ $refunds->where('refund_status', 'refunded')->count() }} yêu cầu hoàn tất</small>
            </div>
        </div>
    </div>

    <form class="report-filter-bar mb-3" onsubmit="return false;">
        <div class="report-filter-inputs">
            <label class="report-filter-field report-filter-field--search position-relative">
                <i class="bi bi-search position-absolute text-muted" style="left: 12px; top: 50%; transform: translateY(-50%); font-size: 0.8rem; pointer-events: none;"></i>
                <input type="search" data-refund-search class="report-input-pill report-search-input ps-4" aria-label="Tìm yêu cầu hoàn tiền" placeholder="Mã đặt phòng, tên khách, SĐT…" style="padding-left: 32px !important;">
            </label>
            <label class="report-filter-field">
                <span>Trạng thái</span>
                <select data-refund-status class="report-select-pill">
                    <option value="">Tất cả trạng thái</option>
                    <option value="eligible">Chờ hoàn tiền</option>
                    <option value="processing">Đang xử lý</option>
                    <option value="refunded">Đã hoàn tiền</option>
                </select>
            </label>
        </div>
    </form>

    <div class="refund-list">
    @foreach($refunds as $c)
        <article class="card border-0 mb-3 p-3" data-refund-record data-status="{{ $c->refund_status }}" data-search="{{ $c->id }} {{ $c->customer_name }} {{ $c->customer_phone }} {{ $c->room_numbers }} {{ $c->refund_bank_name }} {{ $c->refund_account_number }} {{ $c->refund_account_holder }}" style="border-radius: 16px; border: 1px solid rgba(0,0,0,0.06) !important; background: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.01);">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 pb-3 border-bottom" style="border-color: rgba(0,0,0,0.05) !important;">
                <div class="d-flex align-items-center gap-3">
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: #f0f7ff; color: #0284c7; flex-shrink: 0;">
                        <i class="bi bi-arrow-return-left" style="font-size: 1rem;"></i>
                    </span>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h2 class="h6 fw-bold m-0" style="color: #0f172a;">{{ $c->customer_name }}</h2>
                            <span class="badge" style="background: #f1f5f9; color: #475569; font-size: 0.7rem; font-weight: 600;">#{{ $c->id }}</span>
                        </div>
                        <span class="text-muted small" style="font-size: 0.75rem;">{{ $c->customer_phone }}</span>
                    </div>
                </div>
                <div class="text-end">
                    <div class="text-muted small" style="font-size: 0.72rem;">Khoản hoàn</div>
                    <strong class="fs-5 fw-bold text-dark" style="letter-spacing: -0.02em;">{{ number_format($c->refund_amount, 0, ',', '.') }} đ</strong>
                    <div>
                        <span class="badge" style="background: {{ $c->refund_status === 'eligible' ? '#fffbeb' : ($c->refund_status === 'refunded' ? '#ecfdf5' : '#fef2f2') }}; color: {{ $c->refund_status === 'eligible' ? '#b45309' : ($c->refund_status === 'refunded' ? '#047857' : '#b91c1c') }}; font-size: 0.72rem; font-weight: 600; padding: 4px 8px; border-radius: 999px;">
                            {{ config('statuses.refund.'.$c->refund_status, 'Chưa xác định') }}
                        </span>
                    </div>
                </div>
            </div>

            @if($c->refund_account_number || $c->refund_bank_name)
                <div class="mt-3 p-2.5 rounded-3 d-flex flex-wrap align-items-center gap-3" style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 10px 14px; font-size: 0.8rem;">
                    <span class="fw-semibold text-slate-700"><i class="bi bi-bank2 text-primary me-1"></i>Tài khoản nhận hoàn:</span>
                    <span>Ngân hàng: <strong class="text-dark">{{ $c->refund_bank_name ?: 'Chưa cung cấp' }}</strong></span>
                    <span>STK: <strong class="font-monospace text-dark">{{ $c->refund_account_number ?: 'Chưa cung cấp' }}</strong></span>
                    <span>Chủ TK: <strong class="text-dark">{{ $c->refund_account_holder ?: 'Chưa cung cấp' }}</strong></span>
                </div>
            @endif

            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 pt-3">
                <div class="d-flex align-items-center flex-wrap gap-3 text-muted small" style="font-size: 0.78rem; min-width: 0; flex: 1 1 320px;">
                    <div>
                        <span class="text-muted">Phòng:</span>
                        <strong class="text-dark">{{ $c->room_numbers ?: 'Chưa gán phòng' }}</strong>
                    </div>
                    <div>
                        <span class="text-muted">Kỳ nghỉ:</span>
                        <strong class="text-dark">{{ \Carbon\Carbon::parse($c->check_in)->format('d/m/Y') }} &rarr; {{ \Carbon\Carbon::parse($c->check_out)->format('d/m/Y') }}</strong>
                    </div>
                    <div class="d-none d-md-block" style="min-width: 0; overflow-wrap: anywhere; word-break: break-word;">
                        <i class="bi bi-chat-left-text me-1 text-muted"></i>
                        <span>{{ $c->cancellation_reason ?: 'Chưa có lý do hủy' }}</span>
                    </div>
                </div>

                @if($c->refund_status === 'eligible')
                    @php
                        $refundPrefix = (
                            request()->is('admin*')
                            || in_array((int) request()->getPort(), [18082, 10802], true)
                            || strtolower((string) (request()->header('X-Portal-Context') ?: config('services.portal.context', ''))) === 'admin'
                            || str_contains(strtolower(request()->getHost()), 'admin')
                        ) ? 'admin' : 'staff';
                    @endphp
                    <button type="button" class="btn btn-sm btn-dark d-inline-flex align-items-center gap-2 px-3 py-2 fw-semibold flex-shrink-0" data-bs-toggle="modal" data-bs-target="#refundConfirm" data-refund-url="{{ route($refundPrefix.'.bookings.refund', $c->id) }}" data-refund-name="{{ $c->customer_name }}" data-refund-amount="{{ number_format($c->refund_amount, 0, ',', '.') }} đ" data-refund-bank="{{ $c->refund_bank_name ?? '' }}" data-refund-account="{{ $c->refund_account_number ?? '' }}" data-refund-holder="{{ $c->refund_account_holder ?? '' }}" style="border-radius: 999px; background: #070709; font-size: 0.78rem; border: none; white-space: nowrap;">
                        <i class="bi bi-check2-circle text-success"></i>
                        <span>Xác nhận đã hoàn</span>
                    </button>
                @endif
            </div>
        </article>
    @endforeach
    </div>
    <div class="card border-0 p-5 text-center my-4" data-refund-empty @if($refunds->isNotEmpty()) hidden @endif style="border-radius: 16px; background: #ffffff; border: 1px solid rgba(0,0,0,0.06) !important;">
        <i class="bi bi-inbox text-muted fs-1 mb-2"></i>
        <h2 class="h6 fw-bold text-dark mb-1">Không có yêu cầu phù hợp</h2>
        <p class="text-muted small m-0">Thử tìm tên khách khác hoặc chọn tất cả trạng thái.</p>
    </div>
    </div>
</section>
<div class="modal fade" id="refundConfirm" tabindex="-1" aria-labelledby="refundConfirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 18px; border: 1px solid rgba(0,0,0,0.08); box-shadow: 0 20px 50px rgba(0,0,0,0.15); overflow: hidden; background: #ffffff;">
            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3" style="background: #ffffff; border-bottom: 1px solid rgba(0,0,0,0.06);">
                <div class="window-controls window-controls--modal d-flex align-items-center gap-1" style="pointer-events: none; margin: 0; padding: 0;" aria-hidden="true">
                    <span class="ctrl-dot ctrl-red"></span>
                </div>
                <h5 class="modal-title fw-bold text-dark m-0 fs-6 text-center flex-grow-1" id="refundConfirmTitle" style="color: #0f172a;">Xác nhận khoản đã hoàn</h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Đóng" style="font-size: 0.75rem;"></button>
            </div>
            <form method="POST" data-refund-form>
                @csrf
                @method('PATCH')
                <div class="modal-body p-4">
                    <div class="p-3 mb-3" style="background: #f8fafc; border: 1px solid rgba(0,0,0,0.06); border-radius: 12px;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span style="color: #64748b; font-size: 0.88rem;">Khách hàng</span>
                            <strong class="text-dark fw-bold" data-refund-customer style="color: #0f172a; font-size: 0.95rem;"></strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top" style="border-color: rgba(0,0,0,0.06) !important;">
                            <span style="color: #64748b; font-size: 0.88rem;">Số tiền hoàn</span>
                            <span class="refund-confirm-amount fw-bold text-success" data-refund-total style="font-size: 1.25rem; font-variant-numeric: tabular-nums;"></span>
                        </div>
                        <div data-refund-bank-box hidden class="pt-2 mt-2 border-top" style="border-color: rgba(0,0,0,0.06) !important; font-size: 0.84rem;">
                            <div class="d-flex justify-content-between mb-1"><span style="color: #64748b;">Ngân hàng</span><strong class="text-dark" data-refund-bank-label></strong></div>
                            <div class="d-flex justify-content-between mb-1"><span style="color: #64748b;">Số tài khoản</span><strong class="font-monospace text-dark" data-refund-account-label></strong></div>
                            <div class="d-flex justify-content-between"><span style="color: #64748b;">Chủ tài khoản</span><strong class="text-dark" data-refund-holder-label></strong></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="refund-provider-reference">Mã giao dịch hoàn tiền</label>
                        <input class="form-control" id="refund-provider-reference" name="provider_reference" maxlength="120" autocomplete="off" placeholder="Để trống nếu hoàn thủ công">
                        <div class="form-text">Nhập mã từ cổng thanh toán nếu có. Hệ thống sẽ tạo mã kiểm toán cho giao dịch thủ công.</div>
                    </div>
                    <div class="d-flex align-items-start gap-2 p-3 rounded" style="background: #fffbeb; border: 1px solid #fef3c7; color: #92400e; font-size: 0.82rem; line-height: 1.5;">
                        <i class="bi bi-info-circle-fill text-warning mt-0 flex-shrink-0"></i>
                        <span>Chỉ xác nhận sau khi bạn đã hoàn tiền cho khách. Thao tác này ghi nhận kết quả vào hệ thống, không tự động chuyển tiền.</span>
                    </div>
                </div>
                <div class="modal-footer px-4 py-3 d-flex justify-content-end gap-2" style="background: #f8fafc; border-top: 1px solid rgba(0,0,0,0.06);">
                    <button type="button" class="btn btn-light px-4 fw-medium" data-bs-dismiss="modal" style="border-radius: 10px; border: 1px solid rgba(0,0,0,0.1); color: #334155; font-size: 0.88rem;">Quay lại</button>
                    <button class="btn btn-primary px-4 fw-medium" type="submit" style="border-radius: 10px; font-size: 0.88rem;">Xác nhận đã hoàn tiền</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('refundConfirm')?.addEventListener('show.bs.modal', () => {
        const refInput = document.getElementById('refund-provider-reference');
        if (refInput) refInput.value = '';
    });
    const syncMobileEmpty = () => {
        const mobileCards = document.querySelectorAll('.cancellations-cards-mobile [data-cancellation-record]');
        const mobileEmpty = document.querySelector('.cancellations-cards-mobile [data-cancellation-empty]');
        if (!mobileEmpty) return;
        const anyVisible = Array.from(mobileCards).some(el => !el.hidden);
        mobileEmpty.hidden = anyVisible;
    };
    document.querySelector('[data-cancellation-search]')?.addEventListener('input', () => setTimeout(syncMobileEmpty, 0));
    document.querySelector('[data-cancellation-status]')?.addEventListener('change', () => setTimeout(syncMobileEmpty, 0));
});
</script>
@endpush
