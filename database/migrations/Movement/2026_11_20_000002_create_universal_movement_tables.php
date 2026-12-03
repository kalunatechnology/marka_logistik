<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('movement_profiles')) {
            Schema::create('movement_profiles', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->string('code', 64)->unique();
                $table->string('name');
                $table->string('cluster_code', 64)->index();
                $table->text('description')->nullable();

                // Policy flags
                $table->boolean('requires_transport')->default(true);
                $table->string('object_granularity', 48)->default('SKU_QTY');
                $table->boolean('requires_stock_reconciliation')->default(false);
                $table->boolean('requires_custody_bast')->default(false);
                $table->boolean('requires_temperature_monitoring')->default(false);
                $table->boolean('requires_quarantine_grading')->default(false);
                $table->boolean('requires_epod')->default(false);
                $table->boolean('requires_hazmat_compliance')->default(false);
                $table->boolean('requires_route_permit')->default(false);

                // JSON configuration
                $table->json('stage_gates')->nullable();
                $table->json('required_documents')->nullable();
                $table->json('allowed_dispositions')->nullable();
                $table->json('enabled_ui_sections')->nullable();
                $table->string('default_operation_profile_code', 64)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('movement_orders')) {
            Schema::create('movement_orders', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->string('movement_number', 64)->unique();
                $table->foreignId('movement_profile_id')->constrained('movement_profiles');
                $table->string('source_doc_type', 48)->nullable();
                $table->string('source_doc_number', 100)->nullable();
                $table->string('priority', 24)->default('NORMAL');

                // Origin & Destination (location_pool optional so internal/office moves work)
                $table->unsignedBigInteger('origin_location_id')->nullable()->index();
                $table->string('origin_label');
                $table->string('origin_zone_bin', 100)->nullable();
                $table->unsignedBigInteger('destination_location_id')->nullable()->index();
                $table->string('destination_label');
                $table->string('destination_zone_bin', 100)->nullable();

                // Parties & Custody
                $table->unsignedBigInteger('requester_id')->nullable()->index();
                $table->string('sender_name')->nullable();
                $table->unsignedBigInteger('current_custodian_id')->nullable()->index();
                $table->string('current_custodian_name')->nullable();
                $table->string('recipient_name')->nullable();
                $table->string('recipient_contact', 64)->nullable();
                $table->unsignedBigInteger('approver_id')->nullable()->index();

                // Schedule
                $table->dateTime('planned_dispatch_at')->nullable();
                $table->dateTime('planned_arrival_at')->nullable();
                $table->dateTime('actual_dispatch_at')->nullable();
                $table->dateTime('actual_arrival_at')->nullable();
                $table->dateTime('completed_at')->nullable();

                // 4 Independent Status Dimensions
                $table->string('lifecycle_status', 40)->default('DRAFT')->index();
                $table->string('transport_status', 40)->default('NOT_REQUIRED')->index();
                $table->string('condition_status', 40)->default('NORMAL')->index();
                $table->string('resolution_status', 40)->default('OPEN')->index();

                // Domain-specific attributes (temp thresholds, project code, RMA reason, etc.)
                $table->json('domain_attributes')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('movement_items')) {
            Schema::create('movement_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->foreignId('movement_order_id')->constrained('movement_orders')->cascadeOnDelete();
                $table->string('item_type', 40)->default('SKU');
                $table->string('item_code', 100);
                $table->string('item_name');
                $table->string('uom', 32)->default('PCS');

                // 3-Event Stock Conservation Quantities
                $table->decimal('planned_qty', 14, 3)->default(0);
                $table->decimal('dispatched_qty', 14, 3)->default(0);
                $table->decimal('received_good_qty', 14, 3)->default(0);
                $table->decimal('received_damaged_qty', 14, 3)->default(0);
                $table->decimal('shortage_qty', 14, 3)->default(0);

                // Batch / FEFO / Serialized Asset / Hazmat
                $table->string('batch_lot_number', 100)->nullable();
                $table->date('manufactured_at')->nullable();
                $table->date('expired_at')->nullable();
                $table->string('serial_number', 120)->nullable();
                $table->string('asset_tag', 120)->nullable();
                $table->string('un_number', 32)->nullable();
                $table->string('hazard_class', 32)->nullable();
                $table->string('condition_before', 48)->default('GOOD');
                $table->string('condition_after', 48)->nullable();
                $table->decimal('unit_cost', 16, 2)->nullable();
                $table->json('extra_attributes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('movement_transport_links')) {
            Schema::create('movement_transport_links', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->foreignId('movement_order_id')->constrained('movement_orders')->cascadeOnDelete();
                $table->unsignedBigInteger('delivery_id')->nullable()->index();
                $table->unsignedInteger('leg_sequence')->default(1);
                $table->string('transport_mode', 48)->default('NO_VEHICLE');
                $table->string('carrier_name')->nullable();
                $table->string('vehicle_plate', 40)->nullable();
                $table->string('driver_name')->nullable();
                $table->string('seal_number', 64)->nullable();
                $table->string('reefer_unit_id', 64)->nullable();
                $table->string('status', 40)->default('PLANNED');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('movement_custody_logs')) {
            Schema::create('movement_custody_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->foreignId('movement_order_id')->constrained('movement_orders')->cascadeOnDelete();
                $table->string('handoff_type', 48)->default('BAST');
                $table->unsignedBigInteger('from_custodian_id')->nullable();
                $table->string('from_custodian_name')->nullable();
                $table->unsignedBigInteger('to_custodian_id')->nullable();
                $table->string('to_custodian_name');
                $table->string('location_label')->nullable();
                $table->string('verification_method', 48)->default('DIGITAL_SIGNATURE');
                $table->string('otp_code', 16)->nullable();
                $table->string('signature_ref')->nullable();
                $table->string('photo_ref')->nullable();
                $table->string('latitude', 32)->nullable();
                $table->string('longitude', 32)->nullable();
                $table->text('notes')->nullable();
                $table->dateTime('handed_over_at');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('movement_documents')) {
            Schema::create('movement_documents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->foreignId('movement_order_id')->constrained('movement_orders')->cascadeOnDelete();
                $table->string('document_type', 48);
                $table->string('document_number', 120)->nullable();
                $table->string('file_path')->nullable();
                $table->string('status', 32)->default('ATTACHED');
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->dateTime('verified_at')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('movement_documents');
        Schema::dropIfExists('movement_custody_logs');
        Schema::dropIfExists('movement_transport_links');
        Schema::dropIfExists('movement_items');
        Schema::dropIfExists('movement_orders');
        Schema::dropIfExists('movement_profiles');
    }
};
