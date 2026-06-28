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
        Schema::create('wm_movement', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('wm_warehouse');
            $table->foreignId('inventory_id')->constrained('wm_inventory');
            $table->foreignId('receiptdetail_id')->constrained('wm_receiptdetail');
            $table->unsignedBigInteger('issuancedetail_id')->default(0);
            $table->unsignedBigInteger('transaction_id')->default(0);
            $table->unsignedBigInteger('picklist_id')->default(0);
            $table->foreignId('locationto_id')->constrained('wm_location');
            $table->unsignedBigInteger('labelto_id')->default(0);
            $table->string('movementcode', 20);
            $table->decimal('moveqty', 18, 3);
            $table->string('moveuom', 20);
            $table->decimal('total_unitweight', 18, 8)->nullable();
            $table->dateTime('moveupdatetime')->nullable();
            $table->dateTime('movedowndatetime')->nullable();
            $table->string('movedby', 50)->nullable();
            $table->char('status', 1)->default('P');
            $table->string('processingtype', 10);
            $table->string('createdby', 20)->nullable();
            $table->string('updatedby', 20)->nullable();
            $table->timestamp('createdate')->useCurrent();
            $table->timestamp('updatedate')->nullable();
            $table->decimal('qtyconfirmed', 18, 3)->nullable();
            $table->string('lotconfirmed', 20)->nullable();
            $table->string('lotnum', 20)->nullable();
            $table->dateTime('expirydate')->nullable();
            $table->dateTime('manufacturingdate')->nullable();
            $table->string('inventorystatus', 10)->nullable();
            $table->string('issuanceno', 20)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wm_movement');
    }
};
