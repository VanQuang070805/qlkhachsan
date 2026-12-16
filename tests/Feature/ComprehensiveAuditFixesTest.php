<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Services\StayExtensionService;
use App\Services\SyncOverdueRooms;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ComprehensiveAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_auto_overdue_marks_room_after_30_minutes_or_immediately_when_next_booking_exists_and_resets_on_extension(): void
    {
        $type = RoomType::create([
            'type_name' => 'Suite Overdue Test',
            'price' => 1000000,
            'max_adults' => 2,
            'max_children' => 1,
            'max_guests' => 3,
        ]);

        $roomNoNext = Room::create([
            'room_number' => '301',
            'room_type_id' => $type->id,
            'floor' => 3,
            'status' => Room::STATUS_OCCUPIED,
        ]);

        $roomWithNext = Room::create([
            'room_number' => '302',
            'room_type_id' => $type->id,
            'floor' => 3,
            'status' => Room::STATUS_OCCUPIED,
        ]);

        $checkoutDay = '2026-12-10';

        $bookingNoNext = Booking::create([
            'customer_name' => 'Khach Khong Co Don Ke Tiep',
            'customer_email' => 'nonext@example.test',
            'customer_phone' => '0911222333',
            'check_in' => '2026-12-09',
            'check_out' => $checkoutDay,
            'adult_count' => 2,
            'child_count' => 0,
            'total_price' => 1000000,
            'deposit_amount' => 500000,
            'payment_method' => 'vietqr',
            'payment_status' => 'paid',
            'status' => 'checked_in',
        ]);
        $bookingNoNext->rooms()->attach($roomNoNext->id);

        $bookingWithNext = Booking::create([
            'customer_name' => 'Khach Co Don Ke Tiep',
            'customer_email' => 'withnext@example.test',
            'customer_phone' => '0911222444',
            'check_in' => '2026-12-09',
            'check_out' => $checkoutDay,
            'adult_count' => 2,
            'child_count' => 0,
            'total_price' => 1000000,
            'deposit_amount' => 500000,
            'payment_method' => 'vietqr',
            'payment_status' => 'paid',
            'status' => 'checked_in',
        ]);
        $bookingWithNext->rooms()->attach($roomWithNext->id);

        $upcomingBooking = Booking::create([
            'customer_name' => 'Khach Sap Den',
            'customer_email' => 'upcoming@example.test',
            'customer_phone' => '0911222555',
            'check_in' => $checkoutDay,
            'check_out' => '2026-12-12',
            'adult_count' => 2,
            'child_count' => 0,
            'total_price' => 2000000,
            'deposit_amount' => 1000000,
            'payment_method' => 'vietqr',
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);
        $upcomingBooking->rooms()->attach($roomWithNext->id);

        $sync = app(SyncOverdueRooms::class);

        // 12:05 (5 minutes past 12:00 checkout): room WITH upcoming reservation turns overdue immediately; room WITHOUT stays occupied.
        Carbon::setTestNow(Carbon::parse('2026-12-10 12:05:00', 'Asia/Ho_Chi_Minh'));
        $sync->sync();
        $this->assertSame(Room::STATUS_OCCUPIED, $roomNoNext->fresh()->status);
        $this->assertSame(Room::STATUS_OVERDUE, $roomWithNext->fresh()->status);

        // 12:30 (30 minutes past 12:00 checkout): room WITHOUT upcoming reservation also turns overdue.
        Carbon::setTestNow(Carbon::parse('2026-12-10 12:30:00', 'Asia/Ho_Chi_Minh'));
        $sync->sync();
        $this->assertSame(Room::STATUS_OVERDUE, $roomNoNext->fresh()->status);

        // When staff extends bookingNoNext by 2 hours (new due_at = 14:00 > 12:30), room resets to occupied.
        app(StayExtensionService::class)->extend($bookingNoNext->id, 'hours', 2, true);
        $this->assertSame(Room::STATUS_OCCUPIED, $roomNoNext->fresh()->status);
    }

    public function test_customer_can_return_from_payment_page_to_edit_pending_booking_without_self_blocking(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00', 'Asia/Ho_Chi_Minh'));

        $customer = User::create([
            'username' => 'cust_edit_hold',
            'fullname' => 'Khach Ban Dau',
            'email' => 'cust-hold@example.test',
            'phone' => '0912345678',
            'password' => Hash::make('secret123'),
            'role' => 'customer',
            'verified' => true,
        ]);

        $type = RoomType::create([
            'type_name' => 'Deluxe Hold Edit',
            'price' => 800000,
            'max_adults' => 2,
            'max_children' => 0,
            'max_guests' => 2,
        ]);
        $room = Room::create([
            'room_number' => '205',
            'room_type_id' => $type->id,
            'floor' => 2,
            'status' => Room::STATUS_AVAILABLE,
        ]);

        $session = [
            'customer_user_id' => $customer->id,
            'user_id' => $customer->id,
            'customer_user' => ['id' => $customer->id, 'fullname' => $customer->fullname, 'email' => $customer->email, 'phone' => $customer->phone, 'role' => 'customer', 'verified' => true],
            'user' => ['id' => $customer->id, 'fullname' => $customer->fullname, 'email' => $customer->email, 'phone' => $customer->phone, 'role' => 'customer', 'verified' => true],
        ];

        $storeResp = $this->withSession($session)->actingAs($customer)->post(route('booking.store'), [
            'room_ids' => [$room->id],
            'check_in' => '2026-12-05',
            'check_out' => '2026-12-07',
            'adult_count' => 2,
            'child_count' => 0,
            'customer_name' => 'Khach Ban Dau',
            'customer_email' => 'cust-hold@example.test',
            'customer_phone' => '0912345678',
        ]);

        $booking = Booking::firstOrFail();
        $storeResp->assertRedirect(route('payment.form', $booking->id));

        // Payment page includes booking_id in the edit link.
        $this->withSession($session)->actingAs($customer)->get(route('payment.form', $booking->id))
            ->assertOk()
            ->assertSee('booking_id=' . $booking->id, false);

        // Revisiting booking.create with booking_id succeeds instead of self-blocking.
        $this->withSession($session)->actingAs($customer)->get(route('booking.create', [
            'room_ids' => [$room->id],
            'check_in' => '2026-12-05',
            'check_out' => '2026-12-07',
            'adults' => 2,
            'children' => 0,
            'booking_id' => $booking->id,
        ]))->assertOk()->assertSee('name="booking_id" value="' . $booking->id . '"', false);

        // Submitting updated guest info updates the same pending booking in place.
        $updateResp = $this->withSession($session)->actingAs($customer)->post(route('booking.store'), [
            'booking_id' => $booking->id,
            'room_ids' => [$room->id],
            'check_in' => '2026-12-05',
            'check_out' => '2026-12-07',
            'adult_count' => 2,
            'child_count' => 0,
            'customer_name' => 'Khach Da Cap Nhat',
            'customer_email' => 'updated-hold@example.test',
            'customer_phone' => '0987654321',
        ]);

        $updateResp->assertRedirect(route('payment.form', $booking->id));
        $this->assertSame(1, Booking::count());
        $this->assertSame('Khach Da Cap Nhat', $booking->fresh()->customer_name);
        $this->assertSame('0987654321', $booking->fresh()->customer_phone);
    }

    public function test_vnpay_invalid_signature_parses_integer_booking_id_and_otp_five_wrong_attempts_allows_resend(): void
    {
        $customer = User::create([
            'username' => 'otp_user_test',
            'fullname' => 'OTP User',
            'email' => 'otp-user@example.test',
            'phone' => '0911000111',
            'password' => Hash::make('secret123'),
            'role' => 'customer',
            'verified' => false,
            'otp_code' => Hash::make('123456'),
            'otp_expires_at' => now()->addMinutes(5),
        ]);

        $booking = Booking::create([
            'user_id' => $customer->id,
            'customer_name' => 'VNPay Test',
            'customer_email' => 'otp-user@example.test',
            'customer_phone' => '0911000111',
            'check_in' => '2026-12-15',
            'check_out' => '2026-12-16',
            'adult_count' => 1,
            'child_count' => 0,
            'total_price' => 500000,
            'deposit_amount' => 250000,
            'status' => 'pending',
            'payment_status' => 'pending',
        ]);

        // vnp_TxnRef contains string composite reference "ID_deposit_TIMESTAMP"
        $this->get(route('webhook.vnpay.return', [
            'vnp_TxnRef' => $booking->id . '_deposit_1700000000',
            'vnp_SecureHash' => 'invalid_signature',
        ]))->assertRedirect(route('payment.error', $booking->id));

        // 5 wrong OTP attempts expire the OTP without falsely triggering permanent admin-lockout.
        for ($i = 1; $i <= 5; $i++) {
            $resp = $this->withSession(['pending_verify_email' => $customer->email])
                ->postJson('/verify', ['otp' => '000000']);
            $resp->assertStatus(422);
        }

        $this->assertNotNull($customer->fresh()->otp_code);
        $this->assertTrue($customer->fresh()->otp_expires_at->isPast());

        // Attempting a 6th submit tells the user OTP is expired (not "locked by administrator").
        $sixth = $this->withSession(['pending_verify_email' => $customer->email])
            ->postJson('/verify', ['otp' => '123456']);
        $sixth->assertStatus(422)->assertJsonFragment([
            'message' => 'Mã OTP đã hết hạn. Vui lòng yêu cầu gửi lại.',
        ]);
    }

    public function test_reports_csv_export_includes_details_for_admin_and_omits_customer_pii_for_staff(): void
    {
        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Quản trị viên']);
        $staffRole = Role::firstOrCreate(['slug' => 'receptionist'], ['name' => 'Lễ tân']);

        $admin = User::create([
            'username' => 'csv_admin',
            'fullname' => 'CSV Admin',
            'email' => 'csv-admin@example.test',
            'password' => Hash::make('123456'),
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'verified' => true,
        ]);

        $staff = User::create([
            'username' => 'csv_staff',
            'fullname' => 'CSV Staff',
            'email' => 'csv-staff@example.test',
            'password' => Hash::make('123456'),
            'role' => 'receptionist',
            'role_id' => $staffRole->id,
            'verified' => true,
        ]);
        \Illuminate\Support\Facades\DB::table('user_permissions')->insert([
            ['user_id' => $staff->id, 'permission_key' => User::PERMISSIONS_CONFIGURED_MARKER],
            ['user_id' => $staff->id, 'permission_key' => 'rp_view_reports'],
        ]);

        $type = RoomType::create([
            'type_name' => 'Export Test Type',
            'price' => 900000,
            'max_adults' => 2,
            'max_children' => 0,
            'max_guests' => 2,
        ]);
        $room = Room::create([
            'room_number' => '401',
            'room_type_id' => $type->id,
            'floor' => 4,
            'status' => Room::STATUS_AVAILABLE,
        ]);

        $booking = Booking::create([
            'customer_name' => 'Khach Bi Mat PII',
            'customer_email' => 'secret-pii@example.test',
            'customer_phone' => '0933444555',
            'check_in' => '2026-12-02',
            'check_out' => '2026-12-04',
            'adult_count' => 2,
            'child_count' => 0,
            'total_price' => 1800000,
            'deposit_amount' => 900000,
            'payment_method' => 'vietqr',
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);
        $booking->rooms()->attach($room->id);

        $adminCsv = $this->withSession([
            'admin_user_id' => $admin->id,
            'user_id' => $admin->id,
            'admin_user' => ['id' => $admin->id, 'role' => 'admin', 'verified' => true],
            'user' => ['id' => $admin->id, 'role' => 'admin', 'verified' => true],
        ])->actingAs($admin)->get(route('admin.reports.export'))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('BÁO CÁO THỐNG KÊ VẬN HÀNH ROSALIZA HOTEL', $adminCsv);
        $this->assertStringContainsString('Khach Bi Mat PII', $adminCsv);
        $this->assertStringContainsString('0933444555', $adminCsv);

        $this->flushSession();

        $staffCsv = $this->withSession([
            'staff_user_id' => $staff->id,
            'user_id' => $staff->id,
            'staff_user' => ['id' => $staff->id, 'role' => 'receptionist', 'verified' => true],
            'user' => ['id' => $staff->id, 'role' => 'receptionist', 'verified' => true],
        ])->actingAs($staff)->get(route('staff.reports.export'))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('BÁO CÁO THỐNG KÊ VẬN HÀNH ROSALIZA HOTEL', $staffCsv);
        $this->assertStringNotContainsString('Khach Bi Mat PII', $staffCsv);
        $this->assertStringNotContainsString('0933444555', $staffCsv);
    }

    public function test_customer_can_submit_multiple_reviews_and_eligible_cancellation_requires_and_displays_bank_refund_info_to_staff(): void
    {
        $customer = User::create([
            'username' => 'multi_review_cust',
            'fullname' => 'Nguyen Thi Lan',
            'email' => 'lan-review@example.test',
            'phone' => '0912000999',
            'password' => Hash::make('secret123'),
            'role' => 'customer',
            'verified' => true,
        ]);

        $staffRole = Role::firstOrCreate(['slug' => 'receptionist'], ['name' => 'Lễ tân']);
        $staff = User::create([
            'username' => 'refund_staff_check',
            'fullname' => 'Staff Refund',
            'email' => 'refund-staff-check@example.test',
            'password' => Hash::make('123456'),
            'role' => 'receptionist',
            'role_id' => $staffRole->id,
            'verified' => true,
        ]);
        \Illuminate\Support\Facades\DB::table('user_permissions')->insert([
            ['user_id' => $staff->id, 'permission_key' => User::PERMISSIONS_CONFIGURED_MARKER],
            ['user_id' => $staff->id, 'permission_key' => 'tn_refund'],
        ]);

        $type = RoomType::create([
            'type_name' => 'Premier Suite',
            'price' => 1500000,
            'max_adults' => 2,
            'max_children' => 1,
            'max_guests' => 3,
        ]);
        $room = Room::create([
            'room_number' => '501',
            'room_type_id' => $type->id,
            'floor' => 5,
            'status' => Room::STATUS_AVAILABLE,
        ]);

        $completedBooking = Booking::create([
            'user_id' => $customer->id,
            'customer_name' => 'Nguyen Thi Lan',
            'customer_email' => 'lan-review@example.test',
            'customer_phone' => '0912000999',
            'check_in' => '2026-11-10',
            'check_out' => '2026-11-12',
            'adult_count' => 2,
            'child_count' => 0,
            'total_price' => 3000000,
            'deposit_amount' => 1500000,
            'payment_method' => 'vietqr',
            'payment_status' => 'paid',
            'status' => 'completed',
        ]);
        $completedBooking->rooms()->attach($room->id);

        $custSession = [
            'customer_user_id' => $customer->id,
            'user_id' => $customer->id,
            'customer_user' => ['id' => $customer->id, 'role' => 'customer', 'verified' => true],
            'user' => ['id' => $customer->id, 'role' => 'customer', 'verified' => true],
        ];

        // Customer can submit exactly 1 review per completed booking & room type to prevent spam.
        $this->withSession($custSession)->actingAs($customer)
            ->get(route('reviews.create', ['booking_id' => $completedBooking->id, 'room_type_id' => $type->id]))
            ->assertOk();

        $this->withSession($custSession)->actingAs($customer)
            ->post(route('reviews.store'), [
                'booking_id' => $completedBooking->id,
                'room_type_id' => $type->id,
                'rating' => 5,
                'comment' => 'Đánh giá lần đầu rất hài lòng.',
            ])->assertRedirect(route('rooms.detail', $type->id))
            ->assertSessionHas('success');

        // Re-opening review form or submitting again on the same booking is blocked.
        $this->withSession($custSession)->actingAs($customer)
            ->get(route('reviews.create', ['booking_id' => $completedBooking->id, 'room_type_id' => $type->id]))
            ->assertRedirect(route('rooms.detail', $type->id))
            ->assertSessionHas('error');

        $this->withSession($custSession)->actingAs($customer)
            ->post(route('reviews.store'), [
                'booking_id' => $completedBooking->id,
                'room_type_id' => $type->id,
                'rating' => 4,
                'comment' => 'Thử gửi đánh giá lần 2.',
            ])->assertRedirect(route('rooms.detail', $type->id))
            ->assertSessionHas('error');

        $this->assertSame(1, \App\Models\Review::where('booking_id', $completedBooking->id)->count());

        // Booking history shows "Đã đánh giá" (without star suffix) instead of review CTA.
        $this->withSession($custSession)->actingAs($customer)
            ->get(route('booking.mine', ['status' => 'completed']))
            ->assertOk()
            ->assertSee('Đã đánh giá')
            ->assertDontSee('Đã đánh giá (5★)');

        // Eligible cancellation displays bank fields, validates them, and shows them to Staff on /staff/cancellations.
        $refundableBooking = Booking::create([
            'user_id' => $customer->id,
            'customer_name' => 'Nguyen Thi Lan',
            'customer_email' => 'lan-review@example.test',
            'customer_phone' => '0912000999',
            'check_in' => now()->addDays(10)->toDateString(),
            'check_out' => now()->addDays(12)->toDateString(),
            'adult_count' => 2,
            'child_count' => 0,
            'total_price' => 3000000,
            'deposit_amount' => 1500000,
            'payment_method' => 'vietqr',
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);
        $refundableBooking->rooms()->attach($room->id);

        $this->withSession($custSession)->actingAs($customer)
            ->get(route('booking.cancel.show', $refundableBooking->id))
            ->assertOk()
            ->assertSee('name="refund_bank_name"', false)
            ->assertSee('name="refund_account_number"', false)
            ->assertSee('name="refund_account_holder"', false);

        // Missing bank fields on eligible booking fails validation.
        $this->withSession($custSession)->actingAs($customer)
            ->post(route('booking.cancel', $refundableBooking->id), ['reason' => 'Đổi lịch công tác'])
            ->assertSessionHasErrors(['refund_bank_name', 'refund_account_number', 'refund_account_holder']);

        // Providing bank fields succeeds and stores normalized beneficiary details.
        $this->withSession($custSession)->actingAs($customer)
            ->post(route('booking.cancel', $refundableBooking->id), [
                'reason' => 'Đổi lịch công tác',
                'refund_bank_name' => 'Techcombank',
                'refund_account_number' => '1903 8888 9999',
                'refund_account_holder' => 'nguyen thi lan',
            ])->assertRedirect(route('booking.mine'));

        $this->assertSame('Techcombank', $refundableBooking->fresh()->refund_bank_name);
        $this->assertSame('190388889999', $refundableBooking->fresh()->refund_account_number);
        $this->assertSame('NGUYEN THI LAN', $refundableBooking->fresh()->refund_account_holder);

        $this->flushSession();

        // Staff sees the bank name, account number, and holder on /staff/cancellations!
        $this->withSession([
            'staff_user_id' => $staff->id,
            'user_id' => $staff->id,
            'staff_user' => ['id' => $staff->id, 'role' => 'receptionist', 'verified' => true],
            'user' => ['id' => $staff->id, 'role' => 'receptionist', 'verified' => true],
        ])->actingAs($staff)
            ->get(route('staff.cancellations'))
            ->assertOk()
            ->assertSee('Techcombank')
            ->assertSee('190388889999')
            ->assertSee('NGUYEN THI LAN');
    }

    public function test_forgot_password_ajax_submit_returns_json_redirect_to_verify_reset_otp_screen(): void
    {
        \Illuminate\Support\Facades\Mail::fake();

        $customer = User::create([
            'username' => 'forgot_ajax_user',
            'fullname' => 'Khach Quen Mat Khau',
            'email' => 'forgot-ajax@example.test',
            'phone' => '0911888777',
            'password' => Hash::make('OldPassword123'),
            'role' => 'customer',
            'verified' => true,
        ]);

        // Unregistered email returns 422 inline validation error on 'email' and does NOT redirect to OTP screen
        $this->postJson(route('password.forgot'), [
            'email' => 'unregistered-typo@example.test',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
        $this->assertNull(session('reset_email'));

        // Registered customer email returns 200 JSON redirect to /verify-reset-otp without error
        $res = $this->postJson(route('password.forgot'), [
            'email' => $customer->email,
        ]);

        $res->assertOk()
            ->assertJson([
                'success' => true,
                'redirect' => route('password.verify-otp'),
            ]);

        // Navigating to /verify-reset-otp renders the 6-digit OTP input screen
        $this->get(route('password.verify-otp'))
            ->assertOk()
            ->assertSee('forgot-ajax@example.test')
            ->assertSee('id="otp-form"', false)
            ->assertSee('Xác nhận mã OTP');
    }

    public function test_group_walkin_multi_room_checkin_works_after_18h_for_10_rooms_and_20_guests_under_single_representative(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 20:30:00', 'Asia/Ho_Chi_Minh'));

        $staffRole = Role::firstOrCreate(['slug' => 'receptionist'], ['name' => 'Lễ tân']);
        $staff = User::create([
            'username' => 'group_walkin_staff',
            'fullname' => 'Le Tan Doan Khach',
            'email' => 'group-walkin-staff@example.test',
            'password' => Hash::make('123456'),
            'role' => 'receptionist',
            'role_id' => $staffRole->id,
            'verified' => true,
        ]);
        \Illuminate\Support\Facades\DB::table('user_permissions')->insert([
            ['user_id' => $staff->id, 'permission_key' => User::PERMISSIONS_CONFIGURED_MARKER],
            ['user_id' => $staff->id, 'permission_key' => 'bp_view_schedule'],
            ['user_id' => $staff->id, 'permission_key' => 'bp_create_booking'],
            ['user_id' => $staff->id, 'permission_key' => 'bp_checkin_checkout'],
        ]);

        $doubleType = RoomType::create([
            'type_name' => 'Deluxe Double Đoàn',
            'price' => 800000,
            'max_adults' => 2,
            'max_children' => 1,
            'max_guests' => 3,
        ]);

        $availableRooms = collect();
        for ($i = 1; $i <= 12; $i++) {
            $availableRooms->push(Room::create([
                'room_number' => '6' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'room_type_id' => $doubleType->id,
                'floor' => 6,
                'status' => Room::STATUS_AVAILABLE,
            ]));
        }

        // Room 612 has a confirmed reservation starting tomorrow (2026-12-11 -> 2026-12-12)
        $futureConflictRoom = $availableRooms->last();
        $futureBooking = Booking::create([
            'customer_name' => 'Khach Dat Ngay Mai',
            'customer_phone' => '0988777666',
            'customer_email' => 'tomorrow@example.test',
            'check_in' => '2026-12-11',
            'check_out' => '2026-12-12',
            'adult_count' => 2,
            'child_count' => 0,
            'total_price' => 800000,
            'deposit_amount' => 400000,
            'payment_method' => 'vietqr',
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);
        $futureBooking->rooms()->attach($futureConflictRoom->id);

        $staffSession = [
            'staff_user_id' => $staff->id,
            'user_id' => $staff->id,
            'staff_user' => ['id' => $staff->id, 'role' => 'receptionist', 'verified' => true],
            'user' => ['id' => $staff->id, 'role' => 'receptionist', 'verified' => true],
        ];

        // 1. Staff room board renders separate single-room compact modal & new multi-room modal (without hold or auto-suggest)
        $this->withSession($staffSession)->actingAs($staff)
            ->get(route('staff.bookings'))
            ->assertOk()
            ->assertSee('id="singleWalkinCheckinModal"', false)
            ->assertSee('openSingleWalkinModal()', false)
            ->assertSee('id="walkinCheckinModal"', false)
            ->assertSee('Đặt / Nhận nhiều phòng')
            ->assertSee('walkin-quick-total-rooms', false)
            ->assertDontSee('Giữ phòng chờ nhận')
            ->assertDontSee('Gợi ý đủ khách');

        // 2. For a 2-night group stay (2026-12-10 -> 2026-12-12), available-rooms excludes Room 612 (only 11 rooms free) and reports can_hold = false at 20:30
        $availRes = $this->withSession($staffSession)->actingAs($staff)
            ->getJson(route('staff.reception.available-rooms', ['check_out' => '2026-12-12']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('can_hold', false)
            ->assertJsonPath('total_available', 11)
            ->assertJsonPath('nights', 2);

        $returnedRoomIds = collect($availRes->json('rooms'))->pluck('id')->all();
        $this->assertNotContains($futureConflictRoom->id, $returnedRoomIds);

        // 3. Holding ('hold') after 18:00 is still blocked per hotel policy
        $tenRoomIds = array_slice($returnedRoomIds, 0, 10);
        $this->withSession($staffSession)->actingAs($staff)
            ->postJson(route('staff.reception.walkin'), [
                'room_ids' => $tenRoomIds,
                'customer_name' => 'Truong Doan Nguyen Van Hung',
                'customer_phone' => '0909111222',
                'walkin_type' => 'hold',
                'adult_count' => 20,
                'child_count' => 0,
                'check_out' => '2026-12-12',
            ])->assertStatus(422);

        // 4. Under-capacity (25 adults in 10 double rooms of max 2 adults = 20 max adults) is rejected
        $this->withSession($staffSession)->actingAs($staff)
            ->postJson(route('staff.reception.walkin'), [
                'room_ids' => $tenRoomIds,
                'customer_name' => 'Truong Doan Nguyen Van Hung',
                'customer_phone' => '0909111222',
                'walkin_type' => 'now',
                'adult_count' => 25,
                'child_count' => 0,
                'check_out' => '2026-12-12',
            ])->assertStatus(422);

        // 5. Immediate group walk-in ('now') at 20:30 for 10 rooms & 20 guests under 1 representative succeeds in ONE click!
        $checkinRes = $this->withSession($staffSession)->actingAs($staff)
            ->postJson(route('staff.reception.walkin'), [
                'room_ids' => $tenRoomIds,
                'customer_name' => 'Truong Doan Nguyen Van Hung',
                'customer_phone' => '0909111222',
                'customer_email' => 'hung.doan@example.test',
                'walkin_type' => 'now',
                'adult_count' => 20,
                'child_count' => 5,
                'check_out' => '2026-12-12',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('room_count', 10)
            ->assertJsonPath('total_price', 16000000);

        $groupBookingId = $checkinRes->json('booking_id');
        $groupBooking = Booking::with('rooms')->findOrFail($groupBookingId);

        $this->assertSame('checked_in', $groupBooking->status);
        $this->assertSame('Truong Doan Nguyen Van Hung', $groupBooking->customer_name);
        $this->assertSame(20, (int) $groupBooking->adult_count);
        $this->assertSame(5, (int) $groupBooking->child_count);
        $this->assertCount(10, $groupBooking->rooms);
        $this->assertSame(10, Room::whereIn('id', $tenRoomIds)->where('status', Room::STATUS_OCCUPIED)->count());

        $this->travelBack();
    }

    public function test_internal_font_sync_no_adr_revpar_no_login_prompt_cancellation_refund_emails_and_live_customer_price_sync(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $this->travelTo(Carbon::parse('2026-12-10 10:00:00', 'Asia/Ho_Chi_Minh'));

        // 1. Visiting protected /admin/dashboard or /staff/bookings unauthenticated redirects to login WITHOUT "Vui lòng đăng nhập để tiếp tục."
        $this->followingRedirects()
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Cổng Quản Trị')
            ->assertSee('Nunito Sans', false)
            ->assertDontSee('Vui lòng đăng nhập để tiếp tục');

        $this->followingRedirects()
            ->get(route('staff.bookings'))
            ->assertOk()
            ->assertSee('Cổng Nhân Viên')
            ->assertSee('Nunito Sans', false)
            ->assertDontSee('Vui lòng đăng nhập để tiếp tục');

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Quản trị viên', 'is_system' => true]);
        $staffRole = Role::firstOrCreate(['slug' => 'receptionist'], ['name' => 'Lễ tân', 'is_system' => true]);
        $nightRole = Role::firstOrCreate(['slug' => 'ca-dem'], ['name' => 'Ca đêm', 'is_system' => false]);

        $admin = User::create([
            'username' => 'admin_sync_verify',
            'fullname' => 'Admin Verify',
            'email' => 'admin-sync-verify@example.test',
            'password' => Hash::make('123456'),
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'verified' => true,
        ]);

        $staff = User::create([
            'username' => 'staff_sync_verify',
            'fullname' => 'Staff Verify',
            'email' => 'staff-sync-verify@example.test',
            'password' => Hash::make('123456'),
            'role' => 'receptionist',
            'role_id' => $staffRole->id,
            'verified' => true,
        ]);

        $customer = User::create([
            'username' => 'cust_sync_verify',
            'fullname' => 'Pham Minh Anh',
            'email' => 'minh-anh@example.test',
            'phone' => '0918222333',
            'password' => Hash::make('secret123'),
            'role' => 'customer',
            'verified' => true,
        ]);

        $adminSession = [
            'admin_user_id' => $admin->id,
            'staff_user_id' => $admin->id,
            'user_id' => $admin->id,
            'admin_user' => ['id' => $admin->id, 'role' => 'admin', 'verified' => true],
            'staff_user' => ['id' => $admin->id, 'role' => 'admin', 'verified' => true],
            'user' => ['id' => $admin->id, 'role' => 'admin', 'verified' => true],
        ];

        // 2. Admin dashboard & CSV export do NOT contain ADR or RevPAR, and Admin/Staff pages share Nunito Sans font
        $this->withSession($adminSession)->actingAs($admin)
            ->get(route('admin.reports'))
            ->assertOk()
            ->assertSee('Giá phòng bình quân')
            ->assertSee('Doanh thu trên mỗi phòng')
            ->assertDontSee('ADR')
            ->assertDontSee('RevPAR')
            ->assertSee('Nunito Sans', false);

        $csv = $this->withSession($adminSession)->actingAs($admin)
            ->get(route('admin.reports.export'))
            ->assertOk()
            ->streamedContent();
        $this->assertStringNotContainsString('ADR', $csv);
        $this->assertStringNotContainsString('RevPAR', $csv);

        // 3. Admin RBAC role group assignment works right from /admin/roles
        $this->withSession($adminSession)->actingAs($admin)
            ->get(route('admin.roles.index', ['user_id' => $staff->id]))
            ->assertOk()
            ->assertSee('Áp dụng nhóm vai trò')
            ->assertSee('Nunito Sans', false);

        $this->withSession($adminSession)->actingAs($admin)
            ->patch(route('admin.roles.profile.assign', $staff), [
                'profile' => 'ca-dem',
            ])->assertRedirect(route('admin.roles.index', ['user_id' => $staff->id]));
        $this->assertSame($nightRole->id, (int) $staff->fresh()->role_id);

        // 4. Admin Room Price Update -> Immediately updates Customer Homepage, Room List, Room Detail, and Chatbot Catalog
        $type = RoomType::create([
            'type_name' => 'Executive Lake View',
            'price' => 1000000,
            'max_adults' => 2,
            'max_children' => 1,
            'max_guests' => 3,
        ]);
        $room = Room::create([
            'room_number' => '701',
            'room_type_id' => $type->id,
            'floor' => 7,
            'status' => Room::STATUS_AVAILABLE,
        ]);

        // Warm chatbot catalog cache at old price (1,000,000)
        $oldCatalog = app(\App\Services\Chatbot\HotelRoomToolService::class)->getPublicRoomTypes();
        $this->assertSame(1000000, collect($oldCatalog['room_types'])->firstWhere('id', $type->id)['price_per_night']);

        // Admin updates base price to 1,450,000 VND via Admin Room Type Price endpoint
        $this->withSession($adminSession)->actingAs($admin)
            ->patch(route('admin.room-types.price.update', $type), [
                'room_type_id' => $type->id,
                'price' => 1450000,
            ])->assertRedirect();

        $this->flushSession();

        // Customer Homepage, Room Index, Room Detail, and Chatbot immediately show 1.450.000
        $this->get(route('home'))->assertOk()->assertSee('1.450.000');
        $this->get(route('rooms.index'))->assertOk()->assertSee('1.450.000');
        $this->get(route('rooms.detail', $type->id))->assertOk()->assertSee('1.450.000');
        $newCatalog = app(\App\Services\Chatbot\HotelRoomToolService::class)->getPublicRoomTypes();
        $this->assertSame(1450000, collect($newCatalog['room_types'])->firstWhere('id', $type->id)['price_per_night']);

        // 5. Customer cancellation sends BookingCancelledMail AND Staff/Admin refund confirmation sends BookingRefundedMail
        $booking = Booking::create([
            'user_id' => $customer->id,
            'customer_name' => 'Pham Minh Anh',
            'customer_email' => 'minh-anh@example.test',
            'customer_phone' => '0918222333',
            'check_in' => '2026-12-22',
            'check_out' => '2026-12-24',
            'adult_count' => 2,
            'child_count' => 0,
            'total_price' => 2900000,
            'deposit_amount' => 1450000,
            'payment_method' => 'vietqr',
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);
        $booking->rooms()->attach($room->id);
        \App\Models\PaymentLog::create([
            'booking_id' => $booking->id,
            'gateway' => 'vietqr',
            'transaction_id' => 'VQ-TEST-999',
            'amount' => 1450000,
            'purpose' => 'deposit',
            'status' => 'success',
        ]);

        $custSession = [
            'customer_user_id' => $customer->id,
            'user_id' => $customer->id,
            'customer_user' => ['id' => $customer->id, 'role' => 'customer', 'verified' => true],
            'user' => ['id' => $customer->id, 'role' => 'customer', 'verified' => true],
        ];

        $this->withSession($custSession)->actingAs($customer)
            ->post(route('booking.cancel', $booking->id), [
                'reason' => 'Thay đổi kế hoạch đi công tác đột xuất',
                'refund_bank_name' => 'Vietcombank',
                'refund_account_number' => '0011009988776',
                'refund_account_holder' => 'Pham Minh Anh',
            ])->assertRedirect(route('booking.mine'));

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\BookingCancelledMail::class, function ($mail) use ($booking) {
            $html = $mail->render();
            return $mail->hasTo('minh-anh@example.test')
                && str_contains($html, '#' . $booking->id)
                && str_contains($html, '1.450.000 đ')
                && str_contains($html, 'Vietcombank')
                && str_contains($html, '0011009988776');
        });

        $this->flushSession();

        $this->withSession($adminSession)->actingAs($admin)
            ->patch(route('admin.bookings.refund', $booking->id), [
                'provider_reference' => 'VCB-REF-20261210',
            ])->assertRedirect();

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\BookingRefundedMail::class, function ($mail) use ($booking) {
            $html = $mail->render();
            return $mail->hasTo('minh-anh@example.test')
                && str_contains($html, '#' . $booking->id)
                && str_contains($html, '1.450.000 đ')
                && str_contains($html, 'VCB-REF-20261210');
        });

        $this->travelBack();
    }

    public function test_gd_free_png_qr_booking_confirmation_email_and_staff_portal_review_link_redirect(): void
    {
        // 1. Verify PurePhpQrPng::generatePurePhp produces a valid PNG binary without ext-gd
        $pngBytes = \App\Support\PurePhpQrPng::generatePurePhp('ROYAL-CHECKIN:v1:123:' . str_repeat('A', 32) . '|HOTEL:Rosaliza Hotel', 300, 10);
        $this->assertNotSame('', $pngBytes);
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($pngBytes, 0, 8));
        $this->assertStringContainsString('IHDR', $pngBytes);
        $this->assertStringContainsString('IDAT', $pngBytes);
        $this->assertStringContainsString('IEND', $pngBytes);

        // 2. Verify confirming a VietQR payment dispatches BookingConfirmedMail with PNG QR attachment
        \Illuminate\Support\Facades\Mail::fake();

        $customer = User::create([
            'username' => 'booking_mail_cust',
            'fullname' => 'Tran Quoc Bao',
            'email' => 'quoc-bao@example.test',
            'phone' => '0988777666',
            'password' => Hash::make('secret123'),
            'role' => 'customer',
            'verified' => true,
        ]);

        $type = RoomType::create([
            'type_name' => 'Royal Heritage Suite',
            'price' => 2000000,
            'max_adults' => 2,
            'max_children' => 1,
            'max_guests' => 3,
        ]);
        $room = Room::create([
            'room_number' => '808',
            'room_type_id' => $type->id,
            'floor' => 8,
            'status' => Room::STATUS_AVAILABLE,
        ]);

        $booking = Booking::create([
            'user_id' => $customer->id,
            'customer_name' => 'Tran Quoc Bao',
            'customer_email' => 'quoc-bao@example.test',
            'customer_phone' => '0988777666',
            'check_in' => now('Asia/Ho_Chi_Minh')->addDays(5)->toDateString(),
            'check_out' => now('Asia/Ho_Chi_Minh')->addDays(7)->toDateString(),
            'adult_count' => 2,
            'child_count' => 0,
            'total_price' => 4000000,
            'deposit_amount' => 2000000,
            'payment_method' => 'vietqr',
            'payment_status' => 'pending',
            'status' => 'pending',
        ]);
        $booking->rooms()->attach($room->id);

        $this->mock(\App\Services\Payment\VietQRService::class, function ($mock) {
            $mock->shouldReceive('checkTransaction')->once()->andReturn([
                'id' => 'SEPAY-TX-888999',
                'amount' => 2000000,
            ]);
        });

        $custSession = [
            'customer_user_id' => $customer->id,
            'user_id' => $customer->id,
            'customer_user' => ['id' => $customer->id, 'role' => 'customer', 'verified' => true],
            'user' => ['id' => $customer->id, 'role' => 'customer', 'verified' => true],
        ];

        $this->withSession($custSession)->actingAs($customer)
            ->getJson(route('payment.check', $booking->id))
            ->assertOk()
            ->assertJsonPath('status', 'paid');

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\BookingConfirmedMail::class, function ($mail) use ($booking) {
            $html = $mail->render();

            return $mail->hasTo('quoc-bao@example.test')
                && $mail->qrBytes !== ''
                && substr($mail->qrBytes, 0, 8) === "\x89PNG\r\n\x1a\n"
                && str_contains($html, '#' . $booking->id)
                && str_contains($html, '2.000.000 ₫');
        });

        // 3. Verify review_request email generated from Staff portal points to CUSTOMER_PORTAL_URL
        config([
            'services.portal.context' => 'staff',
            'services.portal.customer_url' => 'https://rosalizahotel.duckdns.org',
            'app.url' => 'https://rosaliza-staff.duckdns.org',
        ]);

        $reviewHtml = view('emails.review_request', [
            'booking' => $booking->fresh('rooms.roomType'),
            'roomTypes' => collect([$type]),
        ])->render();

        $this->assertStringContainsString(
            'https://rosalizahotel.duckdns.org/reviews/create?booking_id=' . $booking->id . '&amp;room_type_id=' . $type->id,
            $reviewHtml
        );
        $this->assertStringNotContainsString('rosaliza-staff.duckdns.org', $reviewHtml);

        // 4. Verify opening an old review email link on Staff or Admin portal redirects (302) to Customer portal instead of 403
        $this->withHeader('X-Portal-Context', 'staff')
            ->get('https://rosaliza-staff.duckdns.org/reviews/create?booking_id=' . $booking->id . '&room_type_id=' . $type->id)
            ->assertRedirect('https://rosalizahotel.duckdns.org/reviews/create?booking_id=' . $booking->id . '&room_type_id=' . $type->id);

        $this->withHeader('X-Portal-Context', 'admin')
            ->get('https://rosaliza-admin.duckdns.org/reviews/create?booking_id=' . $booking->id . '&room_type_id=' . $type->id)
            ->assertRedirect('https://rosalizahotel.duckdns.org/reviews/create?booking_id=' . $booking->id . '&room_type_id=' . $type->id);
    }

    public function test_customer_pages_share_homepage_font_vietqr_is_unclipped_and_gateways_handle_403_without_500(): void
    {
        $customer = User::create([
            'username' => 'font_sync_cust',
            'fullname' => 'Le Hoang Minh',
            'email' => 'hoang-minh@example.test',
            'phone' => '0911222333',
            'password' => Hash::make('secret123'),
            'role' => 'customer',
            'verified' => true,
        ]);

        $type = RoomType::create([
            'type_name' => 'Grand Deluxe Suite',
            'price' => 1800000,
            'max_adults' => 2,
            'max_children' => 1,
            'max_guests' => 3,
        ]);
        $room = Room::create([
            'room_number' => '305',
            'room_type_id' => $type->id,
            'floor' => 3,
            'status' => Room::STATUS_AVAILABLE,
        ]);

        // 1. Homepage, Room Detail (layouts.main), Customer Login (layouts.auth) all load Be Vietnam Pro
        $this->get(route('home'))->assertOk()->assertSee('family=Be+Vietnam+Pro', false);
        $this->get(route('rooms.detail', $type->id))->assertOk()->assertSee('family=Be+Vietnam+Pro', false);
        $this->get(route('login'))->assertOk()
            ->assertSee('family=Be+Vietnam+Pro', false)
            ->assertSee('auth-shell--customer', false);

        // Internal login keeps Nunito Sans
        $this->get(route('staff.login'))->assertOk()
            ->assertSee('family=Nunito+Sans', false)
            ->assertSee('auth-shell--internal', false);

        $booking = Booking::create([
            'user_id' => $customer->id,
            'customer_name' => 'Le Hoang Minh',
            'customer_email' => 'hoang-minh@example.test',
            'customer_phone' => '0911222333',
            'check_in' => now('Asia/Ho_Chi_Minh')->addDays(4)->toDateString(),
            'check_out' => now('Asia/Ho_Chi_Minh')->addDays(6)->toDateString(),
            'adult_count' => 2,
            'child_count' => 0,
            'total_price' => 3600000,
            'deposit_amount' => 1800000,
            'payment_method' => 'vietqr',
            'payment_status' => 'pending',
            'status' => 'pending',
        ]);
        $booking->rooms()->attach($room->id);

        $custSession = [
            'customer_user_id' => $customer->id,
            'user_id' => $customer->id,
            'customer_user' => ['id' => $customer->id, 'role' => 'customer', 'verified' => true],
            'user' => ['id' => $customer->id, 'role' => 'customer', 'verified' => true],
        ];

        // 2. VietQR screen renders Be Vietnam Pro, crisp compact.png (320px, no blurry compact2 footer), and clear account details
        $vietqrRes = $this->withSession($custSession)->actingAs($customer)
            ->get(route('payment.show', $booking->id))
            ->assertOk()
            ->assertSee('family=Be+Vietnam+Pro', false)
            ->assertSee('id="vietQrImage"', false)
            ->assertSee('-compact.png?', false)
            ->assertDontSee('-compact2.png?', false)
            ->assertSee('max-width: 320px;', false)
            ->assertSee('Ngân hàng &amp; Chủ tài khoản', false)
            ->assertSee('Số tài khoản nhận')
            ->assertSee('1.800.000 đ')
            ->assertDontSee('scale(1.04)', false)
            ->assertDontSee('margin: -2.5%', false);

        $this->assertNotEmpty($vietqrRes->getContent());

        // 3. Scanning an old QR of a cancelled booking is rejected at Reception, and staff UI shows cancelled alert
        $issuedQrPayload = app(\App\Services\CheckInTokenService::class)->qrPayload($booking);
        $booking->update(['status' => 'cancelled', 'cancelled_at' => now()]);

        $staffRole = Role::firstOrCreate(['slug' => 'receptionist'], ['name' => 'Lễ tân']);
        $staff = User::create([
            'username' => 'qr_cancel_staff',
            'fullname' => 'Le Tan QR',
            'email' => 'qr-cancel-staff@example.test',
            'password' => Hash::make('123456'),
            'role' => 'receptionist',
            'role_id' => $staffRole->id,
            'verified' => true,
        ]);
        \Illuminate\Support\Facades\DB::table('user_permissions')->insert([
            ['user_id' => $staff->id, 'permission_key' => User::PERMISSIONS_CONFIGURED_MARKER],
            ['user_id' => $staff->id, 'permission_key' => 'bp_view_schedule'],
            ['user_id' => $staff->id, 'permission_key' => 'bp_checkin_checkout'],
        ]);
        $staffSession = [
            'staff_user_id' => $staff->id,
            'user_id' => $staff->id,
            'staff_user' => ['id' => $staff->id, 'role' => 'receptionist', 'verified' => true],
            'user' => ['id' => $staff->id, 'role' => 'receptionist', 'verified' => true],
        ];

        $this->flushSession();
        $this->withSession($staffSession)->actingAs($staff)
            ->getJson(route('staff.reception.booking-by-scan', ['payload' => $issuedQrPayload]))
            ->assertStatus(400)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', "Mã QR không còn hiệu lực do đơn đặt phòng #{$booking->id} đã bị hủy.");

        $this->withSession($staffSession)->actingAs($staff)
            ->get(route('staff.bookings'))
            ->assertOk()
            ->assertSee('Đơn đặt phòng này đã bị hủy');

        // 4. MoMo HTTP 403 (e.g. Geo-IP block) gracefully redirects to payment.error instead of throwing 500
        $booking->update(['status' => 'pending', 'cancelled_at' => null]);
        $this->flushSession();
        config([
            'payment.momo.partner_code' => 'MOMO',
            'payment.momo.access_key' => 'F8BBA842ECF85',
            'payment.momo.secret_key' => 'K951B6PE1waDMi640xX08PD3vg6EkVlz',
            'payment.momo.endpoint' => 'https://test-payment.momo.vn/v2/gateway/api/create',
        ]);
        \Illuminate\Support\Facades\Http::fake([
            'test-payment.momo.vn/*' => \Illuminate\Support\Facades\Http::response('Forbidden', 403),
        ]);

        $booking->update(['payment_method' => 'momo']);
        $this->withSession($custSession)->actingAs($customer)
            ->get(route('payment.show', $booking->id))
            ->assertRedirect(route('payment.error', $booking->id));

        // 5. Check-in QR only displays for active confirmed paid bookings before 18:00 arrival deadline, and #detailOpenQrBtn hides strictly
        $tokens = app(\App\Services\CheckInTokenService::class);
        $booking->update(['status' => 'confirmed', 'payment_status' => 'paid', 'payment_method' => 'vietqr']);
        $this->assertTrue($tokens->canDisplayQr($booking->fresh()));

        foreach (['pending', 'checked_in', 'completed', 'cancelled'] as $nonQrStatus) {
            $booking->update(['status' => $nonQrStatus]);
            $this->assertFalse($tokens->canDisplayQr($booking->fresh()), "Expected canDisplayQr false for status={$nonQrStatus}");
        }

        // Cancelled booking on /my-bookings has empty data-qr-uri and hidden #detailOpenQrBtn
        $this->withSession($custSession)->actingAs($customer)
            ->get(route('booking.mine'))
            ->assertOk()
            ->assertSee('data-qr-uri=""', false)
            ->assertSee('#detailOpenQrBtn.d-none', false)
            ->assertDontSee('<span>Mã QR nhận phòng</span>', false);
    }

    public function test_room_booked_or_occupied_on_8_9_is_bookable_for_consecutive_9_10_and_10_11_dates(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-08 15:00:00', 'Asia/Ho_Chi_Minh'));

        $customer = User::create([
            'username' => 'consecutive_guest',
            'fullname' => 'Nguyen Consecutive',
            'email' => 'consecutive@gmail.com',
            'phone' => '0912345678',
            'password' => bcrypt('Secret123!'),
            'role' => 'customer',
            'verified' => true,
        ]);
        $custSession = [
            'customer_user_id' => $customer->id,
            'user_id' => $customer->id,
            'customer_user' => ['id' => $customer->id, 'role' => 'customer', 'verified' => true],
            'user' => ['id' => $customer->id, 'role' => 'customer', 'verified' => true],
        ];

        $type = RoomType::create([
            'type_name' => 'Suite Liên Tiếp',
            'price' => 1500000,
            'max_adults' => 2,
            'max_children' => 1,
            'max_guests' => 3,
        ]);
        $room = Room::create([
            'room_number' => '808',
            'room_type_id' => $type->id,
            'floor' => 8,
            'status' => Room::STATUS_OCCUPIED,
        ]);

        // Booking 1: 08/12 -> 09/12 currently checked_in (room physical status = occupied)
        $stay89 = Booking::create([
            'user_id' => $customer->id,
            'customer_name' => $customer->fullname,
            'customer_email' => $customer->email,
            'customer_phone' => $customer->phone,
            'check_in' => '2026-12-08',
            'check_out' => '2026-12-09',
            'actual_check_in' => now(),
            'adult_count' => 2,
            'child_count' => 0,
            'total_price' => 1500000,
            'deposit_amount' => 750000,
            'payment_method' => 'vietqr',
            'payment_status' => 'paid',
            'status' => 'checked_in',
        ]);
        $stay89->rooms()->attach($room->id);

        // 1. Initial room detail page on default date (08-09) disables room 808 BUT still binds onclick="toggleRoom(this)" for when dates change
        $this->get(route('rooms.detail', $type->id))
            ->assertOk()
            ->assertSee('data-room-id="'.$room->id.'"', false)
            ->assertSee('onclick="toggleRoom(this)"', false);

        // 2. JSON availability for 08-09 marks room 808 unavailable, while 09-10 and 10-11 mark room 808 available!
        $this->getJson(route('rooms.detail', ['id' => $type->id, 'check_in' => '2026-12-08', 'check_out' => '2026-12-09']))
            ->assertOk()
            ->assertJsonPath('rooms.0.available', false);

        $this->getJson(route('rooms.detail', ['id' => $type->id, 'check_in' => '2026-12-09', 'check_out' => '2026-12-10']))
            ->assertOk()
            ->assertJsonPath('rooms.0.available', true);

        $this->getJson(route('rooms.detail', ['id' => $type->id, 'check_in' => '2026-12-10', 'check_out' => '2026-12-11']))
            ->assertOk()
            ->assertJsonPath('rooms.0.available', true);

        // 3. Customer can open booking.create and submit booking.store for room 808 on 09-10 and 10-11 even while room 808 is occupied today (08-09)!
        $this->withSession($custSession)->actingAs($customer)
            ->get(route('booking.create', [
                'room_ids' => [$room->id],
                'check_in' => '2026-12-09',
                'check_out' => '2026-12-10',
                'adults' => 2,
                'children' => 0,
            ]))
            ->assertOk()
            ->assertSee('808');

        $this->withSession($custSession)->actingAs($customer)
            ->post(route('booking.store'), [
                'room_ids' => [$room->id],
                'check_in' => '2026-12-09',
                'check_out' => '2026-12-10',
                'adult_count' => 2,
                'child_count' => 0,
                'customer_name' => $customer->fullname,
                'customer_email' => $customer->email,
                'customer_phone' => $customer->phone,
            ])
            ->assertRedirect();

        $this->assertTrue(Booking::query()
            ->where('user_id', $customer->id)
            ->whereDate('check_in', '2026-12-09')
            ->whereDate('check_out', '2026-12-10')
            ->exists());

        // Also book 10-11 consecutively on the exact same room
        $this->withSession($custSession)->actingAs($customer)
            ->post(route('booking.store'), [
                'room_ids' => [$room->id],
                'check_in' => '2026-12-10',
                'check_out' => '2026-12-11',
                'adult_count' => 2,
                'child_count' => 0,
                'customer_name' => $customer->fullname,
                'customer_email' => $customer->email,
                'customer_phone' => $customer->phone,
            ])
            ->assertRedirect();

        $this->assertTrue(Booking::query()
            ->where('user_id', $customer->id)
            ->whereDate('check_in', '2026-12-10')
            ->whereDate('check_out', '2026-12-11')
            ->exists());

        // 4. Maintenance rooms MUST still be blocked even for future dates (11-12)
        $room->update(['status' => Room::STATUS_MAINTENANCE]);
        $this->getJson(route('rooms.detail', ['id' => $type->id, 'check_in' => '2026-12-11', 'check_out' => '2026-12-12']))
            ->assertOk()
            ->assertJsonPath('rooms.0.available', false);

        $this->travelBack();
    }

    public function test_customer_account_profile_counts_only_actual_stays_syncs_session_and_locks_email_readonly(): void
    {
        $customer = User::create([
            'username' => 'profile_audit_user',
            'fullname' => 'Nguyen Van Cu',
            'email' => 'profile-audit@example.test',
            'phone' => '0911222333',
            'password' => Hash::make('Password123!'),
            'role' => 'customer',
            'verified' => true,
        ]);

        $type = RoomType::create([
            'type_name' => 'Profile Audit Suite',
            'price' => 1000000,
            'max_adults' => 2,
            'max_children' => 1,
            'max_guests' => 3,
        ]);
        $room = Room::create([
            'room_number' => 'PA101',
            'room_type_id' => $type->id,
            'floor' => 1,
            'status' => Room::STATUS_AVAILABLE,
        ]);

        // Create 6 total bookings: 1 completed, 1 checked_in, 2 cancelled, 1 pending, 1 confirmed.
        foreach (['completed', 'checked_in', 'cancelled', 'cancelled', 'pending', 'confirmed'] as $idx => $status) {
            $booking = Booking::create([
                'user_id' => $customer->id,
                'customer_name' => $customer->fullname,
                'customer_email' => $customer->email,
                'customer_phone' => $customer->phone,
                'check_in' => now()->addDays($idx * 2 + 1)->toDateString(),
                'check_out' => now()->addDays($idx * 2 + 2)->toDateString(),
                'adult_count' => 1,
                'child_count' => 0,
                'total_price' => 1000000,
                'payment_status' => $status === 'pending' ? 'unpaid' : 'paid',
                'status' => $status,
            ]);
            $booking->rooms()->attach($room->id);
        }

        $custSession = [
            'customer_user_id' => $customer->id,
            'customer_user' => [
                'id' => $customer->id,
                'fullname' => $customer->fullname,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'role' => 'customer',
                'verified' => true,
            ],
        ];

        $this->withSession($custSession)->actingAs($customer)
            ->get(route('account.show'))
            ->assertOk()
            ->assertViewHas('stayedCount', 2)
            ->assertSee('2 kỳ nghỉ')
            ->assertDontSee('6 kỳ nghỉ')
            ->assertSee('readonly aria-readonly="true"', false)
            ->assertSee('Email đăng nhập được cố định để bảo vệ xác thực tài khoản.');

        // Updating profile normalizes whitespace and immediately syncs session('customer_user') & session('user').
        $this->withSession($custSession)->actingAs($customer)
            ->patch(route('account.update'), [
                'fullname' => '  Nguyen   Van   Moi  ',
                'email' => $customer->email,
                'phone' => ' 0988777666 ',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $customer->refresh();
        $this->assertSame('Nguyen Van Moi', $customer->fullname);
        $this->assertSame('0988777666', $customer->phone);
        $this->assertSame('Nguyen Van Moi', session('customer_user.fullname'));
        $this->assertSame('0988777666', session('customer_user.phone'));
        $this->assertSame('Nguyen Van Moi', session('user.fullname'));

        // Backend still rejects forged email change attempts.
        $this->withSession($custSession)->actingAs($customer)
            ->patch(route('account.update'), [
                'fullname' => 'Nguyen Van Moi',
                'email' => 'changed-email@example.test',
                'phone' => '0988777666',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('email');
    }
}
