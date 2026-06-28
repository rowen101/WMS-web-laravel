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
        Schema::create('wm_customer', function (Blueprint $table) {
            $table->id();
            $table->string('cuscode', 20)->unique();
            $table->string('cusname', 100);
            $table->tinyInteger('leadtime')->default(0);
            $table->integer('stockfreshness')->default(0);
            $table->char('status', 1)->default('A');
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
        Schema::dropIfExists('wm_customer');
    }
};
