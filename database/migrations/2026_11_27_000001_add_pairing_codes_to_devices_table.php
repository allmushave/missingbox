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
            $table->string('pairing_code', 8)->nullable()->unique()->after('device_uid');
            $table->string('box_code', 8)->nullable()->unique()->after('pairing_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropUnique(['pairing_code']);
            $table->dropUnique(['box_code']);
            $table->dropColumn(['pairing_code', 'box_code']);
        });
    }
};
