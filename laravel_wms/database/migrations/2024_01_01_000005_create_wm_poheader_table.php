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
        Schema::create('wm_poheader', function (Blueprint $table) {
            $table->id();
            $table->string('pono', 20)->nullable();
            $table->foreignId('warehouse_id')->constrained('wm_warehouse');
            $table->foreignId('supplier_id')->constrained('wm_supplier');
            $table->dateTime('podate');
            $table->string('referenceno', 20)->nullable();
            $table->string('documentno', 20)->nullable();
            $table->dateTime('documentdate')->nullable();
            $table->string('supname', 100)->nullable();
            $table->string('deliveryno', 20)->nullable();
            $table->string('trucker', 20)->nullable();
            $table->string('plateno', 20)->nullable();
            $table->string('cvno', 20)->nullable();
            $table->string('driver', 50)->nullable();
            $table->dateTime('expecteddate')->nullable();
            $table->text('remarks')->nullable();
            $table->string('recordsource', 20)->nullable();
            $table->string('tracecode', 20)->nullable();
            $table->char('status', 1)->default('O');
            $table->string('createdby', 20);
            $table->string('updatedby', 20)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wm_poheader');
    }
};
