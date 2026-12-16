<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hotel_settings')) {
            Schema::create('hotel_settings', function (Blueprint $table) {
                $table->string('key', 100)->primary();
                $table->string('value', 255)->nullable();
                $table->timestamps();
            });
        }

        $now = now();
        $defaults = [
            'check_in_hour' => '14',
            'early_check_in_hour' => '12',
            'check_in_cutoff_hour' => '18',
        ];

        foreach ($defaults as $key => $value) {
            DB::table('hotel_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value, 'created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_settings');
    }
};
