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
        // Transaction Code Table
        Schema::create('wm_transaction_code', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_name', 50);
            $table->string('transaction_key', 50);
            $table->string('identitycode', 50);
            $table->string('description', 100);
            $table->integer('sortorder')->default(0);
            $table->tinyInteger('isactive')->default(1);
            $table->string('createdby', 20)->nullable();
            $table->string('updatedby', 20)->nullable();
            $table->timestamps();
        });

        // Trucker Table
        Schema::create('wm_trucker', function (Blueprint $table) {
            $table->id();
            $table->string('truckercode', 20)->unique();
            $table->string('truckername', 100);
            $table->tinyInteger('isactive')->default(1);
            $table->string('createdby', 20)->nullable();
            $table->string('updatedby', 20)->nullable();
            $table->timestamps();
        });

        // Truck Type Table
        Schema::create('wm_trucktype', function (Blueprint $table) {
            $table->id();
            $table->string('typecode', 20)->unique();
            $table->string('description', 50);
            $table->decimal('handlingweight', 18, 8)->nullable();
            $table->decimal('handlingvolume', 18, 8)->nullable();
            $table->integer('sortorder')->default(0);
            $table->tinyInteger('isactive')->default(1);
            $table->string('createdby', 20)->nullable();
            $table->string('updatedby', 20)->nullable();
            $table->timestamps();
        });

        // Unit of Measure Table
        Schema::create('wm_unitofmeasure', function (Blueprint $table) {
            $table->id();
            $table->string('shortname', 20)->unique();
            $table->string('longname', 50);
            $table->string('uomtype', 20);
            $table->tinyInteger('isactive')->default(1);
            $table->string('createdby', 20)->nullable();
            $table->string('updatedby', 20)->nullable();
            $table->timestamps();
        });



        // Transport Table
        Schema::create('wm_transport', function (Blueprint $table) {
            $table->string('delivery_id', 50)->primary();
            $table->string('delivery_by', 50)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wm_transport');
        Schema::dropIfExists('wm_unitofmeasure');
        Schema::dropIfExists('wm_trucktype');
        Schema::dropIfExists('wm_trucker');
        Schema::dropIfExists('wm_transaction_code');
    }
};
