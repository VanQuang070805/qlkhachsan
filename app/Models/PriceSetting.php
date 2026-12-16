<?php

namespace App\Models;

use App\Support\StayDates;
use Illuminate\Database\Eloquent\Model;

class PriceSetting extends Model
{
    protected $table = 'price_settings';

    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'adjustment_type',
        'adjustment_value',
        'status',
    ];

    protected $casts = [
        'status'           => 'boolean',
        'adjustment_value' => 'float',
    ];

    /**
     * Kiểm tra trùng lặp khoảng thời gian sự kiện.
     */
    public function checkOverlap(string $startDate, string $endDate, ?int $excludeId = null): bool
    {
        $query = self::where('status', 1)
            ->where('start_date', '<=', $endDate)
            ->where('end_date', '>=', $startDate);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Tính giá một đêm cụ thể dựa trên các chính sách điều chỉnh giá đang kích hoạt.
     */
    public static function priceForNight(float $basePrice, string $dateString, ?iterable $activeSettings = null): float
    {
        $priceSettings = $activeSettings ?? self::where('status', 1)->orderBy('start_date')->orderBy('id')->get();
        $nightPrice = $basePrice;

        foreach ($priceSettings as $setting) {
            $sd = $setting->start_date instanceof \DateTimeInterface ? $setting->start_date->format('Y-m-d') : $setting->start_date;
            $ed = $setting->end_date instanceof \DateTimeInterface ? $setting->end_date->format('Y-m-d') : $setting->end_date;

            if ($dateString >= $sd && $dateString <= $ed) {
                if ($setting->adjustment_type === 'percent') {
                    $nightPrice += $basePrice * ($setting->adjustment_value / 100);
                } else {
                    $nightPrice += $setting->adjustment_value;
                }
                break; // Chỉ áp dụng 1 mức điều chỉnh
            }
        }

        return round($nightPrice);
    }

    /**
     * Tính toán tổng giá phòng cho một khoảng ngày lưu trú dựa trên các dịp lễ tết kích hoạt.
     */
    public static function calculateTotalPrice(float $basePrice, string $checkIn, string $checkOut, bool $validateWindow = true): float
    {
        if ($validateWindow) {
            StayDates::validate($checkIn, $checkOut);
        }

        $priceSettings = self::where('status', 1)->orderBy('start_date')->orderBy('id')->get();
        $totalPrice = 0;

        $startDate = new \DateTime($checkIn);
        $endDate = new \DateTime($checkOut);

        if ($endDate <= $startDate) {
            return 0.0;
        }

        $currentDate = clone $startDate;

        // Loop qua từng đêm (trừ ngày checkout)
        while ($currentDate < $endDate) {
            $totalPrice += self::priceForNight($basePrice, $currentDate->format('Y-m-d'), $priceSettings);
            $currentDate->modify('+1 day');
        }

        return round($totalPrice);
    }
}
