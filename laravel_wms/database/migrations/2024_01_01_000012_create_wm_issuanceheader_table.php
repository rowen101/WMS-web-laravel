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
        Schema::create('wm_issuanceheader', function (Blueprint $table) {
            $table->id();
            $table->string('issuanceno', 20)->nullable();
            $table->unsignedBigInteger('warehouse_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('issuancetype', 50)->nullable();
            $table->string('referenceno', 50)->nullable();
            $table->string('documentno', 50)->nullable();
            $table->date('transdate');
            $table->date('duedate')->nullable();
            $table->string('cusname', 100)->nullable();
            $table->text('remarks')->nullable();
            $table->string('status', 20)->default('Active');
            $table->string('tracecode', 50)->nullable();
            $table->string('recordsource', 50)->nullable();
            $table->string('createdby', 50);
            $table->string('updatedby', 50)->nullable();
            $table->timestamps();

            // Add indexes
            $table->index('warehouse_id');
            $table->index('customer_id');
            $table->index('issuanceno');
            $table->index('status');
            $table->index('transdate');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wm_issuanceheader');
    }
};
