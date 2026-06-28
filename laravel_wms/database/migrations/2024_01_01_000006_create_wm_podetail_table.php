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
        Schema::create('wm_podetail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poheader_id')->constrained('wm_poheader');
            $table->foreignId('itemmaster_id')->constrained('wm_itemmaster');
            $table->string('description', 100);
            $table->decimal('qtypo', 18, 8);
            $table->string('qtyuom', 20);
            $table->decimal('total_unitweight', 18, 8)->default(0)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wm_podetail');
    }
};
