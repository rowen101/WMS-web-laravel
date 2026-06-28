<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('wm_dispatchheader', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warehouse_id');
            $table->string('dispatchno', 50)->nullable();
            $table->date('dispatchdate');
            $table->string('waybillno', 50)->nullable();
            $table->date('waybilldate')->nullable();
            $table->string('truckercode', 20)->nullable();
            $table->string('trucktype', 20)->nullable();
            $table->string('driver', 100)->nullable();
            $table->string('plateno', 20)->nullable();
            $table->string('shipmode', 20)->nullable();
            $table->date('deliverydate')->nullable();
            $table->date('departuredate')->nullable();
            $table->string('route', 100)->nullable();
            $table->decimal('volume', 18, 8)->nullable();
            $table->decimal('weight', 18, 8)->nullable();
            $table->string('documentno', 50)->nullable();
            $table->decimal('amount', 18, 2)->nullable();
            $table->datetime('loadingstart')->nullable();
            $table->datetime('loadingfinish')->nullable();
            $table->text('remarks')->nullable();
            $table->string('status', 20)->default('PENDING');
            $table->string('createdby', 20)->nullable();
            $table->string('updatedby', 20)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wm_dispatchheader');
    }
};
