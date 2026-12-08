<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Room extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'room_number', 'room_type_id', 'floor', 'status',
        'needs_cleaning', 'cleaning_requested_at',
    ];

    protected $casts = [
        'needs_cleaning' => 'boolean',
        'cleaning_requested_at' => 'datetime',
    ];

    const STATUS_AVAILABLE   = 'available';
    const STATUS_BOOKED      = 'booked';
    const STATUS_OCCUPIED    = 'occupied';
    const STATUS_CLEANING    = 'cleaning';
    const STATUS_MAINTENANCE = 'maintenance';
    const STATUS_OVERDUE     = 'overdue';

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }

    public function bookings()
    {
        return $this->belongsToMany(Booking::class, 'booking_rooms');
    }

    public function faceProfiles()
    {
        return $this->hasMany(FaceProfile::class);
    }

    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_AVAILABLE;
    }

    /**
     * Trạng thái vật lý hôm nay (occupied / cleaning / overdue) chỉ chặn nhận phòng ngay trong ngày hôm nay.
     * Với ngày nhận phòng ở tương lai (> hôm nay), chỉ trạng thái bảo trì (maintenance) mới chặn đặt phòng;
     * trùng lịch theo ngày được kiểm soát bởi Booking::reservedRoomIds($checkIn, $checkOut).
     */
    public function isBookableForCheckIn(string $checkIn): bool
    {
        $today = now('Asia/Ho_Chi_Minh')->toDateString();
        if ($checkIn > $today) {
            return $this->status !== self::STATUS_MAINTENANCE;
        }

        return $this->status === self::STATUS_AVAILABLE;
    }

    public function scopeBookableForCheckIn($query, string $checkIn)
    {
        $today = now('Asia/Ho_Chi_Minh')->toDateString();
        if ($checkIn > $today) {
            return $query->where('status', '!=', self::STATUS_MAINTENANCE);
        }

        return $query->where('status', self::STATUS_AVAILABLE);
    }

    public function galleryImagePaths(): array
    {
        $paths = Storage::disk('public')->files('room-galleries/'.$this->getKey());
        sort($paths, SORT_STRING);

        return $paths;
    }

    public function galleryImageUrls(): array
    {
        return array_map(fn (string $path) => Storage::disk('public')->url($path), $this->galleryImagePaths());
    }

    public function getImageUrlAttribute(): string
    {
        return $this->galleryImageUrls()[0] ?? $this->roomType?->image_url ?? asset('images/rooms/default.jpg');
    }
}
