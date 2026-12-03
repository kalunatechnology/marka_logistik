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
        Schema::table('cold_chain_shipments', function (Blueprint $table) {
            if (!Schema::hasColumn('cold_chain_shipments', 'certificate_number')) {
                $table->string('certificate_number', 64)->nullable()->unique();
            }
            if (!Schema::hasColumn('cold_chain_shipments', 'public_audit_token')) {
                $table->string('public_audit_token', 64)->nullable()->unique();
            }
            if (!Schema::hasColumn('cold_chain_shipments', 'public_audit_expires_at')) {
                $table->dateTime('public_audit_expires_at')->nullable();
            }
            if (!Schema::hasColumn('cold_chain_shipments', 'audit_hash_sha256')) {
                $table->string('audit_hash_sha256', 64)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('cold_chain_shipments', function (Blueprint $table) {
            $columnsToDrop = [];
            if (Schema::hasColumn('cold_chain_shipments', 'audit_hash_sha256')) {
                $columnsToDrop[] = 'audit_hash_sha256';
            }
            if (Schema::hasColumn('cold_chain_shipments', 'public_audit_expires_at')) {
                $columnsToDrop[] = 'public_audit_expires_at';
            }
            if (Schema::hasColumn('cold_chain_shipments', 'public_audit_token')) {
                $columnsToDrop[] = 'public_audit_token';
            }

            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
