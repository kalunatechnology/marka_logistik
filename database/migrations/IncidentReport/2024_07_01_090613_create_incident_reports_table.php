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
        Schema::create('incident_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->nullable()->constrained('deliveries')->onDelete('cascade');
            $table->foreignId('trailer_id')->nullable()->constrained('trailers')->onDelete('cascade');
            $table->foreignId('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->foreignId('resolved_by')->nullable()->references('id')->on('users')->onDelete('cascade');
            $table->enum('type', ['general', 'medium', 'urgent'])->default('urgent');
            $table->string('title');
            $table->text('note');
            $table->enum('status', ['open', 'process', 'review', 'resolved', 'close'])->default('open');
            $table->string('image_1_path')->nullable();
            $table->string('image_2_path')->nullable();
            $table->text('resolve_note')->nullable();
            $table->dateTime('resolved_at')->nullable();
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
        Schema::dropIfExists('incident_reports');
    }
};
