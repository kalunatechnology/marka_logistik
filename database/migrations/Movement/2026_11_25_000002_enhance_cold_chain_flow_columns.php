<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('movement_exceptions')) {
            Schema::table('movement_exceptions', function (Blueprint $table) {
                if (!Schema::hasColumn('movement_exceptions', 'acknowledged_at')) {
                    $table->dateTime('acknowledged_at')->nullable()->after('escalated_at');
                }
                if (!Schema::hasColumn('movement_exceptions', 'acknowledged_by')) {
                    $table->unsignedBigInteger('acknowledged_by')->nullable()->after('acknowledged_at');
                }
                if (!Schema::hasColumn('movement_exceptions', 'first_intervention_at')) {
                    $table->dateTime('first_intervention_at')->nullable()->after('acknowledged_by');
                }
                if (!Schema::hasColumn('movement_exceptions', 'intervention_action')) {
                    $table->text('intervention_action')->nullable()->after('first_intervention_at');
                }
            });
        }

        if (Schema::hasTable('movement_items')) {
            Schema::table('movement_items', function (Blueprint $table) {
                if (!Schema::hasColumn('movement_items', 'fefo_compliant')) {
                    $table->boolean('fefo_compliant')->default(true)->after('expired_at');
                }
                if (!Schema::hasColumn('movement_items', 'fefo_override_reason')) {
                    $table->string('fefo_override_reason', 255)->nullable()->after('fefo_compliant');
                }
                if (!Schema::hasColumn('movement_items', 'loss_cause_code')) {
                    $table->string('loss_cause_code', 48)->nullable()->after('fefo_override_reason');
                }
            });
        }

        if (Schema::hasTable('movement_telemetry_logs')) {
            Schema::table('movement_telemetry_logs', function (Blueprint $table) {
                if (!Schema::hasColumn('movement_telemetry_logs', 'reading_stage')) {
                    $table->string('reading_stage', 32)->default('IN_TRANSIT')->after('sensor_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('movement_exceptions')) {
            Schema::table('movement_exceptions', function (Blueprint $table) {
                $cols = array_values(array_filter(
                    ['acknowledged_at', 'acknowledged_by', 'first_intervention_at', 'intervention_action'],
                    fn ($c) => Schema::hasColumn('movement_exceptions', $c)
                ));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('movement_items')) {
            Schema::table('movement_items', function (Blueprint $table) {
                $cols = array_values(array_filter(
                    ['fefo_compliant', 'fefo_override_reason', 'loss_cause_code'],
                    fn ($c) => Schema::hasColumn('movement_items', $c)
                ));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('movement_telemetry_logs')) {
            Schema::table('movement_telemetry_logs', function (Blueprint $table) {
                if (Schema::hasColumn('movement_telemetry_logs', 'reading_stage')) {
                    $table->dropColumn('reading_stage');
                }
            });
        }
    }
};
