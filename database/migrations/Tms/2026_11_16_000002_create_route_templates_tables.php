<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('route_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->foreignId('origin_pool_id')->nullable()->constrained('location_pools')->nullOnDelete();
            $table->foreignId('destination_pool_id')->nullable()->constrained('location_pools')->nullOnDelete();
            $table->decimal('total_distance_km', 8, 2)->default(0);
            $table->unsignedInteger('estimated_duration_minutes')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('route_template_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_template_id')->constrained('route_templates')->cascadeOnDelete();
            $table->foreignId('location_pool_id')->nullable()->constrained('location_pools')->nullOnDelete();
            $table->string('pool_type'); // keberangkatan, pool, loading, pool_after_loading, unloading, pulang
            $table->unsignedInteger('sequence_order');
            $table->unsignedInteger('eta_offset_minutes')->default(0);
            $table->boolean('requires_wac')->default(false);
            $table->boolean('is_default')->default(true);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('route_template_stops');
        Schema::dropIfExists('route_templates');
    }
};

