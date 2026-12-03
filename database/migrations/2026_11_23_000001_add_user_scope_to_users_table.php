<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'user_scope')) {
                $table->string('user_scope', 32)->default('in_company')->index()->after('company_id');
            }
        });

        // Backfill existing Super Admin users as beyond_company with null company_id
        $superRoleIds = DB::table('roles')
            ->whereIn('name', ['super admin', 'Marka Logistik Superadmin', 'BSP Superadmin'])
            ->pluck('id')
            ->toArray();

        if (!empty($superRoleIds)) {
            $superUserIds = DB::table('model_has_roles')
                ->where('model_type', \App\Models\User::class)
                ->whereIn('role_id', $superRoleIds)
                ->pluck('model_id')
                ->toArray();

            if (!empty($superUserIds)) {
                DB::table('users')
                    ->whereIn('id', $superUserIds)
                    ->update([
                        'user_scope' => 'beyond_company',
                        'company_id' => null,
                        'is_company_admin' => false,
                    ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'user_scope')) {
                $table->dropColumn('user_scope');
            }
        });
    }
};
