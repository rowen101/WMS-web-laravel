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
        if (!Schema::hasTable('wm_rooms')){

        Schema::create('wm_rooms', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('warehouse_id')->constrained('wm_warehouse');
            $table->string('code', 20);
            $table->string('description', 50)->nullable();
            $table->char('status', 1)->default('A');
            $table->string('createdby', 20)->nullable();
            $table->string('updatedby', 20)->nullable();
            $table->timestamps();

            $table->unique(['warehouse_id', 'code']);
        });

        }
         if (!Schema::hasTable('wm_locationgroup')) {
        Schema::create('wm_location', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('wm_warehouse');
            $table->unsignedBigInteger('room_id')->default(0);
            $table->string('loccode', 20);
            $table->string('locationgroup', 20);
            $table->string('locationtype', 20);
            $table->string('abccode', 20);
            $table->string('description', 50);
            $table->integer('batchcapacity')->default(1);
            $table->tinyInteger('isactive')->default(1);
            $table->tinyInteger('islockin')->default(0);
            $table->tinyInteger('islockout')->default(0);
            $table->tinyInteger('isoverflow')->default(0);
            $table->tinyInteger('isvirtual')->default(0);
            $table->string('drivezone', 20)->nullable();
            $table->integer('putawayorder')->default(0);
            $table->string('createdby', 20)->nullable();
            $table->string('updatedby', 20)->nullable();
            $table->timestamps();

            $table->unique(['warehouse_id', 'loccode']);
        });
    }

         // Create wm_locationgroup table (if not exists)
        if (!Schema::hasTable('wm_locationgroup')) {
            Schema::create('wm_locationgroup', function (Blueprint $table) {
                $table->id();
                $table->string('code', 20);
                $table->string('description', 50);
                $table->integer('sortorder');
                $table->tinyInteger('isactive');
                $table->string('createdby', 20)->nullable();
                $table->string('updatedby', 20)->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wm_rooms');
        Schema::dropIfExists('wm_location');
        Schema::dropIfExists('wm_locationgroup');
    }
};
