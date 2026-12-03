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
    public function up()
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }
        Schema::table('loading_details', function (Blueprint $table) {
            // Drop the existing foreign key constraint
            $table->dropForeign(['destination_unloading_id']);
            // Re-add the foreign key with cascadeOnDelete
            $table->foreign('destination_unloading_id')->references('id')->on('delivery_pools')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }
        Schema::table('loading_details', function (Blueprint $table) {
            // Drop the foreign key with cascadeOnDelete
            $table->dropForeign(['destination_unloading_id']);
            // Re-add the foreign key without cascadeOnDelete
            $table->foreign('destination_unloading_id')->references('id')->on('delivery_pools');
        });
    }
};
