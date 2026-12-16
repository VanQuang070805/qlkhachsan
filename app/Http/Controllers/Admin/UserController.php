<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AccountLockedMail;
use App\Mail\AccountUpdatedMail;
use App\Mail\ReceptionistAccountMail;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('fullname', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $roleId = Role::where('slug', $request->role)->value('id');
            $query->where(function ($roleQuery) use ($request, $roleId) {
                $roleQuery->where('role_id', $roleId ?? 0);
                if (in_array($request->role, ['admin', 'receptionist', 'customer'], true)) {
                    $roleQuery->orWhere(fn ($legacy) => $legacy->whereNull('role_id')->where('role', $request->role));
                }
            });
        }

        if ($request->filled('verified')) {
            $query->where('verified', $request->verified);
        }

        $users = $query->with('assignedRole')
            ->select(['id', 'username', 'fullname', 'email', 'phone', 'role', 'role_id', 'verified', 'created_at'])
            ->orderBy('id', 'desc')->paginate(10)->withQueryString();

        $roles = Role::orderBy('name')->get();

        return view('admin.users.index', compact('users', 'roles'));
    }

    public function create()
    {
        return view('admin.users.create', ['roles' => Role::where('slug', '<>', 'customer')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->email))]);
        $roles = Role::where('slug', '<>', 'customer')->get()->keyBy('slug');
        $validated = $request->validate([
            'username' => 'required|string|max:50|unique:users,username',
            'password' => ['required', 'confirmed', 'string', 'min:6'],
            'fullname' => 'required|string|max:150',
            'email' => 'required|email|max:150|unique:users,email',
            'phone' => ['nullable', 'regex:/^[0-9]{7,15}$/'],
            'role' => ['required', 'string', Rule::in($roles->keys()->all())],
        ], [
            'fullname.required' => 'Vui lòng nhập họ và tên.',
            'username.required' => 'Vui lòng nhập tên đăng nhập.',
            'username.unique' => 'Tên đăng nhập này đã tồn tại trong hệ thống (bao gồm tài khoản đã ngừng hoạt động).',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email chưa đúng định dạng.',
            'email.unique' => 'Email này đã được sử dụng bởi tài khoản khác.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có tối thiểu 6 ký tự.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
            'phone.regex' => 'Số điện thoại chỉ được chứa 7–15 chữ số.',
            'role.required' => 'Vui lòng chọn vai trò.',
            'role.in' => 'Vai trò được chọn không hợp lệ.',
        ]);

        $assignedRole = $roles->get($validated['role']);
        $accessRole = $assignedRole->slug === 'admin' ? 'admin' : 'receptionist';
        $isVerified = $request->has('verified') ? $request->boolean('verified') : true;
        $user = DB::transaction(function () use ($validated, $assignedRole, $accessRole, $isVerified): User {
            return User::create([
                'username' => $validated['username'],
                'password' => Hash::make($validated['password']),
                'fullname' => $validated['fullname'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'role' => $accessRole,
                'role_id' => $assignedRole->id,
                'verified' => $isVerified ? 1 : 0,
            ]);
        });

        if ($accessRole === 'receptionist') {
            try {
                Mail::to($user->email)->send(new ReceptionistAccountMail($user->fullname, $user->username, $assignedRole->name));
            } catch (\Throwable $e) {
                Log::warning('Internal account notification failed', ['user_id' => $user->id, 'exception' => get_class($e)]);
            }
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'Tạo tài khoản thành công!');
    }

    public function edit(User $user)
    {
        if ($user->isCustomer()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Quản trị viên không có quyền chỉnh sửa thông tin hoặc mật khẩu của khách hàng.');
        }

        $roles = Role::where('slug', '<>', 'customer')->orderBy('name')->get();

        return view('admin.users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, User $user)
    {
        if ($user->isCustomer()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Quản trị viên không có quyền chỉnh sửa thông tin hoặc mật khẩu của khách hàng.',
                ], 403);
            }

            return redirect()->route('admin.users.index')
                ->with('error', 'Quản trị viên không có quyền chỉnh sửa thông tin hoặc mật khẩu của khách hàng.');
        }

        $request->merge(['email' => mb_strtolower(trim((string) $request->email))]);
        $allowedRoles = Role::where('slug', '<>', 'customer')->pluck('slug')->all();

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50', Rule::unique('users')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', 'string', 'min:6'],
            'fullname' => 'required|string|max:150',
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'regex:/^[0-9]{7,15}$/'],
            'role' => ['required', 'string', Rule::in($allowedRoles)],
        ], [
            'fullname.required' => 'Vui lòng nhập họ và tên.',
            'username.required' => 'Vui lòng nhập tên đăng nhập.',
            'username.unique' => 'Tên đăng nhập này đã tồn tại trong hệ thống.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email chưa đúng định dạng.',
            'email.unique' => 'Email này đã được sử dụng bởi tài khoản khác.',
            'password.min' => 'Mật khẩu mới phải có tối thiểu 6 ký tự.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
            'phone.regex' => 'Số điện thoại chỉ được chứa 7–15 chữ số.',
            'role.required' => 'Vui lòng chọn vai trò.',
            'role.in' => 'Vai trò được chọn không hợp lệ.',
        ]);

        $assignedRole = Role::where('slug', $validated['role'])->firstOrFail();
        $accessRole = $assignedRole->slug === 'admin' ? 'admin' : 'receptionist';

        $data = [
            'username' => $request->username,
            'fullname' => $request->fullname,
            'email' => $request->email,
            'phone' => $request->phone,
            'role' => $accessRole,
            'role_id' => $assignedRole->id,
        ];

        $currentEffectiveRoleId = (int) ($user->role_id ?: Role::where('slug', $user->role)->value('id'));
        $roleChanged = $currentEffectiveRoleId !== (int) $assignedRole->id || $user->role !== $accessRole;
        $passwordChanged = ! empty($validated['password']);
        $credentialsChanged = $passwordChanged || $roleChanged;
        if ($passwordChanged) {
            $data['password'] = Hash::make($validated['password']);
        }

        $actorId = (int) (session('admin_user_id') ?: session('staff_user_id') ?: session('auth_user_id') ?: auth()->id());
        if ($actorId > 0 && $actorId === (int) $user->id && $user->isAdmin() && $assignedRole->slug !== 'admin') {
            return back()->withInput()->with('error', 'Không thể tự hạ quyền tài khoản quản trị đang đăng nhập.');
        }

        $blockedLastAdmin = false;
        DB::transaction(function () use ($user, $data, $roleChanged, $assignedRole, &$blockedLastAdmin): void {
            if ($user->isAdmin() && $user->verified && $assignedRole->slug !== 'admin') {
                $activeAdmins = User::where('role', 'admin')->where('verified', true)->lockForUpdate()->count();
                if ($activeAdmins <= 1) {
                    $blockedLastAdmin = true;
                    return;
                }
            }
            $user->update($data);
            if ($roleChanged) {
                DB::table('user_permissions')->where('user_id', $user->id)->delete();
            }
        });
        if ($blockedLastAdmin) {
            return back()->withInput()->with('error', 'Không thể hạ quyền quản trị viên hoạt động cuối cùng.');
        }
        if ($credentialsChanged) {
            // Never revoke the acting admin's current session (even when editing another user or own password)
            $exceptSessionId = ($actorId > 0 && $actorId === (int) $user->id && $roleChanged)
                ? null
                : $request->session()->getId();
            app(\App\Services\SessionRevocationService::class)->revoke($user, $exceptSessionId);
        }

        try {
            Mail::to($user->email)->send(new AccountUpdatedMail(
                $user->fullname,
                $user->username,
                $user->email,
                $user->phone,
                $assignedRole->name
            ));
        } catch (\Throwable $e) {
            Log::warning('Account update notification failed', ['user_id' => $user->id, 'exception' => get_class($e)]);
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'Cập nhật tài khoản thành công!');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Không thể xóa tài khoản đang đăng nhập!');
        }

        $hasActiveBookings = \App\Models\Booking::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'confirmed', 'checked_in'])
            ->exists();

        if ($hasActiveBookings) {
            return back()->with('error', 'Không thể xóa tài khoản này vì khách hàng vẫn còn lịch đặt phòng chưa hoàn thành (chờ xác nhận, đã xác nhận, hoặc đang ở)!');
        }

        $blockedLastAdmin = false;
        DB::transaction(function () use ($user, &$blockedLastAdmin): void {
            if ($user->role === 'admin' && $user->verified) {
                $activeAdmins = User::where('role', 'admin')->where('verified', true)->lockForUpdate()->count();
                if ($activeAdmins <= 1) {
                    $blockedLastAdmin = true;
                    return;
                }
            }
            $user->delete();
        });
        if ($blockedLastAdmin) {
            return back()->with('error', 'Không thể xóa quản trị viên hoạt động cuối cùng.');
        }

        app(\App\Services\SessionRevocationService::class)->revoke($user);

        return redirect()->route('admin.users.index')
            ->with('success', 'Đã ngừng hoạt động tài khoản và giữ lại lịch sử liên quan.');
    }

    public function toggleVerified(User $user)
    {
        $actorId = (int) (session('admin_user_id') ?: session('staff_user_id') ?: session('auth_user_id') ?: auth()->id());
        if ($actorId > 0 && (int) $user->id === $actorId) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể khóa tài khoản đang đăng nhập!',
            ], 409);
        }

        $blockedLastAdmin = false;
        DB::transaction(function () use ($user, &$blockedLastAdmin): void {
            $lockedUser = User::lockForUpdate()->findOrFail($user->id);
            if ($lockedUser->role === 'admin' && $lockedUser->verified) {
                $activeAdmins = User::where('role', 'admin')->where('verified', true)->lockForUpdate()->count();
                if ($activeAdmins <= 1) {
                    $blockedLastAdmin = true;
                    return;
                }
            }
            $lockedUser->update(['verified' => ! $lockedUser->verified]);
        });
        if ($blockedLastAdmin) {
            return response()->json(['success' => false, 'message' => 'Không thể khóa quản trị viên hoạt động cuối cùng.'], 409);
        }

        $user->refresh();
        if (! $user->verified) {
            app(\App\Services\SessionRevocationService::class)->revoke($user);
        }

        try {
            Mail::to($user->email)->send(new AccountLockedMail($user->fullname, ! $user->verified));
        } catch (\Throwable $e) {
            Log::warning('Account status notification failed', ['user_id' => $user->id, 'exception' => get_class($e)]);
        }

        return response()->json([
            'success' => true,
            'verified' => $user->verified,
            'message' => $user->verified ? 'Đã mở khóa tài khoản!' : 'Đã khóa tài khoản!',
        ]);
    }
}
