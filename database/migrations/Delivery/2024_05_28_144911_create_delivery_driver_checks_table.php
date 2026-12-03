<?php

use App\Models\Driver;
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
        Schema::create('delivery_driver_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('drivers')->cascadeOnUpdate()->cascadeOnDelete();
            $table->boolean('is_assistant')->nullable();

            // Health Check
            $table->string('temperature');
            $table->boolean('alcohol');
            $table->string('blood_pressure_sistolik');
            $table->string('blood_pressure_diastolik');
            $table->string('responsibility');
            $table->text('note_health_check')->nullable();
            $table->boolean('status_health');

            // APD Check
            $table->boolean('uniform')->nullable();
            $table->boolean('glove')->nullable();
            $table->boolean('helm')->nullable();
            $table->boolean('shoes')->nullable();
            $table->text('note_apd_check')->nullable();
            $table->boolean('status_apd')->nullable();
            $table->foreignId('checked_by')->constrained('users');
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
        Schema::dropIfExists('delivery_driver_checks');
    }
};
