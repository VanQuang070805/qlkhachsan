<?php

namespace Tests\Feature;

use App\Mail\BookingCancelledMail;
use App\Models\Booking;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Services\Chatbot\HotelRoomToolService;
use App\Services\StayExtensionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SystemAuditRemediationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_user_store_respects_verified_flag_and_password_reset_preserves_custom_permissions(): void
    {
        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Quản trị viên']);
        $staffRole = Role::firstOrCreate(['slug' => 'receptionist'], ['name' => 'Nhân viên lễ tân']);

        $admin = User::create([
            'username' => 'audit_admin_1',
            'fullname' => 'Audit Admin',
            'email' => 'audit-admin-1@example.test',
            'phone' => '0900111222',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'verified' => true,
        ]);

        $adminSession = [
            'admin_user_id' => $admin->id,
            'staff_user_id' => $admin->id,
            'auth_user_id' => $admin->id,
            'user_id' => $admin->id,
        ];

        // 1. Creating an account with verified=0 keeps it inactive instead of forcing verified=1.
        $this->withSession($adminSession)->actingAs($admin)
            ->post(route('admin.users.store'), [
                'username' => 'inactive_staff_1',
                'password' => 'Secret123!',
                'password_confirmation' => 'Secret123!',
                'fullname' => 'Inactive Staff',
                'email' => 'inactive-staff-1@example.test',
                'phone' => '0911222333',
                'role' => $staffRole->slug,
                'verified' => '0',
            ])
            ->assertRedirect(route('admin.users.index'));

        $staff = User::where('username', 'inactive_staff_1')->firstOrFail();
        $this->assertFalse((bool) $staff->verified);

        // 2. Assign custom restricted permission override, then reset password WITHOUT changing role.
        $staff->update(['verified' => true]);
        DB::table('user_permissions')->insert([
            ['user_id' => $staff->id, 'permission_key' => '_internal_permissions_configured', 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => $staff->id, 'permission_key' => 'bp_view_schedule', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->withSession($adminSession)->actingAs($admin)
            ->put(route('admin.users.update', $staff), [
                'username' => $staff->username,
                'fullname' => $staff->fullname,
                'email' => $staff->email,
                'phone' => $staff->phone,
                'role' => $staffRole->slug,
                'password' => 'NewSecret123!',
                'password_confirmation' => 'NewSecret123!',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame(
            2,
            DB::table('user_permissions')->where('user_id', $staff->id)->count(),
            'Password reset without role change must preserve per-user custom RBAC permissions.'
        );
    }

    public function test_multi_room_stay_can_be_extended_after_partial_checkout_charging_only_occupied_rooms(): void
    {
        $customer = $this->createCustomer('partial-ext@example.test');
        $type = $this->createRoomType('Partial Suite', 800000);
        $room1 = Room::create(['room_number' => 'P101', 'room_type_id' => $type->id, 'floor' => 1, 'status' => Room::STATUS_CLEANING, 'needs_cleaning' => true]);
        $room2 = Room::create(['room_number' => 'P102', 'room_type_id' => $type->id, 'floor' => 1, 'status' => Room::STATUS_OCCUPIED]);

        $booking = Booking::create([
            'user_id' => $customer->id,
            'customer_name' => $customer->fullname,
            'customer_email' => $customer->email,
            'customer_phone' => $customer->phone,
            'check_in' => now('Asia/Ho_Chi_Minh')->toDateString(),
            'check_out' => now('Asia/Ho_Chi_Minh')->addDay()->toDateString(),
            'adult_count' => 2,
            'child_count' => 0,
            'total_price' => 1600000,
            'deposit_amount' => 800000,
            'payment_status' => 'paid',
            'status' => 'checked_in',
        ]);
        $booking->rooms()->attach([$room1->id, $room2->id]);

        $service = app(StayExtensionService::class);
        $eligibility = $service->inspectEligibility($booking->fresh('rooms.roomType'), true);
        $this->assertTrue($eligibility['can_extend']);
        $this->assertSame(800000.0, $eligibility['pricing']['daily']['1']['added_amount']);

        $result = $service->extend($booking->id, 'days', 1, true);
        $this->assertSame(800000.0, (float) $result['added_amount']);
        $this->assertSame(2400000.0, (float) $result['booking']->total_price);
    }

    public function test_overdue_room_cleaning_request_can_be_completed_on_web_and_staff_api(): void
    {
        $staff = $this->createInternal('clean-staff@example.test', 'receptionist');
        $type = $this->createRoomType('Clean Type', 500000);
        $room = Room::create([
            'room_number' => 'OV201',
            'room_type_id' => $type->id,
            'floor' => 2,
            'status' => Room::STATUS_OVERDUE,
            'needs_cleaning' => true,
            'cleaning_requested_at' => now(),
        ]);

        $staffSession = ['staff_user_id' => $staff->id, 'auth_user_id' => $staff->id, 'user_id' => $staff->id];

        $this->withSession($staffSession)->actingAs($staff)
            ->postJson(route('staff.room.cleaning.complete', $room->id))
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertFalse((bool) $room->fresh()->needs_cleaning);

        $room->refresh()->update(['needs_cleaning' => true, 'cleaning_requested_at' => now()]);
        $this->withSession($staffSession)->actingAs($staff)
            ->postJson("/api/v1/staff/rooms/{$room->id}/cleaning-requests/completions")
            ->assertOk();
        $this->assertFalse((bool) $room->fresh()->needs_cleaning);
    }

    public function test_customer_staff_and_admin_api_security_and_business_logic_fixes(): void
    {
        Mail::fake();

        $customer = $this->createCustomer('api-audit-cust@example.test');
        $staff = $this->createInternal('api-audit-staff@example.test', 'receptionist');
        $admin = $this->createInternal('api-audit-admin@example.test', 'admin');

        $typeA = $this->createRoomType('Type A', 600000, 2, 0, 2);
        $typeB = $this->createRoomType('Type B', 900000, 3, 1, 4);
        $roomA = Room::create(['room_number' => 'AA101', 'room_type_id' => $typeA->id, 'floor' => 1, 'status' => Room::STATUS_OCCUPIED]);
        $roomB = Room::create(['room_number' => 'BB102', 'room_type_id' => $typeB->id, 'floor' => 1, 'status' => Room::STATUS_AVAILABLE]);

        // 1. Admin API returns 401 when unauthenticated, 403 when authenticated as receptionist.
        $this->getJson('/api/v1/admin/dashboard')->assertStatus(401)->assertJsonPath('error.code', 'UNAUTHENTICATED');
        $this->withSession(['staff_user_id' => $staff->id])
            ->getJson('/api/v1/admin/dashboard')
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN_ADMIN_ONLY');

        // 2. Public availability API respects max_adults & max_children (adults=3 excludes Type A max_adults=2).
        $avail = app(HotelRoomToolService::class)->searchPublicRooms([
            'check_in' => now('Asia/Ho_Chi_Minh')->addDays(2)->toDateString(),
            'check_out' => now('Asia/Ho_Chi_Minh')->addDays(3)->toDateString(),
            'adults' => 3,
            'children' => 0,
            'rooms' => 1,
        ]);
        $returnedIds = collect($avail['available_room_types'] ?? [])->pluck('room_type_id')->all();
        $this->assertNotContains($typeA->id, $returnedIds);
        $this->assertContains($typeB->id, $returnedIds);

        // 3. Staff API storeBooking allows future check-in on currently occupied roomA.
        $this->withSession(['staff_user_id' => $staff->id])
            ->postJson('/api/v1/staff/bookings', [
                'room_ids' => [$roomA->id],
                'check_in' => now('Asia/Ho_Chi_Minh')->addDays(3)->toDateString(),
                'check_out' => now('Asia/Ho_Chi_Minh')->addDays(4)->toDateString(),
                'adult_count' => 2,
                'child_count' => 0,
                'customer_name' => 'Future Guest',
                'customer_email' => 'future-guest@example.test',
                'customer_phone' => '0912345678',
                'payment_method' => 'cash',
            ])
            ->assertCreated();

        // 4. Customer API initiatePayment blocks already-paid booking (409) and cancelBooking enforces bank fields + sends mail.
        $paidFutureBooking = Booking::create([
            'user_id' => $customer->id,
            'customer_name' => $customer->fullname,
            'customer_email' => $customer->email,
            'customer_phone' => $customer->phone,
            'check_in' => now('Asia/Ho_Chi_Minh')->addDays(10)->toDateString(),
            'check_out' => now('Asia/Ho_Chi_Minh')->addDays(12)->toDateString(),
            'adult_count' => 2,
            'child_count' => 0,
            'total_price' => 1800000,
            'deposit_amount' => 900000,
            'payment_method' => 'vietqr',
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);
        $paidFutureBooking->rooms()->attach($roomB->id);

        $this->withSession(['customer_user_id' => $customer->id])
            ->postJson("/api/v1/customer/bookings/{$paidFutureBooking->id}/payments", ['payment_method' => 'momo'])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'BOOKING_ALREADY_PAID');

        $this->withSession(['customer_user_id' => $customer->id])
            ->postJson("/api/v1/customer/bookings/{$paidFutureBooking->id}/cancellations", ['reason' => 'Đổi lịch'])
            ->assertStatus(422);

        $this->withSession(['customer_user_id' => $customer->id])
            ->postJson("/api/v1/customer/bookings/{$paidFutureBooking->id}/cancellations", [
                'reason' => 'Đổi lịch',
                'refund_bank_name' => 'Vietcombank',
                'refund_account_number' => '0123456789',
                'refund_account_holder' => 'NGUYEN VAN TEST',
            ])
            ->assertOk()
            ->assertJsonPath('data.refund_status', 'eligible')
            ->assertJsonPath('data.refund_amount_vnd', 900000);

        Mail::assertSent(BookingCancelledMail::class);

        // 5. Staff API checkOut enforces late_checkout_fee when >1 hour past scheduled checkout.
        $lateBooking = Booking::create([
            'user_id' => $customer->id,
            'customer_name' => $customer->fullname,
            'customer_email' => $customer->email,
            'customer_phone' => $customer->phone,
            'check_in' => now('Asia/Ho_Chi_Minh')->subDays(2)->toDateString(),
            'check_out' => now('Asia/Ho_Chi_Minh')->subDay()->toDateString(),
            'adult_count' => 2,
            'child_count' => 0,
            'total_price' => 600000,
            'deposit_amount' => 600000,
            'payment_method' => 'vietqr',
            'payment_status' => 'paid',
            'status' => 'checked_in',
        ]);
        $lateBooking->rooms()->attach($roomA->id);

        $this->withSession(['staff_user_id' => $staff->id])
            ->postJson("/api/v1/staff/bookings/{$lateBooking->id}/check-outs")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'BOOKING_UNPAID_BALANCE');
        $this->assertSame(300000.0, (float) $lateBooking->fresh()->late_checkout_fee);

        // 6. Admin API updateRoom blocks setting maintenance when room has a reservation today.
        $todayBooking = Booking::create([
            'user_id' => $customer->id,
            'customer_name' => $customer->fullname,
            'customer_email' => $customer->email,
            'customer_phone' => $customer->phone,
            'check_in' => now('Asia/Ho_Chi_Minh')->toDateString(),
            'check_out' => now('Asia/Ho_Chi_Minh')->addDay()->toDateString(),
            'adult_count' => 2,
            'child_count' => 0,
            'total_price' => 900000,
            'deposit_amount' => 450000,
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);
        $todayBooking->rooms()->attach($roomB->id);

        $this->withSession(['admin_user_id' => $admin->id])
            ->patchJson("/api/v1/admin/rooms/{$roomB->id}", ['status' => Room::STATUS_MAINTENANCE])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'ROOM_RESERVED_TODAY');
    }

    public function test_booking_step1_submit_button_does_not_double_submit(): void
    {
        $customer = $this->createCustomer('step1-nodup@example.test');
        $type = $this->createRoomType('NoDup Suite', 700000);
        $room = Room::create(['room_number' => 'ND101', 'room_type_id' => $type->id, 'floor' => 1, 'status' => Room::STATUS_AVAILABLE]);

        $response = $this->withSession(['customer_user_id' => $customer->id])->actingAs($customer)
            ->get(route('booking.create', [
                'room_ids' => [$room->id],
                'check_in' => now('Asia/Ho_Chi_Minh')->addDay()->toDateString(),
                'check_out' => now('Asia/Ho_Chi_Minh')->addDays(2)->toDateString(),
                'adults' => 1,
                'children' => 0,
            ]))
            ->assertOk();

        $response->assertSee('id="btnSubmitStep1"', false)
            ->assertDontSee('bookingForm\').requestSubmit', false);
    }

    private function createCustomer(string $email): User
    {
        return User::create([
            'username' => $email,
            'fullname' => 'Audit Customer',
            'email' => $email,
            'phone' => '0912345678',
            'password' => Hash::make('Password123!'),
            'role' => 'customer',
            'verified' => true,
        ]);
    }

    private function createInternal(string $email, string $role): User
    {
        $roleModel = Role::firstOrCreate(['slug' => $role], ['name' => $role === 'admin' ? 'Quản trị viên' : 'Nhân viên lễ tân']);

        return User::create([
            'username' => strstr($email, '@', true),
            'fullname' => 'Audit Operator',
            'email' => $email,
            'phone' => '0912345678',
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'role_id' => $roleModel->id,
            'verified' => true,
        ]);
    }

    private function createRoomType(string $name, float $price, int $adults = 2, int $children = 1, int $guests = 3): RoomType
    {
        return RoomType::create([
            'type_name' => $name.' '.uniqid(),
            'price' => $price,
            'max_adults' => $adults,
            'max_children' => $children,
            'max_guests' => $guests,
        ]);
    }
}
