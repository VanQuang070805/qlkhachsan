<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ffffff">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>
    document.addEventListener('submit', event => {
        if (!event.target.matches('form[action$="/login"], form[action$="/verify"]')) return;
        const action = event.target.getAttribute('action') || '';
        const port = location.port;
        const portal = (port === '18082' || port === '10802' || action.includes('/admin/'))
            ? 'admin'
            : ((port === '18081' || port === '10801' || action.includes('/staff/') || action.includes('/internalauth/'))
                ? 'staff'
                : 'customer');
        try { sessionStorage.setItem(`rosaliza:${portal}:tab-session`, 'active'); } catch (_) {}
    }, true);
    document.addEventListener('click', event => {
        if (!event.target.closest('a[href*="/auth/google"]')) return;
        try { sessionStorage.setItem('rosaliza:customer:tab-session', 'active'); } catch (_) {}
    }, true);
    </script>
    <title>{{ $pageTitle ?? 'Tài khoản · Rosaliza Hotel' }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,400;1,600;1,700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,600;1,700&family=Instrument+Serif:ital@1&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .spinner-border { display: inline-block; width: 1rem; height: 1rem; vertical-align: -0.125em; border: 0.16em solid currentColor; border-right-color: transparent; border-radius: 50%; animation: auth-spinner-spin .7s linear infinite; }
        .spinner-border-sm { width: 0.85rem; height: 0.85rem; border-width: 0.14em; }
        .me-2 { margin-right: 0.5rem; }
        @keyframes auth-spinner-spin { to { transform: rotate(360deg); } }
    </style>
    @stack('styles')
</head>
@php
    $isInternalAuth = !empty($portal) || request()->is('staff*', 'admin*', 'internalauth*');
    $internalPortalType = ($portal ?? '') === 'admin' || request()->is('admin*') ? 'admin' : 'staff';
@endphp
<body class="auth-shell {{ $isInternalAuth ? 'auth-shell--internal' : 'auth-shell--customer' }}">

    @if(!$isInternalAuth)
        {{-- Top Notch Header for Customer Auth Only --}}
        @include('client.partials.header')
    @endif

    {{-- Split 2-Column Main Layout --}}
    <main class="sana-auth-main">
        {{-- Left Column: Form Content --}}
        <div class="sana-form-col">
            @yield('content')
        </div>

        {{-- Right Column: Dark Luxury Laptop Showcase (Adapted for Rosaliza Hotel) --}}
        <div class="sana-showcase-col" aria-hidden="true">
            <div class="sana-laptop">
                <div class="macos-card-bar">
                    <span class="macos-card-title">
                        {{ $isInternalAuth
                            ? ($internalPortalType === 'admin' ? 'Rosaliza Hotel · Hệ thống Quản trị' : 'Rosaliza Hotel · Hệ thống Vận hành Lễ tân')
                            : 'Rosaliza Hotel · Không gian lưu trú Hoàn Kiếm' }}
                    </span>
                    <div class="macos-card-spacer" aria-hidden="true"></div>
                </div>

                {{-- Laptop Body Inside --}}
                <div class="sana-laptop__body">
                    {{-- Sidebar --}}
                    <div class="sana-laptop__sidebar">
                        <div class="sana-laptop__workspace">
                            <span>Rosaliza Hotel</span>
                        </div>
                        <ul class="sana-laptop__nav-list">
                            <li class="sana-laptop__nav-item is-active">
                                <i class="bi bi-house-door"></i>
                                <span>Tổng quan</span>
                            </li>
                            <li class="sana-laptop__nav-item">
                                <i class="bi bi-door-open"></i>
                                <span>5 hạng phòng</span>
                            </li>
                            <li class="sana-laptop__nav-item">
                                <i class="bi bi-qr-code-scan"></i>
                                <span>Đặt cọc trực tuyến</span>
                            </li>
                            <li class="sana-laptop__nav-item">
                                <i class="bi bi-clock-history"></i>
                                <span>Nhận phòng 14:00</span>
                            </li>
                            <li class="sana-laptop__nav-item">
                                <i class="bi bi-chat-dots"></i>
                                <span>Trợ lý Pico AI</span>
                            </li>
                        </ul>
                    </div>

                    {{-- Main Area --}}
                    <div class="sana-laptop__content">
                        <div>
                            <div class="sana-laptop__greeting">
                                <h3>Rosaliza Hotel Hà Nội</h3>
                                <p>5B Trần Quốc Toản, Phường Hàng Bài, Quận Hoàn Kiếm</p>
                            </div>

                            <div class="sana-laptop__cards">
                                {{-- Card 1 --}}
                                <div class="sana-laptop__card">
                                    <img src="{{ asset('images/rooms/6.jpg') }}" alt="Phòng VIP" class="sana-laptop__card-img" onerror="this.src='{{ asset('images/rooms/default.jpg') }}'">
                                    <p class="sana-laptop__card-title">Phòng VIP</p>
                                    <p class="sana-laptop__card-sub">Không gian lưu trú cao cấp</p>
                                </div>

                                {{-- Card 2 --}}
                                <div class="sana-laptop__card">
                                    <img src="{{ asset('images/rooms/1.jpg') }}" alt="Phòng Gia Đình" class="sana-laptop__card-img" onerror="this.src='{{ asset('images/rooms/default.jpg') }}'">
                                    <p class="sana-laptop__card-title">Phòng Gia Đình</p>
                                    <p class="sana-laptop__card-sub">Sức chứa tối đa 6 khách</p>
                                </div>

                                {{-- Card 3 --}}
                                <div class="sana-laptop__card">
                                    <img src="{{ asset('images/rooms/2.jpg') }}" alt="Phòng Đôi Tiêu Chuẩn" class="sana-laptop__card-img" onerror="this.src='{{ asset('images/rooms/default.jpg') }}'">
                                    <p class="sana-laptop__card-title">Phòng Đôi</p>
                                    <p class="sana-laptop__card-sub">Đặt cọc online 50% giữ phòng</p>
                                </div>
                            </div>
                        </div>

                        {{-- Bottom Prompt Bar --}}
                        <div class="sana-laptop__prompt-bar">
                            <i class="bi bi-stars" style="color: #60a5fa;"></i>
                            <span>Hỏi Pico về phòng trống, bảng giá hoặc quy định nhận phòng 14:00...</span>
                        </div>
                    </div>
                </div>

                {{-- Keyboard Deck --}}
                <div class="sana-laptop__keyboard-deck">
                    <div class="sana-laptop__notch-lip"></div>
                </div>
            </div>
        </div>
    </main>

    {{-- Bottom Bar --}}
    <footer class="sana-bottom-bar" aria-label="Thông tin chân trang đăng nhập">
        <div class="sana-bottom-bar__left">
            <span class="dot-mark" aria-hidden="true">
                <span></span><span></span><span></span><span></span>
            </span>
            <span>Rosaliza Hotel</span>
        </div>
        <div class="sana-bottom-bar__right">
            <span>Curated for a quieter kind of stay</span>
            <span>·</span>
            <strong>✦ Rosaliza Hotel</strong>
        </div>
    </footer>

    @unless(request()->is('admin*') || request()->is('staff*'))
        @include('client.partials.chatbot')
        @include('client.partials.ios-tab-bar')
    @endunless

    {{-- Password Toggle and Inline Validation Scripts --}}
    <script>
        document.addEventListener('click', function (event) {
            const button = event.target.closest('.toggle-password, .sana-password-toggle');
            if (!button) return;
            const wrap = button.closest('.sana-password-wrap, .password-wrapper');
            const input = wrap?.querySelector('input');
            if (!input) return;
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            button.setAttribute('aria-label', reveal ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
            button.innerHTML = reveal ? '<i class="bi bi-eye-slash" aria-hidden="true"></i>' : '<i class="bi bi-eye" aria-hidden="true"></i>';
        });

        document.querySelectorAll('form[data-inline-validation]').forEach((form) => {
            const fields = [...form.querySelectorAll('input[data-validate]')];
            let hasAttemptedSubmit = false;

            const getFieldErrorMessage = (field) => {
                const val = field.value.trim();
                // 1. Required and empty
                if (field.hasAttribute('required') && !val) {
                    return field.dataset.requiredMessage || 'Vui lòng điền thông tin này.';
                }
                // If empty and not required, no error
                if (!val) {
                    return '';
                }
                // 2. Email format check
                if (field.type === 'email' || field.getAttribute('inputmode') === 'email') {
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(val)) {
                        return field.dataset.typeMessage || 'Email chưa đúng định dạng.';
                    }
                }
                // 3. Min length check
                if (field.minLength > 0 && field.value.length < field.minLength) {
                    return field.dataset.minMessage || `Vui lòng nhập ít nhất ${field.minLength} ký tự.`;
                }
                // 4. Pattern check (e.g. phone 10 digits starting with 0)
                if (field.pattern) {
                    const reg = new RegExp('^' + field.pattern + '$');
                    if (!reg.test(val)) {
                        return field.dataset.patternMessage || 'Thông tin chưa đúng định dạng.';
                    }
                }
                // 5. Password confirmation match check
                if (field.name === 'password_confirmation') {
                    const pwd = form.querySelector('[name="password"]')?.value;
                    if (pwd && field.value !== pwd) {
                        return 'Mật khẩu xác nhận chưa trùng khớp.';
                    }
                }
                return '';
            };

            const setFieldError = (field, message) => {
                const errorEl = form.querySelector(`[data-error-for="${field.name}"]`);
                if (errorEl) {
                    if (message) {
                        errorEl.innerHTML = '<i class="bi bi-exclamation-circle" aria-hidden="true"></i> ';
                        const textNode = document.createTextNode(message);
                        errorEl.appendChild(textNode);
                    } else {
                        errorEl.innerHTML = '';
                    }
                }
                field.classList.toggle('is-invalid', Boolean(message));
                field.classList.toggle('is-valid', !message && field.value.length > 0);
                field.setAttribute('aria-invalid', String(Boolean(message)));
                return !message;
            };

            const clearFieldError = (field) => {
                const errorEl = form.querySelector(`[data-error-for="${field.name}"]`);
                if (errorEl) {
                    errorEl.innerHTML = '';
                }
                field.classList.remove('is-invalid');
                field.removeAttribute('aria-invalid');
            };

            fields.forEach((field) => {
                // Do not report a required-field error just because a user focused
                // an empty field and moved on. Validate after editing or submitting.
                field.addEventListener('blur', () => {
                    if (field.dataset.dirty !== 'true' && !hasAttemptedSubmit) return;

                    const msg = getFieldErrorMessage(field);
                    if (msg) {
                        setFieldError(field, msg);
                    } else {
                        clearFieldError(field);
                    }
                });

                // Once a field has been edited, keep any existing error in sync.
                field.addEventListener('input', () => {
                    field.dataset.dirty = 'true';
                    if (hasAttemptedSubmit || field.classList.contains('is-invalid')) {
                        const msg = getFieldErrorMessage(field);
                        if (msg) {
                            setFieldError(field, msg);
                        } else {
                            clearFieldError(field);
                        }
                    }
                });

                field.addEventListener('change', () => {
                    field.dataset.dirty = 'true';
                });
            });

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                hasAttemptedSubmit = true;

                // 1. Client-side validation: check all fields
                let hasError = false;
                let firstInvalid = null;

                for (const field of fields) {
                    const msg = getFieldErrorMessage(field);
                    if (msg) {
                        setFieldError(field, msg);
                        if (!firstInvalid) firstInvalid = field;
                        hasError = true;
                    } else {
                        clearFieldError(field);
                    }
                }

                if (hasError && firstInvalid) {
                    firstInvalid.focus();
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }

                // 2. Submit via Fetch (No page reload, keep all values!)
                const submitBtn = form.querySelector('button[type="submit"]');
                const origBtnText = submitBtn ? submitBtn.innerHTML : '';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true" style="width: 15px; height: 15px; border-width: 2px;"></span> Đang xử lý...';
                }

                try {
                    const formData = new FormData(form);
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });

                    // Parse JSON response
                    const data = await response.json().catch(() => null);

                    // Check if success and redirect (including fallback if server issued an HTTP redirect)
                    if (response.ok && data && (data.redirect || data.success)) {
                        window.location.href = data.redirect || '/';
                        return;
                    }
                    if (response.redirected && response.ok && response.url) {
                        window.location.href = response.url;
                        return;
                    }

                    // 422: Validation / Authentication error (from Laravel)
                    if (response.status === 422 && data && data.errors) {
                        let focused = false;
                        for (const [errKey, errVal] of Object.entries(data.errors)) {
                            const matchingField = form.querySelector(`[name="${errKey}"]`);
                            const errorMsg = Array.isArray(errVal) ? errVal[0] : errVal;
                            if (matchingField) {
                                setFieldError(matchingField, errorMsg);
                                if (!focused) {
                                    matchingField.focus();
                                    focused = true;
                                }
                            }
                        }
                        return;
                    }

                    // 429: Too Many Requests (Rate limit)
                    if (response.status === 429) {
                        const targetField = form.querySelector('[name="password"]') || fields[0];
                        if (targetField) {
                            setFieldError(targetField, 'Bạn đã thử quá nhiều lần. Vui lòng chờ 1 phút rồi thử lại.');
                            targetField.focus();
                        }
                        return;
                    }

                    // Other error message
                    if (data && data.message) {
                        const targetField = form.querySelector('[name="password"]') || fields[0];
                        if (targetField) {
                            setFieldError(targetField, data.message);
                            targetField.focus();
                        }
                    } else {
                        const targetField = form.querySelector('[name="password"]') || fields[0];
                        if (targetField) {
                            setFieldError(targetField, 'Thông tin chưa chính xác. Vui lòng kiểm tra lại.');
                            targetField.focus();
                        }
                    }
                } catch (err) {
                    console.error('Auth request error:', err);
                    const firstField = fields[0];
                    if (firstField) {
                        setFieldError(firstField, 'Không thể kết nối đến máy chủ. Vui lòng thử lại.');
                    }
                } finally {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = origBtnText;
                    }
                }
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
