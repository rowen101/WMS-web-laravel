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
        Schema::create('wm_dispatchplan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispatchheader_id')->constrained('wm_dispatchheader');
            $table->foreignId('issuanceheader_id')->constrained('wm_issuanceheader');
            $table->decimal('plannedqty', 18, 8)->nullable();
            $table->decimal('actualqty', 18, 8)->nullable();
            $table->string('status', 20)->default('PLANNED');
            $table->text('remarks')->nullable();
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
        Schema::dropIfExists('wm_dispatchplan');
    }
};