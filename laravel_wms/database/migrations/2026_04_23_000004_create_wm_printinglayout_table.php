<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wm_printinglayout', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('wm_warehouse');
            $table->string('layoutcode', 50)->default('DEFAULT');
            $table->string('name', 100)->nullable();
            $table->json('layout')->nullable();
            $table->unsignedSmallInteger('canvas_width')->default(500);
            $table->unsignedSmallInteger('canvas_height')->default(300);
            $table->boolean('isactive')->default(true);
            $table->string('createdby', 50)->nullable();
            $table->string('updatedby', 50)->nullable();
            $table->timestamps();

            $table->unique(['warehouse_id', 'layoutcode']);
            $table->index(['warehouse_id', 'layoutcode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wm_printinglayout');
    }
};
