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
        Schema::create('application_settings', function (Blueprint $table) {
            $table->id();
            $table->string('appname')->nullable()->comment('Application Name');
            $table->string('warehouse')->nullable()->comment('Warehouse Name');
            $table->text('address')->nullable()->comment('Warehouse Address');
            $table->string('phone')->nullable()->comment('Contact Phone');
            $table->string('website')->nullable()->comment('Website');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('application_settings');
    }
};
