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
        Schema::create('wm_inventory', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('wm_warehouse');
            $table->foreignId('location_id')->constrained('wm_location');
            $table->unsignedBigInteger('label_id')->default(0);
            $table->foreignId('receiptdetail_id')->constrained('wm_receiptdetail');
            $table->unsignedBigInteger('issuancedetail_id')->default(0);
            $table->foreignId('itemmaster_id')->constrained('wm_itemmaster');
            $table->unsignedBigInteger('lastmovement_id')->default(0);
            $table->decimal('quantity', 18, 8);
            $table->string('quantityuom', 20);
            $table->decimal('total_unitweight', 18, 8)->nullable();
            $table->dateTime('prioritydate');
            $table->dateTime('expirydate');
            $table->dateTime('manufacturingdate')->nullable();
            $table->string('lotnum', 20);
            $table->string('recordsource', 20);
            $table->char('status', 1)->default('A');
            $table->decimal('quantityposted', 18, 8)->default(0);
            $table->decimal('cyclecountqty', 18, 8)->nullable();
            $table->string('createdby', 20)->nullable();
            $table->string('updatedby', 20)->nullable();
            $table->timestamps();

            // Removed composite primary key to avoid multiple primary key error and keep id as the single primary key
            // $table->primary(['id', 'warehouse_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wm_inventory');
    }
};
