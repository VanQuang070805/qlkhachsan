<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CheckInConfig
{
    public const DEFAULT_CHECK_IN_HOUR = 14;
    public const DEFAULT_EARLY_CHECK_IN_HOUR = 12;
    public const DEFAULT_CUTOFF_HOUR = 18;
    private const CACHE_KEY = 'hotel_settings:checkin_config';

    /**
     * @return array{check_in_hour: int, early_check_in_hour: int, check_in_cutoff_hour: int}
     */
    public static function all(): array
    {
        $defaults = [
            'check_in_hour' => self::DEFAULT_CHECK_IN_HOUR,
            'early_check_in_hour' => self::DEFAULT_EARLY_CHECK_IN_HOUR,
            'check_in_cutoff_hour' => self::DEFAULT_CUTOFF_HOUR,
        ];

        $loader = static function () use ($defaults): array {
            if (! Schema::hasTable('hotel_settings')) {
                return $defaults;
            }

            $rows = DB::table('hotel_settings')
                ->whereIn('key', array_keys($defaults))
                ->pluck('value', 'key');

            $checkIn = (int) ($rows['check_in_hour'] ?? $defaults['check_in_hour']);
            $early = (int) ($rows['early_check_in_hour'] ?? $defaults['early_check_in_hour']);
            $cutoff = (int) ($rows['check_in_cutoff_hour'] ?? $defaults['check_in_cutoff_hour']);

            // Enforce invariants defensively even if DB was edited manually
            $checkIn = max(10, min(22, $checkIn));
            $early = max(6, min($checkIn, $early));
            $cutoff = max($checkIn + 1, min(23, $cutoff));

            return [
                'check_in_hour' => $checkIn,
                'early_check_in_hour' => $early,
                'check_in_cutoff_hour' => $cutoff,
            ];
        };

        if (app()->runningUnitTests()) {
            return $loader();
        }

        try {
            return Cache::remember(self::CACHE_KEY, 300, $loader);
        } catch (\Throwable) {
            return $loader();
        }
    }

    public static function checkInHour(): int
    {
        return self::all()['check_in_hour'];
    }

    public static function earlyCheckInHour(): int
    {
        return self::all()['early_check_in_hour'];
    }

    public static function cutoffHour(): int
    {
        return self::all()['check_in_cutoff_hour'];
    }

    public static function checkInTimeLabel(): string
    {
        return sprintf('%02d:00', self::checkInHour());
    }

    public static function earlyCheckInTimeLabel(): string
    {
        return sprintf('%02d:00', self::earlyCheckInHour());
    }

    public static function cutoffTimeLabel(): string
    {
        return sprintf('%02d:00', self::cutoffHour());
    }

    public static function earliestCheckInDate(?Carbon $now = null): Carbon
    {
        $now = ($now ?? now('Asia/Ho_Chi_Minh'))->copy()->timezone('Asia/Ho_Chi_Minh');
        $date = $now->copy()->startOfDay();
        if ($now->hour >= self::cutoffHour()) {
            $date->addDay();
        }

        return $date;
    }

    public static function isPastCutoff(?Carbon $now = null): bool
    {
        $now = ($now ?? now('Asia/Ho_Chi_Minh'))->copy()->timezone('Asia/Ho_Chi_Minh');

        return $now->hour >= self::cutoffHour();
    }

    public static function save(int $earlyCheckInHour, int $checkInHour, int $cutoffHour): void
    {
        $now = now();
        $pairs = [
            'early_check_in_hour' => (string) $earlyCheckInHour,
            'check_in_hour' => (string) $checkInHour,
            'check_in_cutoff_hour' => (string) $cutoffHour,
        ];

        foreach ($pairs as $key => $value) {
            DB::table('hotel_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value, 'created_at' => $now, 'updated_at' => $now]
            );
        }

        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable) {
            // Ignore cache driver unavailability
        }
    }
}
