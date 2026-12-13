<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password;
use Illuminate\Database\QueryException;

class AuthController extends Controller
{
    // ──────────────────────────────────────────────────────────
    // Đăng nhập
    // ──────────────────────────────────────────────────────────

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ], ['email.required' => 'Vui lòng nhập email.', 'email.email' => 'Email chưa đúng định dạng.', 'password.required' => 'Vui lòng nhập mật khẩu.']);

        $email = mb_strtolower(trim($request->input('email', '')));
        $user = User::where('role', 'customer')->whereRaw('LOWER(email) = ?', [$email])->first();
        $passwordMatches = Hash::check(
            $request->input('password', ''),
            $user?->password ?? '$2y$12$0hJ6Kpv2spWbD3i3U5L1ueYB0vU/1m0hO9uCl0KD6jMkbRr9W5JxS'
        );
        if (!$user || !$passwordMatches) {
            $message = 'Email hoặc mật khẩu không chính xác.';
            if ($request->expectsJson()) return response()->json(['errors' => ['email' => [$message]]], 422);
            return back()->withInput(['email' => $email])->withErrors(['email' => $message]);
        }

        // Chặn người dùng bị khóa tài khoản
        $isLocked = ($user->role !== 'customer' && !$user->verified) || ($user->role === 'customer' && !$user->verified && !$user->otp_code);
        if ($isLocked) {
            if ($request->expectsJson()) {
                return response()->json([
                    'errors' => ['email' => ['Tài khoản chưa sẵn sàng để đăng nhập.']]
                ], 422);
            }
            return back()->withInput(['email' => $email])
                ->withErrors(['email' => 'Tài khoản chưa sẵn sàng để đăng nhập.']);
        }

        if (!$user->isVerified()) {
            // Lưu email để trang verify dùng lại
            session(['pending_verify_email' => $user->email]);
            $verifyMsg = 'Tài khoản chưa được xác thực. Vui lòng nhập mã OTP.';
            if ($request->expectsJson()) {
                session()->flash('error', $verifyMsg);
                return response()->json([
                    'success' => true,
                    'redirect' => route('verify'),
                ]);
            }
            return redirect()->route('verify')->with('error', $verifyMsg);
        }

        $remember = $request->boolean('remember');
        $this->loginUser($user, $remember);
        $fallback = route('home');

        if ($request->expectsJson()) {
            $redirectUrl = session()->pull('url.intended', $fallback);
            $jsonRes = response()->json([
                'success' => true,
                'redirect' => $redirectUrl,
            ]);
            if ($remember) $jsonRes->withCookie(cookie('royal_remembered_email', $user->email, 60 * 24 * 30, '/', null, $request->isSecure(), true, false, 'lax'));
            else $jsonRes->withoutCookie('royal_remembered_email');
            return $jsonRes;
        }

        $response = redirect()->intended($fallback);

        return $remember
            ? $response->withCookie(cookie('royal_remembered_email', $user->email, 60 * 24 * 30, '/', null, $request->isSecure(), true, false, 'lax'))
            : $response->withoutCookie('royal_remembered_email');
    }

    // ──────────────────────────────────────────────────────────
    // Đăng ký
    // ──────────────────────────────────────────────────────────

    public function showRegister()
    {
        return view('auth.register');
    }

    public function account()
    {
        $user = auth()->user();
        $stayedCount = (int) $user->bookings()
            ->whereIn('status', ['checked_in', 'completed'])
            ->count();

        return view('auth.account', [
            'user' => $user,
            'stayedCount' => $stayedCount,
        ]);
    }

    public function updateAccount(Request $request)
    {
        $user = auth()->user();
        $request->merge([
            'fullname' => preg_replace('/\s+/u', ' ', trim((string) $request->input('fullname', ''))),
            'email' => mb_strtolower(trim((string) $request->input('email', $user->email))),
            'phone' => trim((string) $request->input('phone', '')),
        ]);
        $validated = $request->validate([
            'fullname' => 'required|string|min:2|max:200',
            'email' => ['required', 'email', 'max:200', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['required', 'regex:/^0[0-9]{9}$/'],
        ], [
            'fullname.required' => 'Vui lòng nhập họ và tên.',
            'fullname.min' => 'Họ và tên cần có ít nhất 2 ký tự.',
            'fullname.max' => 'Họ và tên không được vượt quá 200 ký tự.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email chưa đúng định dạng.',
            'email.unique' => 'Email này đã được sử dụng.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex' => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 0.',
        ]);

        if ($validated['email'] !== mb_strtolower((string) $user->email)) {
            return back()->withInput()->withErrors(['email' => 'Đổi email cần xác minh lại. Chức năng này hiện chưa được bật.']);
        }

        $user->update([
            'fullname' => $validated['fullname'],
            'phone' => $validated['phone'],
        ]);

        $syncedCustomer = [
            'id'       => $user->id,
            'fullname' => $user->fullname,
            'email'    => $user->email,
            'phone'    => $user->phone,
            'role'     => $user->role,
            'verified' => $user->verified,
        ];
        session([
            'customer_user' => $syncedCustomer,
            'user'          => $syncedCustomer,
        ]);

        return back()->with('success', 'Thông tin cá nhân đã được cập nhật.');
    }

    public function register(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->email))]);
        $request->validate([
            'name'     => 'required|string|min:2|max:200',
            'email'    => 'required|email',
            'phone'    => ['required', 'regex:/^0[0-9]{9}$/'],
            'password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'name.min' => 'Họ và tên cần có ít nhất 2 ký tự.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email chưa đúng định dạng.',
            'email.unique' => 'Email này đã được sử dụng.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex' => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 0.',
            'password.required' => 'Vui lòng tạo mật khẩu.',
            'password.min' => 'Mật khẩu cần có ít nhất 10 ký tự.',
            'password.mixed' => 'Mật khẩu phải có ít nhất một chữ hoa và một chữ thường.',
            'password.numbers' => 'Mật khẩu phải có ít nhất một chữ số.',
            'password.confirmed' => 'Mật khẩu xác nhận chưa trùng khớp.',
        ]);

        $email = mb_strtolower(trim($request->email));
        $deliverabilityError = app(\App\Services\EmailDeliverabilityService::class)->validateRealEmail($email);
        if ($deliverabilityError !== null) {
            throw ValidationException::withMessages(['email' => $deliverabilityError]);
        }

        $existing = User::withTrashed()->whereRaw('LOWER(email) = ?', [$email])->first();
        if ($existing) {
            if (!$existing->trashed() && $existing->role === 'customer' && ! $existing->verified && $existing->otp_code) {
                session(['pending_verify_email' => $existing->email]);
                session()->flash('success', 'Tài khoản đang chờ xác thực. Vui lòng nhập OTP hoặc yêu cầu gửi lại mã.');

                return $request->expectsJson()
                    ? response()->json(['success' => true, 'redirect' => route('verify')])
                    : redirect()->route('verify');
            }

            throw ValidationException::withMessages(['email' => 'Email này đã được sử dụng.']);
        }

        [$otp, $expiresAt] = $this->generateOtp();

        try {
            $user = User::create([
                'username'       => $email,
                'fullname'       => $request->name,
                'email'          => $email,
                'phone'          => $request->phone,
                'password'       => Hash::make($request->password),
                'role'           => 'customer',
                'verified'       => false,
                'otp_code'       => Hash::make($otp),
                'otp_expires_at' => $expiresAt,
            ]);
        } catch (QueryException $exception) {
            if (in_array((string) $exception->getCode(), ['23000', '23505'], true)) {
                throw ValidationException::withMessages([
                    'email' => 'Email này vừa được sử dụng. Vui lòng đăng nhập hoặc xác thực tài khoản đã tạo.',
                ]);
            }

            throw $exception;
        }
        session(['pending_verify_email' => $user->email, 'last_otp_sent' => time()]);
        session()->forget('verify_otp_attempts');

        $this->scheduleOtpEmail($user, $otp, 'Xác thực tài khoản Rosaliza Hotel');
        session()->flash('success', 'Đăng ký thành công! Mã OTP sẽ được gửi đến ' . $user->email . '.');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => route('verify'),
            ]);
        }

        return redirect()->route('verify');
    }

    // ──────────────────────────────────────────────────────────
    // Xác thực tài khoản qua OTP
    // ──────────────────────────────────────────────────────────

    public function showVerify()
    {
        $email = session('pending_verify_email');

        if (!$email) {
            return redirect()->route('login');
        }

        if (! app()->runningUnitTests()) {
            $mailError = \Illuminate\Support\Facades\Cache::pull('rosaliza:otp_mail_error:'.mb_strtolower($email));
            if (is_string($mailError) && $mailError !== '') {
                session()->now('error', $mailError);
            }
        }

        return view('auth.verify_account', compact('email'));
    }

    public function verify(Request $request)
    {
        $request->validate([
            'otp' => 'required|string|size:6',
        ]);

        $email = session('pending_verify_email');
        $user  = User::where('email', $email)->first();

        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Phiên xác thực không hợp lệ. Vui lòng đăng ký lại.',
                    'redirect' => route('register')
                ], 422);
            }
            return redirect()->route('register')
                ->with('error', 'Phiên xác thực không hợp lệ. Vui lòng đăng ký lại.');
        }

        if (!$user->verified && !$user->otp_code) {
            session()->forget('pending_verify_email');
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.',
                    'redirect' => route('login')
                ], 422);
            }
            return redirect()->route('login')
                ->with('error', 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.');
        }

        if ($user->otp_expires_at && Carbon::now()->greaterThan($user->otp_expires_at)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Mã OTP đã hết hạn. Vui lòng yêu cầu gửi lại.',
                    'errors' => ['otp' => ['Mã OTP đã hết hạn. Vui lòng yêu cầu gửi lại.']]
                ], 422);
            }
            return back()->with('error', 'Mã OTP đã hết hạn. Vui lòng yêu cầu gửi lại.');
        }

        if (!$user->otp_code || !Hash::check($request->otp, $user->otp_code)) {
            $attempts = (int) session('verify_otp_attempts', 0) + 1;
            session(['verify_otp_attempts' => $attempts]);
            if ($attempts >= 5) {
                $user->update(['otp_expires_at' => Carbon::now()->subSecond()]);
                session()->forget('verify_otp_attempts');
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Bạn đã nhập sai quá 5 lần. Mã OTP hiện tại đã hết hiệu lực, vui lòng yêu cầu gửi lại mã mới.',
                        'errors' => ['otp' => ['Bạn đã nhập sai quá 5 lần. Mã OTP hiện tại đã hết hiệu lực, vui lòng yêu cầu gửi lại mã mới.']]
                    ], 422);
                }
                return back()->with('error', 'Bạn đã nhập sai quá 5 lần. Mã OTP hiện tại đã hết hiệu lực, vui lòng yêu cầu gửi lại mã mới.');
            }
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Mã OTP không đúng. Vui lòng thử lại.',
                    'errors' => ['otp' => ['Mã OTP không đúng. Vui lòng thử lại.']]
                ], 422);
            }
            return back()->with('error', 'Mã OTP không đúng. Vui lòng thử lại.');
        }

        $user->update([
            'verified'       => true,
            'otp_code'       => null,
            'otp_expires_at' => null,
        ]);

        session()->forget('pending_verify_email');
        $this->loginUser($user);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => redirect()->intended(route('home'))->getTargetUrl()
            ]);
        }

        return redirect()->intended(route('home'))
            ->with('success', 'Tài khoản đã được xác thực. Chào mừng, ' . $user->fullname . '!');
    }

    // ──────────────────────────────────────────────────────────
    // Quên mật khẩu
    // ──────────────────────────────────────────────────────────

    public function showForgot()
    {
        return view('auth.forgot_password');
    }

    public function sendReset(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->email))]);
        $request->validate([
            'email' => 'required|email',
        ]);

        session()->forget(['reset_email', 'reset_verified', 'reset_verified_at', 'reset_otp_attempts']);
        $user = User::where('role', 'customer')->where('email', $request->email)->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => 'Email này chưa được đăng ký tài khoản khách hàng. Vui lòng kiểm tra lại.',
            ]);
        }

        $isLocked = ! $user->verified && ! $user->otp_code;
        if ($isLocked) {
            throw ValidationException::withMessages([
                'email' => 'Tài khoản này đã bị khóa. Vui lòng liên hệ quản trị viên.',
            ]);
        }

        if (! $user->verified) {
            session(['verify_email' => $user->email]);
            throw ValidationException::withMessages([
                'email' => 'Tài khoản chưa xác thực OTP đăng ký. Vui lòng hoàn tất xác thực email trước khi đặt lại mật khẩu.',
            ]);
        }

        session(['reset_email' => $user->email, 'last_otp_sent' => time()]);
        [$otp, $expiresAt] = $this->generateOtp();

        $user->update([
            'otp_code'       => Hash::make($otp),
            'otp_expires_at' => $expiresAt,
        ]);

        $this->scheduleOtpEmail($user, $otp, 'Đặt lại mật khẩu Rosaliza Hotel');

        session()->flash('success', 'Mã OTP khôi phục mật khẩu đã được gửi đến ' . $user->email . '.');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => route('password.verify-otp'),
            ]);
        }

        return redirect()->route('password.verify-otp');
    }

    // ──────────────────────────────────────────────────────────
    // Xác thực OTP đặt lại mật khẩu
    // ──────────────────────────────────────────────────────────

    public function showVerifyOtp()
    {
        $email = session('reset_email');
        if (! $email) {
            return redirect()->route('password.forgot');
        }

        if (! app()->runningUnitTests()) {
            $mailError = \Illuminate\Support\Facades\Cache::pull('rosaliza:otp_mail_error:'.mb_strtolower($email));
            if (is_string($mailError) && $mailError !== '') {
                session()->now('error', $mailError);
            }
        }

        return view('auth.verify_reset_otp', compact('email'));
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => 'required|string|size:6',
        ]);

        $email = session('reset_email');
        $user  = User::where('role', 'customer')->where('email', $email)->first();

        if ($user && $user->otp_expires_at && Carbon::now()->greaterThan($user->otp_expires_at)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Mã OTP đã hết hạn. Vui lòng yêu cầu gửi lại.',
                    'errors' => ['otp' => ['Mã OTP đã hết hạn. Vui lòng yêu cầu gửi lại.']]
                ], 422);
            }
            return back()->with('error', 'Mã OTP đã hết hạn. Vui lòng yêu cầu gửi lại.');
        }

        if (!$user || !$user->otp_code || !Hash::check($request->otp, $user->otp_code)) {
            $attempts = (int) session('reset_otp_attempts', 0) + 1;
            session(['reset_otp_attempts' => $attempts]);
            if ($user && $attempts >= 5) {
                $user->update(['otp_expires_at' => Carbon::now()->subSecond()]);
                session()->forget('reset_otp_attempts');
            }
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Mã OTP không đúng.',
                    'errors' => ['otp' => ['Mã OTP không đúng.']]
                ], 422);
            }
            return back()->with('error', 'Mã OTP không đúng.');
        }

        // Xác nhận OTP hợp lệ → cho phép đặt lại mật khẩu
        session(['reset_verified' => $user->id, 'reset_verified_at' => now()->timestamp]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => route('password.reset')
            ]);
        }

        return redirect()->route('password.reset');
    }

    // ──────────────────────────────────────────────────────────
    // Đặt lại mật khẩu
    // ──────────────────────────────────────────────────────────

    public function showReset()
    {
        if (!session('reset_email') || !session('reset_verified')) {
            return redirect()->route('password.forgot');
        }

        return view('auth.reset_password');
    }

    public function reset(Request $request)
    {
        if ($request->filled('password') && $request->filled('password_confirmation')
            && $request->password !== $request->password_confirmation) {
            throw ValidationException::withMessages([
                'password_confirmation' => 'Mật khẩu xác nhận không khớp.',
            ]);
        }

        $request->validate([
            'password'              => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()],
            'password_confirmation' => 'required|string',
        ], [
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
        ]);

        $email = session('reset_email');
        $user  = User::where('role', 'customer')->where('email', $email)->first();

        if (!$user || (int) session('reset_verified') !== (int) $user->id || now()->timestamp - (int) session('reset_verified_at', 0) > 600) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Phiên đặt lại mật khẩu không hợp lệ.',
                    'errors' => ['password' => ['Phiên đặt lại mật khẩu đã hết hạn. Vui lòng yêu cầu OTP mới.']],
                    'redirect' => route('password.forgot'),
                ], 422);
            }
            return redirect()->route('password.forgot')
                ->with('error', 'Phiên đặt lại mật khẩu không hợp lệ.');
        }

        $user->update([
            'password'       => Hash::make($request->password),
            'otp_code'       => null,
            'otp_expires_at' => null,
        ]);
        app(\App\Services\SessionRevocationService::class)->revoke($user);
        \Illuminate\Support\Facades\Auth::guard('customer')->logout();
        \Illuminate\Support\Facades\Auth::guard('web')->forgetUser();
        session()->forget(['customer_user_id', 'customer_user', 'user_id', 'auth_user_id', 'user']);
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        session()->forget(['reset_email', 'reset_verified', 'reset_verified_at', 'reset_otp_attempts']);

        if ($request->expectsJson()) {
            session()->flash('success', 'Mật khẩu đã được đặt lại thành công. Vui lòng đăng nhập.');
            return response()->json([
                'success' => true,
                'message' => 'Mật khẩu đã được đặt lại thành công. Vui lòng đăng nhập.',
                'redirect' => route('login'),
            ]);
        }

        return redirect()->route('login')->with('success', 'Mật khẩu đã được đặt lại thành công. Vui lòng đăng nhập.');
    }

    // ──────────────────────────────────────────────────────────
    // Đăng xuất
    // ──────────────────────────────────────────────────────────

    public function logout(Request $request)
    {
        try {
            app(\App\Services\Chatbot\LangGraphChatbotService::class)->resetThread($request);
        } catch (\Throwable) {
            // Keep logout resilient even if chatbot reset fails.
        }

        $preservedStaffId = session('staff_user_id');
        $preservedStaffData = session('staff_user');
        $preservedAdminId = session('admin_user_id');
        $preservedAdminData = session('admin_user');

        \Illuminate\Support\Facades\Auth::guard('customer')->logout();

        if ($preservedStaffId && ($staffUser = User::whereIn('role', ['receptionist', 'admin'])->find($preservedStaffId))) {
            session()->forget(['customer_user_id', 'customer_user', 'user_id', 'auth_user_id', 'user']);
            $request->session()->regenerate();
            $request->session()->regenerateToken();
            \Illuminate\Support\Facades\Auth::guard('staff')->login($staffUser);
            if ($staffUser->isAdmin()) {
                \Illuminate\Support\Facades\Auth::guard('admin')->login($staffUser);
                session([
                    'admin_user_id' => $staffUser->id,
                    'admin_user'    => $preservedAdminData ?: $preservedStaffData,
                ]);
            }
            \Illuminate\Support\Facades\Auth::guard('web')->forgetUser();
            session([
                'staff_user_id' => $staffUser->id,
                'staff_user'    => $preservedStaffData,
            ]);
        } else {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login');
    }

    // ──────────────────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────────────────

    /**
     * Ghi thông tin user vào session (dùng chung cho middleware auth.custom / verified.custom).
     */
    private function loginUser(User $user, bool $remember = false): void
    {
        $preservedStaffId = session('staff_user_id');
        $preservedStaffData = session('staff_user');
        $preservedAdminId = session('admin_user_id');
        $preservedAdminData = session('admin_user');

        session()->regenerate();
        auth()->login($user, $remember);
        \Illuminate\Support\Facades\Auth::guard('customer')->login($user, $remember);
        $userData = [
            'id'       => $user->id,
            'fullname' => $user->fullname,
            'email'    => $user->email,
            'phone'    => $user->phone,
            'role'     => $user->role,
            'verified' => $user->verified,
        ];

        if ($user->role === 'customer') {
            session([
                'customer_user_id' => $user->id,
                'customer_user'    => $userData,
            ]);
        } else {
            session([
                'staff_user_id' => $user->id,
                'staff_user'    => $userData,
            ]);
        }

        session([
            'auth_user_id' => $user->id,
            'user_id'      => $user->id,
            'user'         => $userData,
        ]);

        if ($preservedStaffId) {
            session([
                'staff_user_id' => $preservedStaffId,
                'staff_user'    => $preservedStaffData,
            ]);
        }
        if ($preservedAdminId) {
            session([
                'admin_user_id' => $preservedAdminId,
                'admin_user'    => $preservedAdminData,
            ]);
        }
    }

    /**
     * Tạo mã OTP 6 chữ số và thời hạn 10 phút.
     *
     * @return array{string, Carbon}
     */
    private function generateOtp(): array
    {
        $otp       = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = Carbon::now()->addMinutes(10);
        return [$otp, $expiresAt];
    }

    /**
     * Gửi email chứa mã OTP.
     * Dùng Mail::raw để không cần tạo Mailable riêng.
     */
    private function sendOtpEmail(string $toEmail, string $otp, string $subject, ?string $recipientName = null): bool
    {
        try {
            Mail::raw(
                "Mã OTP của bạn là: {$otp}\n\nMã có hiệu lực trong 10 phút.\n\nNếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email này.\n\nTrân trọng,\nRosaliza Hotel",
                function ($message) use ($toEmail, $subject, $otp, $recipientName) {
                    $message->to($toEmail)->subject($subject);
                    if (method_exists($message, 'getSymfonyMessage')) {
                        $message->getSymfonyMessage()->html(view('emails.otp', [
                            'otp' => $otp,
                            'subject' => $subject,
                            'recipientName' => $recipientName,
                        ])->render());
                    }
                }
            );
            \Illuminate\Support\Facades\Cache::forget('rosaliza:otp_mail_error:'.mb_strtolower($toEmail));

            return true;
        } catch (\Throwable $e) {
            logger()->error('OTP delivery failed', [
                'exception' => get_class($e),
                'code' => str_contains($e->getMessage(), '535') ? 'SMTP_535_BAD_CREDENTIALS' : 'SMTP_DELIVERY_ERROR',
            ]);
            if (! app()->runningUnitTests()) {
                $hint = str_contains($e->getMessage(), '535')
                    ? 'Chưa gửi được mã OTP do mật khẩu ứng dụng Gmail (MAIL_PASSWORD) trên máy chủ đã hết hạn hoặc bị từ chối (lỗi SMTP 535). Vui lòng tạo mới Mật khẩu ứng dụng Gmail 16 ký tự trong .env rồi bấm Gửi lại mã.'
                    : 'Máy chủ email tạm thời chưa thể gửi mã OTP. Bạn vui lòng bấm "Gửi lại mã" sau ít giây.';
                \Illuminate\Support\Facades\Cache::put('rosaliza:otp_mail_error:'.mb_strtolower($toEmail), $hint, 180);
            }

            return false;
        }
    }

    public function issueAccountVerificationOtp(User $user): string
    {
        [$otp, $expiresAt] = $this->generateOtp();
        $user->forceFill([
            'otp_code'       => Hash::make($otp),
            'otp_expires_at' => $expiresAt,
        ])->save();

        session(['pending_verify_email' => $user->email, 'last_otp_sent' => time()]);
        session()->forget('verify_otp_attempts');

        $this->scheduleOtpEmail($user, $otp, 'Xác thực tài khoản Rosaliza Hotel');

        return $otp;
    }

    private function scheduleOtpEmail(User $user, string $otp, string $subject): bool
    {
        $delivered = $this->sendOtpEmail($user->email, $otp, $subject, $user->fullname);
        if (! $delivered) {
            Log::warning('OTP email delivery failed.', ['user_id' => $user->id, 'subject' => $subject]);
        }

        return $delivered;
    }

    /**
     * Gửi lại mã OTP xác thực tài khoản đăng ký.
     */
    public function resendVerifyOtp(Request $request)
    {
        $email = session('pending_verify_email');
        if (!$email) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Phiên đã hết hạn. Vui lòng đăng ký lại.'], 422)
                : redirect()->route('register');
        }

        // Giới hạn 1 phút
        $lastSent = session('last_otp_sent', 0);
        if (time() - $lastSent < 60) {
            $seconds = 60 - (time() - $lastSent);
            if ($request->expectsJson()) {
                return response()->json(['message' => "Vui lòng đợi {$seconds} giây nữa mới được gửi lại mã."], 429);
            }
            return redirect()->route('verify')->with('error', "Vui lòng đợi {$seconds} giây nữa mới được gửi lại mã.");
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Tài khoản không tồn tại.'], 422)
                : redirect()->route('register');
        }

        if (!$user->verified && !$user->otp_code) {
            session()->forget('pending_verify_email');
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.'], 422);
            }
            return redirect()->route('login')
                ->with('error', 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.');
        }

        [$otp, $expiresAt] = $this->generateOtp();
        $user->update([
            'otp_code'       => Hash::make($otp),
            'otp_expires_at' => $expiresAt,
        ]);

        $delivered = $this->scheduleOtpEmail($user, $otp, 'Xác thực tài khoản Rosaliza Hotel');
        if (! $delivered && ! app()->runningUnitTests()) {
            $err = \Illuminate\Support\Facades\Cache::pull('rosaliza:otp_mail_error:'.mb_strtolower($user->email))
                ?: 'Không thể gửi email OTP lúc này. Vui lòng kiểm tra cấu hình SMTP máy chủ.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $err], 503);
            }

            return redirect()->route('verify')->with('error', $err);
        }

        session(['last_otp_sent' => time()]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Mã OTP mới sẽ được gửi đến email của bạn.']);
        }

        return redirect()->route('verify')->with('success', 'Mã OTP mới sẽ được gửi đến email của bạn.');
    }

    /**
     * Gửi lại mã OTP đặt lại mật khẩu.
     */
    public function resendResetOtp(Request $request)
    {
        $email = session('reset_email');
        if (!$email) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Phiên đã hết hạn. Vui lòng nhập lại email.'], 422)
                : redirect()->route('password.forgot');
        }

        // Giới hạn 1 phút
        $lastSent = session('last_otp_sent', 0);
        if (time() - $lastSent < 60) {
            $seconds = 60 - (time() - $lastSent);
            if ($request->expectsJson()) {
                return response()->json(['message' => "Vui lòng đợi {$seconds} giây nữa mới được gửi lại mã."], 429);
            }
            return redirect()->route('password.verify-otp')->with('error', "Vui lòng đợi {$seconds} giây nữa mới được gửi lại mã.");
        }

        session()->forget(['reset_verified', 'reset_verified_at']);
        $user = User::where('role', 'customer')->where('email', $email)->first();
        if ($user) {
            $isLocked = ($user->role !== 'customer' && !$user->verified) || ($user->role === 'customer' && !$user->verified && !$user->otp_code);
            if (!$isLocked) {
                [$otp, $expiresAt] = $this->generateOtp();
                $user->update([
                    'otp_code'       => Hash::make($otp),
                    'otp_expires_at' => $expiresAt,
                ]);

                $this->scheduleOtpEmail($user, $otp, 'Đặt lại mật khẩu Rosaliza Hotel');
                session(['last_otp_sent' => time()]);

                if ($request->expectsJson()) {
                    return response()->json(['success' => true, 'message' => 'Nếu email tồn tại, mã OTP mới đã được gửi.']);
                }

                return redirect()->route('password.verify-otp')->with('success', 'Nếu email tồn tại, mã OTP mới đã được gửi.');
            }
        }

        session(['last_otp_sent' => time()]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Nếu email tồn tại, mã OTP mới đã được gửi.']);
        }

        return redirect()->route('password.verify-otp')->with('success', 'Nếu email tồn tại, mã OTP mới đã được gửi.');
    }
}
