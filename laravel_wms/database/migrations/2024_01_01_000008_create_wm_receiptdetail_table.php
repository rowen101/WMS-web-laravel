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
        Schema::create('wm_receiptdetail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receiptheader_id')->constrained('wm_receiptheader');
            $table->foreignId('podetail_id')->constrained('wm_podetail');
            $table->foreignId('itemmaster_id')->constrained('wm_itemmaster');
            $table->string('description', 100);
            $table->decimal('qtyreceived', 18, 8);
            $table->string('qtyuom', 20);
            $table->decimal('qtyconfirmed', 18, 8);
            $table->decimal('total_unitweight', 18, 8)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wm_receiptdetail');
    }
};
