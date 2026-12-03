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
        Schema::create('delivery_check_side_car_unit_position_answers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('delivery_check_side_car_unit_position_id');
            $table->unsignedBigInteger('check_side_car_unit_id');
            $table->unsignedBigInteger('check_side_car_unit_indicator_id');
            $table->boolean('answer')->default(false);
            $table->timestamps();

            $table->foreign('delivery_check_side_car_unit_position_id', 'dcsup_answers_fk')
                ->references('id')
                ->on('delivery_check_side_car_unit_positions')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('check_side_car_unit_id', 'cscu_answers_fk')
                ->references('id')
                ->on('check_side_car_units')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('check_side_car_unit_indicator_id', 'cscui_answers_fk')
                ->references('id')
                ->on('check_side_car_unit_indicators')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('delivery_check_side_car_unit_position_answers', function (Blueprint $table) {
            $table->dropForeign('dcsup_answers_fk');
            $table->dropForeign('cscu_answers_fk');
            $table->dropForeign('cscui_answers_fk');
        });
        Schema::dropIfExists('delivery_check_side_car_unit_position_answers');
    }
};
