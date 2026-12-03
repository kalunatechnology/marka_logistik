<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        if (!Schema::hasTable('cold_recall_campaigns')) {
            Schema::create('cold_recall_campaigns', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->string('recall_code', 48)->unique();
                $table->string('batch_lot_number', 100)->index();
                $table->string('sku_code', 64)->nullable()->index();
                $table->string('severity', 32); // CLASS_I_CRITICAL | CLASS_II_HIGH | CLASS_III_ADVISORY
                $table->text('reason');
                $table->string('status', 24)->default('ACTIVE'); // ACTIVE | CONTAINED | CLOSED
                $table->unsignedInteger('affected_chambers_count')->default(0);
                $table->unsignedInteger('affected_orders_count')->default(0);
                $table->decimal('total_affected_qty', 14, 3)->default(0);
                $table->unsignedBigInteger('initiated_by')->nullable()->index();
                $table->dateTime('closed_at')->nullable();
                $table->timestamps();

                $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
                $table->foreign('initiated_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('cold_capa_dispositions')) {
            Schema::create('cold_capa_dispositions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->unsignedBigInteger('cold_chain_shipment_id')->index();
                $table->unsignedBigInteger('cold_recall_campaign_id')->nullable()->index();
                $table->unsignedBigInteger('movement_exception_id')->nullable()->index();
                $table->string('decision', 32); // RELEASE_WITH_DEVIATION | RE_INSPECT_LAB | QUARANTINE_HOLD | DESTROY_COD
                $table->string('root_cause_category', 40); // REEFER_MECHANICAL | DOOR_PROTOCOL | DOCK_DELAY | SENSOR_DRIFT | PACKAGING | OTHER
                $table->text('root_cause_detail');
                $table->text('corrective_action');
                $table->text('preventive_action');
                $table->decimal('disposed_qty', 14, 3)->default(0);
                $table->string('cod_certificate_number', 64)->nullable()->unique();
                $table->unsignedBigInteger('decided_by')->nullable()->index();
                $table->dateTime('decided_at');
                $table->timestamps();

                $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
                $table->foreign('cold_chain_shipment_id')->references('id')->on('cold_chain_shipments')->cascadeOnDelete();
                $table->foreign('cold_recall_campaign_id')->references('id')->on('cold_recall_campaigns')->nullOnDelete();
                $table->foreign('movement_exception_id')->references('id')->on('movement_exceptions')->nullOnDelete();
                $table->foreign('decided_by')->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('cold_capa_dispositions');
        Schema::dropIfExists('cold_recall_campaigns');
    }
};
