<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tank master data (one row per tank / SCADA tag group).
        Schema::create('scada_tanks', function (Blueprint $t) {
            $t->id();
            $t->string('scada_id', 50)->unique();
            $t->unsignedSmallInteger('tank_no');
            $t->unsignedTinyInteger('area');
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->string('product', 30);
            $t->unsignedInteger('capacity_l');
            $t->decimal('max_height_m', 8, 3);
            $t->decimal('volume_factor', 6, 4)->default(1.25);
            // Optional per-tank alarm limits (metres). NULL = calculated from max height.
            $t->decimal('limit_hh_m', 8, 3)->nullable();
            $t->decimal('limit_h_m', 8, 3)->nullable();
            $t->decimal('limit_l_m', 8, 3)->nullable();
            $t->decimal('limit_ll_m', 8, 3)->nullable();
            $t->boolean('is_active')->default(true);
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
        });

        // Latest reading per tank (what the dashboard shows).
        Schema::create('scada_readings', function (Blueprint $t) {
            $t->unsignedBigInteger('tank_id')->primary();
            $t->decimal('level_m', 8, 3)->nullable();
            $t->decimal('temperature_c', 6, 2)->nullable();
            $t->unsignedBigInteger('volume_l')->nullable();
            $t->decimal('current_ma', 6, 3)->nullable();
            $t->string('quality', 10)->default('valid');
            $t->dateTime('measured_at');
            $t->dateTime('received_at');
            $t->unsignedBigInteger('token_id')->nullable();
            $t->foreign('tank_id')->references('id')->on('scada_tanks')->cascadeOnDelete();
        });

        // Time series for trends and reports (downsampled, see config/scada.php).
        Schema::create('scada_reading_history', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tank_id');
            $t->decimal('level_m', 8, 3)->nullable();
            $t->decimal('temperature_c', 6, 2)->nullable();
            $t->unsignedBigInteger('volume_l')->nullable();
            $t->decimal('current_ma', 6, 3)->nullable();
            $t->string('quality', 10)->default('valid');
            $t->dateTime('measured_at');
            $t->dateTime('received_at');
            $t->unique(['tank_id', 'measured_at']);
            $t->index('measured_at');
            $t->foreign('tank_id')->references('id')->on('scada_tanks')->cascadeOnDelete();
        });

        // API tokens given to the SCADA side. Only the SHA-256 hash is stored.
        Schema::create('scada_api_tokens', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->char('token_hash', 64)->unique();
            $t->string('token_hint', 16);
            $t->text('allowed_ips')->nullable();
            $t->dateTime('expires_at')->nullable();
            $t->dateTime('last_used_at')->nullable();
            $t->string('last_used_ip', 45)->nullable();
            $t->dateTime('revoked_at')->nullable();
            $t->dateTime('created_at')->nullable();
        });

        // Feeds the "Recent synchronization log" on the Integration Status tab.
        Schema::create('scada_sync_log', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('token_id')->nullable();
            $t->boolean('ok');
            $t->unsignedSmallInteger('received')->default(0);
            $t->unsignedSmallInteger('accepted')->default(0);
            $t->string('message', 255);
            $t->string('ip', 45)->nullable();
            $t->dateTime('created_at');
            $t->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scada_sync_log');
        Schema::dropIfExists('scada_api_tokens');
        Schema::dropIfExists('scada_reading_history');
        Schema::dropIfExists('scada_readings');
        Schema::dropIfExists('scada_tanks');
    }
};