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
        Schema::create('wm_supplier', function (Blueprint $table) {
            $table->id();
            $table->string('supcode', 20)->unique();
            $table->string('supname', 100);
            $table->tinyInteger('isactive')->default(1);
            $table->string('createdby', 20)->nullable();
            $table->string('updatedby', 20)->nullable();
            $table->foreignId('warehouse_id')->nullable()->constrained('wm_warehouse');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wm_supplier');
    }
};
