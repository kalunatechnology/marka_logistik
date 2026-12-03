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
        Schema::create('trailers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('plate_number');
            $table->enum('type', ['semi-trailer', 'tansya', 'triple-carrier', 'single-carrier']);
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('year')->nullable();
            $table->string('chassis_number')->nullable();
            $table->string('engine_number')->nullable();
            $table->string('color')->nullable();
            $table->string('image')->nullable();

            // STNK
            $table->string('stnk_number');
            $table->string('stnk_file')->nullable();
            $table->date('stnk_expired');

            // KIR
            $table->string('kir_number');
            $table->string('kir_file')->nullable();
            $table->date('kir_expired');

            // BPKB
            $table->string('bpkb_number');
            $table->string('bpkb_file')->nullable();
            $table->date('bpkb_expired');

            // CC
            $table->string('cc_assurance_number');
            $table->string('cc_assurance_file')->nullable();
            $table->string('cc_assurance_expired');

            $table->boolean('is_active')->default(true);
            $table->boolean('is_working')->default(false);


            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('trailers');
    }
};
