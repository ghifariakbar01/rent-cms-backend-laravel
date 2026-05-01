<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->
                foreignId('property_id')
                ->references('id')
                ->on('properties')
                ->onDelete('cascade');

            $table->string('room_name');
            $table->string('address');
            $table->dateTime('rent_due');
            $table->integer('rent_price');
            // $table->integer('num_of_tenants');
            $table->integer('last_paid_rent_sum');
            $table->dateTime('last_paid_rent_date');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
