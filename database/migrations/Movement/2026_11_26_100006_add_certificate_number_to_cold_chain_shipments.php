<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cold_chain_shipments', function (Blueprint $table) {
            if (!Schema::hasColumn('cold_chain_shipments', 'certificate_number')) {
                $table->string('certificate_number', 64)->nullable()->unique()->after('id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cold_chain_shipments', function (Blueprint $table) {
            if (Schema::hasColumn('cold_chain_shipments', 'certificate_number')) {
                $table->dropColumn('certificate_number');
            }
        });
    }
};
