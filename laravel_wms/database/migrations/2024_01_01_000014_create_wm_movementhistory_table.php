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
        Schema::create('wm_movementhistory', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('movement_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->unsignedBigInteger('inventory_id')->nullable();
            $table->unsignedBigInteger('inventoryfrom_id')->nullable();
            $table->unsignedBigInteger('receiptdetail_id')->nullable();
            $table->unsignedBigInteger('issuancedetail_id')->nullable();
            $table->unsignedBigInteger('picklist_id')->nullable();
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->unsignedBigInteger('itemmaster_id')->nullable();
            $table->unsignedBigInteger('locationfrom_id')->nullable();
            $table->unsignedBigInteger('locationto_id')->nullable();
            $table->unsignedBigInteger('labelfrom_id')->nullable();
            $table->unsignedBigInteger('labelto_id')->nullable();
            $table->string('labelnofrom', 50)->nullable();
            $table->string('labelnoto', 50)->nullable();
            $table->string('movementcode', 50);
            $table->decimal('moveqty', 18, 4);
            $table->string('moveuom', 20);
            $table->decimal('moveqtyconfirmed', 18, 4)->nullable();
            $table->string('lotnum', 50)->nullable();
            $table->string('lotnumconfirmed', 50)->nullable();
            $table->date('expirydate')->nullable();
            $table->date('manufacturingdate')->nullable();
            $table->timestamp('moveupdatetime')->nullable();
            $table->timestamp('movedowndatetime')->nullable();
            $table->string('movedby', 50)->nullable();
            $table->string('inventorystatus', 50)->nullable();
            $table->text('remarks')->nullable();
            $table->decimal('total_unitweight', 18, 8)->nullable();
            $table->string('status', 20)->default('Active');
            $table->string('processingtype', 50)->nullable();
            $table->timestamp('movementcreatedate')->nullable();
            $table->string('movementcreatedby', 50)->nullable();
            $table->string('createdby', 50);
            $table->timestamps();

            // Add indexes
            $table->index('movement_id');
            $table->index('warehouse_id');
            $table->index('inventory_id');
            $table->index('receiptdetail_id');
            $table->index('issuancedetail_id');
            $table->index('picklist_id');
            $table->index('movementcode');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wm_movementhistory');
    }
};
