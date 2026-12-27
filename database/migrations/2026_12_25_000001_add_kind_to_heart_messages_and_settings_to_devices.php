<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('heart_messages', function (Blueprint $table) {
            $table->string('kind', 24)->default('missing')->after('message_text');
        });

        Schema::table('devices', function (Blueprint $table) {
            $table->json('settings')->nullable()->after('env_updated_at');
            $table->unsignedInteger('settings_version')->default(0)->after('settings');
        });
    }

    public function down(): void
    {
        Schema::table('heart_messages', function (Blueprint $table) {
            $table->dropColumn('kind');
        });

        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn(['settings', 'settings_version']);
        });
    }
};
