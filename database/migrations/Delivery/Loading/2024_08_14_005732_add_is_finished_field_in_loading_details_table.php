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
        Schema::table('loading_details', function (Blueprint $table) {
            $table->boolean('is_finished')->default(false)->after('destination_unloading_id');
            $table->dateTime('finished_at')->nullable()->after('is_finished');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('loading_details', function (Blueprint $table) {
            $table->dropColumn('is_finished');
            $table->dropColumn('finished_at');
        });
    }
};
