<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('wm_printeruser')) {
            Schema::create('wm_printeruser', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('core_user');
                $table->unsignedBigInteger('printer_id');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wm_printeruser');
    }
};

