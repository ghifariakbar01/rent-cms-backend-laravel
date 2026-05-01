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
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')
                ->references('id')
                ->on('rooms')
                ->onDelete('cascade');

            $table->string('name');
            $table->string('nik')->unique();
            $table->date('dob');
            $table->string('occupation');
            $table->text('address');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->date('lease_start');
            $table->date('lease_end')->nullable();
            $table->decimal('security_deposit', 10, 2)->nullable();

            $table->timestamps();
            $table->index('nik');
            $table->index('room_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
