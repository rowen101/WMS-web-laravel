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
        Schema::create('wm_picklist', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->string('movementcode', 50)->nullable();
            $table->integer('printcount')->default(0);
            $table->string('picklisttype', 50)->nullable();
            $table->text('printnotes')->nullable();
            $table->string('lastprintby', 50)->nullable();
            $table->dateTime('lastprintdate')->nullable();
            $table->string('primaryassignee', 50)->nullable();
            $table->string('secondaryassignee', 50)->nullable();
            $table->string('checker', 50)->nullable();
            $table->string('status', 20)->nullable();
            $table->string('createdby', 50)->nullable();
            $table->string('updatedby', 50)->nullable();
            $table->timestamps();

            // Indexes
            $table->index('warehouse_id');
            $table->index('movementcode');
            $table->index('status');
            $table->index('createdby');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wm_picklist');
    }
};
