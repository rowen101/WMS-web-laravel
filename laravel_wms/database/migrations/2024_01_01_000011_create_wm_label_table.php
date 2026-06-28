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
        Schema::create('wm_label', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warehouse_id');
            $table->unsignedBigInteger('lastmovement_id')->nullable();
            $table->string('labelno', 20)->nullable();
            $table->string('referenceno', 50)->nullable();
            $table->string('labeltype', 50)->nullable();
            $table->text('remarks')->nullable();
            $table->boolean('islock')->default(false);
            $table->boolean('isvirtual')->default(false);
            $table->integer('printcount')->default(0);
            $table->boolean('issysdefault')->default(false);
            $table->string('printerId', 50)->nullable();
            $table->string('createdby', 50);
            $table->string('updatedby', 50)->nullable();
            $table->timestamps();
            $table->boolean('isactive')->default(true);

            // Add indexes
            $table->index('warehouse_id');
            $table->index('lastmovement_id');
            $table->index('labelno');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wm_label');
    }
};
