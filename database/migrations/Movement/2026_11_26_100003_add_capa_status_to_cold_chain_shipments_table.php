<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cold_chain_shipments') && !Schema::hasColumn('cold_chain_shipments', 'capa_status')) {
            Schema::table('cold_chain_shipments', function (Blueprint $table) {
                $table->string('capa_status', 32)->nullable()->after('release_decision');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('cold_chain_shipments') && Schema::hasColumn('cold_chain_shipments', 'capa_status')) {
            Schema::table('cold_chain_shipments', function (Blueprint $table) {
                $table->dropColumn('capa_status');
            });
        }
    }
};
