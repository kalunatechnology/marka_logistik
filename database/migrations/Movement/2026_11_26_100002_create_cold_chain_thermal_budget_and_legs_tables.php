<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom Thermal Budget & Stability pada cold_chain_shipments
        if (Schema::hasTable('cold_chain_shipments')) {
            Schema::table('cold_chain_shipments', function (Blueprint $table) {
                if (!Schema::hasColumn('cold_chain_shipments', 'max_excursion_budget_min')) {
                    $table->unsignedInteger('max_excursion_budget_min')->default(30)->after('compliance_status');
                }
                if (!Schema::hasColumn('cold_chain_shipments', 'cumulative_excursion_min')) {
                    $table->decimal('cumulative_excursion_min', 8, 2)->default(0)->after('max_excursion_budget_min');
                }
                if (!Schema::hasColumn('cold_chain_shipments', 'degree_minutes_exposure')) {
                    $table->decimal('degree_minutes_exposure', 10, 2)->default(0)->after('cumulative_excursion_min');
                }
                if (!Schema::hasColumn('cold_chain_shipments', 'thermal_risk_score')) {
                    $table->unsignedTinyInteger('thermal_risk_score')->default(0)->after('degree_minutes_exposure');
                }
                if (!Schema::hasColumn('cold_chain_shipments', 'release_decision')) {
                    $table->string('release_decision', 32)->default('PENDING')->after('thermal_risk_score');
                }
                if (!Schema::hasColumn('cold_chain_shipments', 'capa_status')) {
                    $table->string('capa_status', 32)->nullable()->after('release_decision');
                }
            });
        }

        // 2. Buat tabel cold_shipment_legs
        if (!Schema::hasTable('cold_shipment_legs')) {
            Schema::create('cold_shipment_legs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->unsignedBigInteger('cold_chain_shipment_id');
                $table->unsignedTinyInteger('leg_sequence')->default(1);
                $table->string('leg_type', 32)->default('FIRST_MILE'); // FIRST_MILE, LINEHAUL, COLD_CROSS_DOCK, LAST_MILE
                $table->string('origin_label');
                $table->string('destination_label');
                $table->unsignedBigInteger('reefer_compartment_id')->nullable();
                $table->unsignedBigInteger('target_chamber_id')->nullable();
                $table->dateTime('handoff_start_at')->nullable();
                $table->dateTime('handoff_end_at')->nullable();
                $table->decimal('thermal_exposure_min', 8, 2)->default(0);
                $table->decimal('handoff_temp_c', 6, 2)->nullable();
                $table->string('status', 32)->default('PLANNED'); // PLANNED, PRE_COOLING, IN_TRANSIT, AT_HUB_HANDOFF, COMPLETED
                $table->timestamps();

                $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
                $table->foreign('cold_chain_shipment_id')->references('id')->on('cold_chain_shipments')->cascadeOnDelete();
                $table->foreign('reefer_compartment_id')->references('id')->on('reefer_compartments')->nullOnDelete();
                $table->foreign('target_chamber_id')->references('id')->on('cold_chambers')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cold_shipment_legs');

        if (Schema::hasTable('cold_chain_shipments')) {
            Schema::table('cold_chain_shipments', function (Blueprint $table) {
                $columns = [
                    'release_decision',
                    'thermal_risk_score',
                    'degree_minutes_exposure',
                    'cumulative_excursion_min',
                    'max_excursion_budget_min',
                ];
                foreach ($columns as $col) {
                    if (Schema::hasColumn('cold_chain_shipments', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
