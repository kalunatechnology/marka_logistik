<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tracking_events')) {
            Schema::table('tracking_events', function (Blueprint $table) {
                $table->unsignedBigInteger('delivery_id')->nullable()->change();

                if (!Schema::hasColumn('tracking_events', 'movement_order_id')) {
                    $table->unsignedBigInteger('movement_order_id')->nullable()->index()->after('delivery_id');
                }
                if (!Schema::hasColumn('tracking_events', 'epcis_event_type')) {
                    $table->string('epcis_event_type', 32)->nullable()->after('event_code');
                }
                if (!Schema::hasColumn('tracking_events', 'custodian_name')) {
                    $table->string('custodian_name')->nullable()->after('actor_id');
                }
                if (!Schema::hasColumn('tracking_events', 'location_label')) {
                    $table->string('location_label')->nullable()->after('custodian_name');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tracking_events')) {
            Schema::table('tracking_events', function (Blueprint $table) {
                foreach (['movement_order_id', 'epcis_event_type', 'custodian_name', 'location_label'] as $col) {
                    if (Schema::hasColumn('tracking_events', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
