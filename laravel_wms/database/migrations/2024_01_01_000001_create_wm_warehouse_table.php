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
        Schema::create('wm_warehouse', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('description', 100);
            $table->string('warehouse_type', 50)->default('dry')->nullable();
            $table->tinyInteger('isactive')->default(1);
            $table->string('createdby', 20)->nullable();
            $table->string('updatedby', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('wm_warehousesetting', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('wm_warehouse');
            $table->string('groupcode', 20);
            $table->string('code', 20);
            $table->string('description', 50);
            $table->string('valuedatatype', 20);
            $table->string('settingvalue', 50);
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
        Schema::dropIfExists('wm_warehouse');
    }
};
