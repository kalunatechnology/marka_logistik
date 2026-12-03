<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('movement_telemetry_logs')) {
            Schema::create('movement_telemetry_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->foreignId('movement_order_id')->constrained('movement_orders')->cascadeOnDelete();
                $table->string('sensor_id', 64)->nullable();
                $table->decimal('temperature_c', 6, 2)->nullable();
                $table->decimal('humidity_pct', 5, 2)->nullable();
                $table->boolean('door_open')->default(false);
                $table->boolean('is_excursion')->default(false)->index();
                $table->string('latitude', 32)->nullable();
                $table->string('longitude', 32)->nullable();
                $table->dateTime('recorded_at');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('movement_exceptions')) {
            Schema::create('movement_exceptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->foreignId('movement_order_id')->constrained('movement_orders')->cascadeOnDelete();
                $table->string('exception_type', 48)->index();
                $table->string('severity', 24)->default('HIGH')->index();
                $table->string('status', 24)->default('OPEN')->index();
                $table->string('title');
                $table->text('description')->nullable();
                $table->text('root_cause')->nullable();
                $table->unsignedBigInteger('reported_by')->nullable();
                $table->unsignedBigInteger('resolved_by')->nullable();
                $table->dateTime('escalated_at')->nullable();
                $table->dateTime('resolved_at')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('movement_outbox_events')) {
            Schema::create('movement_outbox_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->foreignId('movement_order_id')->nullable()->constrained('movement_orders')->nullOnDelete();
                $table->string('event_type', 80)->index();
                $table->string('target_erp_module', 64)->default('Inventory V2');
                $table->string('idempotency_key', 120)->unique();
                $table->json('payload');
                $table->string('status', 24)->default('PENDING')->index();
                $table->unsignedInteger('attempts')->default(0);
                $table->text('last_error')->nullable();
                $table->dateTime('dispatched_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('movement_outbox_events');
        Schema::dropIfExists('movement_exceptions');
        Schema::dropIfExists('movement_telemetry_logs');
    }
};
