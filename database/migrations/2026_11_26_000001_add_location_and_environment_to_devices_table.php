<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->string('location_name', 80)->nullable()->after('last_seen_at');
            $table->decimal('latitude', 10, 7)->nullable()->after('location_name');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->decimal('env_temperature_c', 5, 1)->nullable()->after('longitude');
            $table->decimal('env_pm25', 6, 1)->nullable()->after('env_temperature_c');
            $table->unsignedInteger('env_us_aqi')->nullable()->after('env_pm25');
            $table->timestamp('env_updated_at')->nullable()->after('env_us_aqi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn([
                'location_name',
                'latitude',
                'longitude',
                'env_temperature_c',
                'env_pm25',
                'env_us_aqi',
                'env_updated_at',
            ]);
        });
    }
};
