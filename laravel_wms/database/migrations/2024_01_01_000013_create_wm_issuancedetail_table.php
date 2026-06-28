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
        Schema::create('wm_issuancedetail', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('issuanceheader_id');
            $table->integer('linnum');
            $table->unsignedBigInteger('itemmaster_id');
            $table->text('description')->nullable();
            $table->decimal('qtyordered', 18, 4);
            $table->decimal('qtyserved', 18, 4)->default(0);
            $table->string('qtyuom', 20);
            $table->string('lotnumrequired', 50)->nullable();
            $table->decimal('total_unitweight', 10, 2)->nullable();
            $table->timestamps();

           
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wm_issuancedetail');
    }
};
