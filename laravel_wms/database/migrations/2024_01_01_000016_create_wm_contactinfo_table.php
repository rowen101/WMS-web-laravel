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
        Schema::create('wm_contactinfo', function (Blueprint $table) {
            $table->id();
            $table->string('contacttype', 10);
            $table->unsignedBigInteger('contactreference_id');
            $table->string('contactname', 100)->nullable();
            $table->string('address1', 100)->nullable();
            $table->string('address2', 100)->nullable();
            $table->string('town', 50)->nullable();
            $table->string('province', 50)->nullable();
            $table->string('country', 50)->nullable();
            $table->string('postal', 20)->nullable();
            $table->string('cellphone', 20)->nullable();
            $table->string('telephone', 20)->nullable();
            $table->string('emailaddress', 100)->nullable();
            $table->string('route', 50)->nullable();
            $table->tinyInteger('isactive')->default(1);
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
        Schema::dropIfExists('wm_contactinfo');
    }
};
