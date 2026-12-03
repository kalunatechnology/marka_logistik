<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained('deliveries')->cascadeOnDelete();
            $table->foreignId('loading_detail_id')->nullable()->constrained('loading_details')->nullOnDelete();
            $table->foreignId('delivery_pool_id')->nullable()->constrained('delivery_pools')->nullOnDelete();
            $table->string('event_code');
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->json('metadata')->nullable();
            $table->dateTime('occurred_at');
            $table->timestamps();
        });

        Schema::create('delivery_status_histories', function (Blueprint $table) {
            $table->id();
            $table->string('trackable_type');
            $table->unsignedBigInteger('trackable_id');
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('location_pool_id')->nullable()->constrained('location_pools')->nullOnDelete();
            $table->string('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['trackable_type', 'trackable_id']);
        });

        Schema::create('vehicle_location_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained('deliveries')->cascadeOnDelete();
            $table->foreignId('trailer_id')->nullable()->constrained('trailers')->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->string('latitude');
            $table->string('longitude');
            $table->decimal('speed_kmh', 6, 2)->nullable();
            $table->decimal('heading', 6, 2)->nullable();
            $table->dateTime('recorded_at');
            $table->timestamps();
        });

        Schema::create('delivery_asset_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained('deliveries')->cascadeOnDelete();
            $table->foreignId('trailer_id')->nullable()->constrained('trailers')->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->foreignId('assistant_driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->foreignId('start_pool_id')->nullable()->constrained('location_pools')->nullOnDelete();
            $table->foreignId('end_pool_id')->nullable()->constrained('location_pools')->nullOnDelete();
            $table->unsignedBigInteger('start_odometer_km')->nullable();
            $table->unsignedBigInteger('end_odometer_km')->nullable();
            $table->string('handover_reason')->nullable();
            $table->dateTime('assigned_at')->nullable();
            $table->dateTime('released_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('delivery_asset_logs');
        Schema::dropIfExists('vehicle_location_logs');
        Schema::dropIfExists('delivery_status_histories');
        Schema::dropIfExists('tracking_events');
    }
};

