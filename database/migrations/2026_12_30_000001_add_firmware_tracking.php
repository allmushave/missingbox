<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table): void {
            $table->string('firmware_version', 24)->nullable()->after('settings_version');
        });

        Schema::create('firmware_update_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('device_id')->nullable()->constrained('devices')->nullOnDelete();
            $table->string('device_uid', 64)->nullable()->index();
            $table->string('from_version', 24)->nullable();
            $table->string('to_version', 24);
            $table->string('event', 32);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('firmware_update_logs');

        Schema::table('devices', function (Blueprint $table): void {
            $table->dropColumn('firmware_version');
        });
    }
};
