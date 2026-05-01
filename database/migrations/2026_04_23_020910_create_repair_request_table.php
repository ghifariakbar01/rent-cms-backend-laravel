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
        Schema::create('repair_request', function (Blueprint $table) {
            $table->id();
            //* required 
            $table->foreignId('repair_master_id')
                ->constrained('repair_master');

            //* required 
            $table->foreignId('room_id')
                ->constrained('rooms');

            //* required 
            $table->string('notes');
            $table->integer('extra_payment_amount');

            $table->foreignId('payment_id')
                ->nullable()
                ->constrained('payments');

            //* required 
            $table->foreignId('tenant_id')
                ->constrained('tenants');

            $table->date('repair_start_date')->nullable();
            $table->date('repair_done_date')->nullable();

            $table->integer('parent_id')->nullable();

            $table->timestamps();
        });
    }


    public function down(): void
    {
        Schema::dropIfExists('repair_request');
    }
};
