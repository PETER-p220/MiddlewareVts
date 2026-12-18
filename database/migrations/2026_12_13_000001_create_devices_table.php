<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('imei', 20)->unique();
            $table->string('name')->nullable();
            $table->string('plate')->nullable();
            $table->unsignedSmallInteger('speed_limit')->nullable();

            $table->boolean('connected')->default(false);
            $table->string('last_ip', 45)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('last_connected_at')->nullable();
            $table->timestamp('last_disconnected_at')->nullable();
            $table->boolean('offline_alerted')->default(false);

            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->unsignedSmallInteger('speed')->nullable();
            $table->boolean('ignition')->nullable();
            $table->unsignedInteger('external_voltage')->nullable();
            $table->unsignedInteger('battery_voltage')->nullable();

            $table->string('firmware')->nullable();
            $table->json('params')->nullable();
            $table->json('baseline')->nullable();
            $table->timestamp('config_checked_at')->nullable();

            $table->timestamps();
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('imei', 20)->nullable();
            $table->string('type', 40)->index();
            $table->string('severity', 10)->default('warning');
            $table->text('message');
            $table->json('data')->nullable();
            $table->timestamp('acknowledged_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alerts');
        Schema::dropIfExists('devices');
    }
};
