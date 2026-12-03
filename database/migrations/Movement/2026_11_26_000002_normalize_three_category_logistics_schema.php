<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. companies.has_bsp_integration
        if (Schema::hasTable('companies') && !Schema::hasColumn('companies', 'has_bsp_integration')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->boolean('has_bsp_integration')->default(false)->after('app_blueprint_code');
            });

            DB::table('companies')->where('code', 'MRK')->update(['has_bsp_integration' => true]);
        }

        // 2. movement_orders normalization & KPI / Depot columns
        if (Schema::hasTable('movement_orders')) {
            Schema::table('movement_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('movement_orders', 'domain_category')) {
                    $table->string('domain_category', 48)->nullable()->index()->after('movement_profile_id');
                }
                foreach ([
                    'origin_gate_in_at',
                    'loading_start_at',
                    'loading_end_at',
                    'dest_gate_in_at',
                    'unloading_start_at',
                    'unloading_end_at',
                    'putaway_completed_at',
                    'pod_verified_at',
                ] as $tsCol) {
                    if (!Schema::hasColumn('movement_orders', $tsCol)) {
                        $table->dateTime($tsCol)->nullable();
                    }
                }
                if (!Schema::hasColumn('movement_orders', 'planned_distance_km')) {
                    $table->decimal('planned_distance_km', 10, 2)->nullable();
                }
                if (!Schema::hasColumn('movement_orders', 'actual_distance_km')) {
                    $table->decimal('actual_distance_km', 10, 2)->nullable();
                }
                if (!Schema::hasColumn('movement_orders', 'empty_distance_km')) {
                    $table->decimal('empty_distance_km', 10, 2)->nullable();
                }
                if (!Schema::hasColumn('movement_orders', 'budget_cost_idr')) {
                    $table->decimal('budget_cost_idr', 16, 2)->nullable();
                }
                if (!Schema::hasColumn('movement_orders', 'actual_cost_idr')) {
                    $table->decimal('actual_cost_idr', 16, 2)->nullable();
                }
                if (!Schema::hasColumn('movement_orders', 'container_number')) {
                    $table->string('container_number', 48)->nullable()->index();
                }
                if (!Schema::hasColumn('movement_orders', 'eir_number')) {
                    $table->string('eir_number', 64)->nullable();
                }
                if (!Schema::hasColumn('movement_orders', 'free_time_expires_at')) {
                    $table->dateTime('free_time_expires_at')->nullable();
                }
                if (!Schema::hasColumn('movement_orders', 'yard_rehandle_count')) {
                    $table->unsignedInteger('yard_rehandle_count')->default(0);
                }
            });

            // Backfill domain_category from companies.app_blueprint_code
            $companies = DB::table('companies')->pluck('app_blueprint_code', 'id');
            foreach ($companies as $cid => $bpCode) {
                $cat = match ($bpCode) {
                    'APP_WAREHOUSE_DIST' => 'WAREHOUSE_DIST',
                    'APP_COLD_CHAIN_FOOD' => 'COLD_CHAIN_FOOD',
                    default => 'THREE_PL_UNIVERSAL',
                };
                DB::table('movement_orders')
                    ->where('company_id', $cid)
                    ->whereNull('domain_category')
                    ->update(['domain_category' => $cat]);
            }
        }

        // 3. movement_ocr_settlements
        if (!Schema::hasTable('movement_ocr_settlements')) {
            Schema::create('movement_ocr_settlements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->foreignId('movement_order_id')->constrained('movement_orders')->cascadeOnDelete();
                $table->string('spm_number', 64)->nullable();
                $table->decimal('voucher_allowance_idr', 16, 2)->default(0);
                $table->decimal('actual_fuel_idr', 16, 2)->default(0);
                $table->decimal('actual_toll_idr', 16, 2)->default(0);
                $table->decimal('actual_other_idr', 16, 2)->default(0);
                $table->decimal('demurrage_detention_idr', 16, 2)->default(0);
                $table->decimal('total_actual_cost_idr', 16, 2)->default(0);
                $table->string('status', 32)->default('DRAFT')->index();
                $table->unsignedBigInteger('cashier_verified_by')->nullable();
                $table->dateTime('cashier_verified_at')->nullable();
                $table->unsignedBigInteger('ar_approved_by')->nullable();
                $table->dateTime('ar_approved_at')->nullable();
                $table->string('invoice_number', 64)->nullable();
                $table->timestamps();
            });
        }

        // 4. cold_chain_shipments (1-to-1 dedicated Cold Chain table)
        if (!Schema::hasTable('cold_chain_shipments')) {
            Schema::create('cold_chain_shipments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->foreignId('movement_order_id')->unique()->constrained('movement_orders')->cascadeOnDelete();
                $table->string('temp_regime', 32)->default('FROZEN');
                $table->decimal('min_temp_c', 6, 2)->default(-22.00);
                $table->decimal('max_temp_c', 6, 2)->default(-15.00);
                $table->boolean('pre_cooling_passed')->default(false);
                $table->decimal('pre_cooling_temp_c', 6, 2)->nullable();
                $table->dateTime('pre_cooling_verified_at')->nullable();
                $table->decimal('delivery_temp_c', 6, 2)->nullable();
                $table->boolean('seal_intact')->nullable();
                $table->decimal('mkt_celsius', 6, 2)->nullable();
                $table->unsignedInteger('excursion_count')->default(0);
                $table->string('compliance_status', 32)->default('UNASSESSED');
                $table->timestamps();
            });

            // Backfill existing Cold Chain movement_orders
            if (Schema::hasTable('movement_orders') && Schema::hasTable('movement_profiles')) {
                $coldProfileIds = DB::table('movement_profiles')
                    ->where('requires_temperature_monitoring', true)
                    ->pluck('id')
                    ->toArray();

                if (!empty($coldProfileIds)) {
                    $coldOrders = DB::table('movement_orders')
                        ->whereIn('movement_profile_id', $coldProfileIds)
                        ->get(['id', 'company_id', 'domain_attributes', 'condition_status']);

                    foreach ($coldOrders as $ord) {
                        $attrs = $ord->domain_attributes ? json_decode($ord->domain_attributes, true) : [];
                        $minC = isset($attrs['min_temp_c']) ? (float) $attrs['min_temp_c'] : -22.0;
                        $maxC = isset($attrs['max_temp_c']) ? (float) $attrs['max_temp_c'] : -15.0;
                        $regime = $minC < 0 ? 'FROZEN' : ($maxC <= 8 ? 'CHILLED' : 'COOL_ROOM');
                        $excursionCount = Schema::hasTable('movement_telemetry_logs')
                            ? DB::table('movement_telemetry_logs')->where('movement_order_id', $ord->id)->where('is_excursion', true)->count()
                            : 0;

                        DB::table('cold_chain_shipments')->insertOrIgnore([
                            'company_id' => $ord->company_id,
                            'movement_order_id' => $ord->id,
                            'temp_regime' => $regime,
                            'min_temp_c' => $minC,
                            'max_temp_c' => $maxC,
                            'pre_cooling_passed' => false,
                            'excursion_count' => $excursionCount,
                            'compliance_status' => $ord->condition_status === 'TEMP_EXCURSION' ? 'EXCURSION_DETECTED' : 'UNASSESSED',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cold_chain_shipments');
        Schema::dropIfExists('movement_ocr_settlements');
    }
};
