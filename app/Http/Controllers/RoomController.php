<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\PriceSetting;
use App\Models\Room;
use App\Models\RoomType;
use App\Support\StayDates;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RoomController extends Controller
{
    /**
     * Danh sách loại phòng + form tìm kiếm
     */
    public function index(Request $request)
    {
        $now = now('Asia/Ho_Chi_Minh');
        $cutoffHour = \App\Services\CheckInConfig::cutoffHour();
        $cutoffLabel = \App\Services\CheckInConfig::cutoffTimeLabel();
        $earliestCheckIn = \App\Services\CheckInConfig::earliestCheckInDate($now);

        $searchSubmitted = $request->boolean('search');
        $filters = [];
        if ($searchSubmitted) {
            $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
                'q' => ['nullable', 'string', 'max:100'],
                'check_in' => ['required', 'date_format:Y-m-d'],
                'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
                'adults' => ['required', 'integer', 'min:1', 'max:20'],
                'children' => ['required', 'integer', 'min:0', 'max:20'],
            ]);
            if ($validator->fails()) {
                if ($request->expectsJson()) {
                    throw new ValidationException($validator);
                }

                return redirect()->route('rooms.index')
                    ->withErrors($validator)
                    ->with('error', $validator->errors()->first());
            }
            $filters = $validator->validated();
        }

        $checkIn = $filters['check_in'] ?? $earliestCheckIn->toDateString();
        $checkOut = $filters['check_out'] ?? $earliestCheckIn->copy()->addDay()->toDateString();
        if ($searchSubmitted && $checkIn < $earliestCheckIn->toDateString()) {
            $msg = $now->hour >= $cutoffHour
                ? "Từ {$cutoffLabel}, vui lòng chọn ngày nhận phòng từ ngày mai."
                : 'Ngày nhận phòng không thể ở trong quá khứ.';
            if ($request->expectsJson()) {
                throw ValidationException::withMessages(['check_in' => $msg]);
            }

            return redirect()->route('rooms.index')
                ->withErrors(['check_in' => $msg])
                ->with('error', $msg);
        }
        try {
            StayDates::validate($checkIn, $checkOut);
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                throw $e;
            }

            return redirect()->route('rooms.index')
                ->withErrors($e->errors())
                ->with('error', collect($e->errors())->flatten()->first());
        }

        $adults = (int) ($filters['adults'] ?? 1);
        $children = (int) ($filters['children'] ?? 0);
        $nights = Carbon::parse($checkIn)->diffInDays(Carbon::parse($checkOut));
        $reservedRoomIds = Booking::reservedRoomIds($checkIn, $checkOut)
            ->map(fn ($id) => (int) $id)
            ->flip();

        $roomTypes = RoomType::with(['amenities', 'rooms'])
            ->when(filled($filters['q'] ?? null), function ($query) use ($filters) {
                $terms = array_values(array_filter(array_map('trim', explode(',', $filters['q']))));
                $query->where(function ($match) use ($terms) {
                    foreach ($terms as $index => $term) {
                        $clause = fn ($item) => $item
                            ->where('type_name', 'like', "%{$term}%")
                            ->orWhere('description', 'like', "%{$term}%")
                            ->orWhereHas('amenities', fn ($amenities) => $amenities->where('amenity_name', 'like', "%{$term}%"));

                        $index === 0 ? $match->where($clause) : $match->orWhere($clause);
                    }
                });
            })
            ->get()
            ->map(function (RoomType $type) use ($reservedRoomIds, $checkIn, $checkOut, $nights) {
                $type->available_count = $type->rooms->filter(fn (Room $room) =>
                    $room->isBookableForCheckIn($checkIn) && ! $reservedRoomIds->has((int) $room->id)
                )->count();
                $type->price = round(PriceSetting::calculateTotalPrice((float) $type->price, $checkIn, $checkOut) / max($nights, 1));

                return $type;
            });

        if ($searchSubmitted) {
            $guestCount = $adults + $children;
            $roomTypes = $roomTypes->filter(fn (RoomType $type) =>
                $type->available_count > 0
                && $type->available_count * (int) $type->max_adults >= $adults
                && ($children === 0 || $type->available_count * (int) $type->max_children >= $children)
                && $type->available_count * (int) $type->max_guests >= $guestCount
            )->values();
        }

        $filters = [
            'q' => $filters['q'] ?? '',
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'adults' => $adults,
            'children' => $children,
        ];
        $roomTypeOptions = RoomType::query()->orderBy('type_name')->pluck('type_name');

        return view('room.index', [
            'rooms' => $roomTypes,
            'roomTypeOptions' => $roomTypeOptions,
            'filters' => $filters,
            'earliestCheckIn' => $earliestCheckIn->toDateString(),
            'searchSubmitted' => $searchSubmitted,
        ]);
    }

    /**
     * Tìm phòng theo ngày, số khách
     */
    public function search(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'check_in' => 'required|date|after_or_equal:today',
            'check_out' => 'required|date|after:check_in',
            'adults' => 'required|integer|min:1',
            'children' => 'nullable|integer|min:0',
        ]);
        if ($validator->fails()) {
            if ($request->expectsJson()) {
                throw new ValidationException($validator);
            }

            return redirect()->route('rooms.index')
                ->withErrors($validator)
                ->with('error', $validator->errors()->first());
        }

        $earliestCheckIn = \App\Services\CheckInConfig::earliestCheckInDate()->toDateString();
        if ($request->check_in < $earliestCheckIn) {
            $cutoffLabel = \App\Services\CheckInConfig::cutoffTimeLabel();
            $msg = "Từ {$cutoffLabel}, vui lòng chọn ngày nhận phòng từ ngày mai.";
            if ($request->expectsJson()) {
                throw ValidationException::withMessages(['check_in' => $msg]);
            }

            return redirect()->route('rooms.index')
                ->withErrors(['check_in' => $msg])
                ->with('error', $msg);
        }

        $checkIn = $request->check_in;
        $checkOut = $request->check_out;
        try {
            StayDates::validate($checkIn, $checkOut);
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                throw $e;
            }

            return redirect()->route('rooms.index')
                ->withErrors($e->errors())
                ->with('error', collect($e->errors())->flatten()->first());
        }
        $adults = (int) $request->adults;
        $children = (int) ($request->children ?? 0);
        $guests = $adults + $children;
        $nights = Carbon::parse($checkIn)->diffInDays($checkOut);

        $bookedRoomIds = Booking::reservedRoomIds($checkIn, $checkOut);

        $roomTypes = RoomType::with(['amenities', 'rooms'])
            ->whereHas('rooms')
            ->withCount(['rooms as inventory_count'])
            ->get()
            ->map(function ($type) use ($bookedRoomIds, $checkIn) {
                $type->available_count = $type->rooms->filter(
                    fn ($r) => ! $bookedRoomIds->contains($r->id) && $r->isBookableForCheckIn($checkIn)
                )->count();

                return $type;
            })
            ->filter(fn ($type) =>
                $type->available_count > 0
                && $type->available_count * (int) $type->max_adults >= $adults
                && ($children === 0 || $type->available_count * (int) $type->max_children >= $children)
                && $type->available_count * (int) $type->max_guests >= $guests
            )->values();

        foreach ($roomTypes as $roomType) {
            $totalAdjustedPrice = PriceSetting::calculateTotalPrice((float) $roomType->price, $checkIn, $checkOut);
            $roomType->price = round($totalAdjustedPrice / max($nights, 1));

            $roomType->available_rooms = $roomType->rooms->map(function ($r) use ($bookedRoomIds) {
                $r->is_booked = $bookedRoomIds->contains($r->id);

                return $r;
            })->sortBy(['floor', 'room_number']);
        }

        $allAmenities = \App\Models\Amenity::all();

        return view('room.search', compact(
            'roomTypes', 'checkIn', 'checkOut',
            'adults', 'children', 'nights',
            'allAmenities'
        ));
    }

    /**
     * Chi tiết loại phòng
     */
    public function detail(int $id, Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'check_in' => 'nullable|required_with:check_out|date|after_or_equal:today',
            'check_out' => 'nullable|required_with:check_in|date|after:check_in',
            'adults' => 'nullable|integer|min:1|max:20',
            'children' => 'nullable|integer|min:0|max:20',
        ]);
        if ($validator->fails()) {
            if ($request->expectsJson()) {
                throw new ValidationException($validator);
            }

            return redirect()->route('rooms.detail', $id)
                ->withErrors($validator)
                ->with('error', $validator->errors()->first());
        }

        $earliestCheckIn = \App\Services\CheckInConfig::earliestCheckInDate()->toDateString();
        if ($request->filled('check_in') && $request->check_in < $earliestCheckIn) {
            $cutoffLabel = \App\Services\CheckInConfig::cutoffTimeLabel();
            $msg = "Từ {$cutoffLabel}, vui lòng chọn ngày nhận phòng từ ngày mai.";
            if ($request->expectsJson()) {
                throw ValidationException::withMessages(['check_in' => $msg]);
            }

            return redirect()->route('rooms.detail', $id)
                ->withErrors(['check_in' => $msg])
                ->with('error', $msg);
        }

        $room = RoomType::with(['amenities', 'reviews.user'])->findOrFail($id);
        $avgRating = $room->averageRating();

        $checkIn = $request->check_in ?: $earliestCheckIn;
        $checkOut = $request->check_out ?: Carbon::parse($checkIn)->addDay()->toDateString();
        try {
            StayDates::validate($checkIn, $checkOut);
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                throw $e;
            }

            return redirect()->route('rooms.detail', $id)
                ->withErrors($e->errors())
                ->with('error', collect($e->errors())->flatten()->first());
        }

        $bookedRoomIds = collect();
        $totalAdjustedPrice = (float) $room->price;
        if ($checkIn && $checkOut) {
            $nights = Carbon::parse($checkIn)->diffInDays(Carbon::parse($checkOut));
            $totalAdjustedPrice = PriceSetting::calculateTotalPrice((float) $room->price, $checkIn, $checkOut);
            $room->price = round($totalAdjustedPrice / max($nights, 1));

            $bookedRoomIds = Booking::reservedRoomIds($checkIn, $checkOut);
        }

        $allRoomsOfType = Room::where('room_type_id', $id)
            ->orderBy('floor')
            ->orderBy('room_number')
            ->get()
            ->map(function ($r) use ($bookedRoomIds) {
                $r->is_booked = $bookedRoomIds->contains($r->id);

                return $r;
            });

        if ($request->expectsJson()) {
            return response()->json([
                'available_ids' => $allRoomsOfType->filter(fn ($item) => ! $item->is_booked && $item->isBookableForCheckIn($checkIn))->pluck('id')->values(),
                'rooms' => $allRoomsOfType->map(fn ($item) => [
                    'id' => $item->id,
                    'available' => ! $item->is_booked && $item->isBookableForCheckIn($checkIn),
                    'status' => $item->is_booked ? 'reserved' : ($item->isBookableForCheckIn($checkIn) ? 'available' : $item->status),
                ])->values(),
                'nightly_price' => (int) round((float) $room->price),
                'stay_total_per_room' => (int) round($totalAdjustedPrice),
            ])->header('Cache-Control', 'no-store');
        }

        $adults = (int) ($request->adults ?? 1);
        $children = (int) ($request->children ?? 0);

        return view('room.detail', compact(
            'room', 'avgRating',
            'allRoomsOfType', 'bookedRoomIds',
            'checkIn', 'checkOut',
            'adults', 'children'
        ));
    }

    /**
     * Danh sách tiện nghi của loại phòng (AJAX)
     */
    public function amenities(int $id)
    {
        $roomType = RoomType::with('amenities')->findOrFail($id);

        return response()->json($roomType->amenities);
    }
}
