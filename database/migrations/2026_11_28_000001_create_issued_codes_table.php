<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issued_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 6)->unique();
            $table->string('purpose', 24)->default('device_claim');
            $table->string('device_uid', 64)->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        // Backfill any currently active pairing_code / box_code so they can never be re-issued
        if (Schema::hasTable('devices')) {
            $now = now();
            $devices = DB::table('devices')->select(['device_uid', 'user_id', 'pairing_code', 'box_code'])->get();
            foreach ($devices as $dev) {
                if (! empty($dev->pairing_code)) {
                    DB::table('issued_codes')->insertOrIgnore([
                        'code' => strtoupper($dev->pairing_code),
                        'purpose' => 'device_claim',
                        'device_uid' => $dev->device_uid,
                        'user_id' => $dev->user_id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
                if (! empty($dev->box_code)) {
                    DB::table('issued_codes')->insertOrIgnore([
                        'code' => strtoupper($dev->box_code),
                        'purpose' => 'box_pair',
                        'device_uid' => $dev->device_uid,
                        'user_id' => $dev->user_id,
                        'used_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('issued_codes');
    }
};
