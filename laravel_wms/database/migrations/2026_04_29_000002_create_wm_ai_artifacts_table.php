<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wm_ai_artifact', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('core_users');
            $table->foreignId('warehouse_id')->nullable()->constrained('wm_warehouse');
            $table->foreignId('session_id')->nullable()->constrained('wm_ai_chat_session')->cascadeOnDelete();
            $table->string('type', 50)->default('chartjs')->index();
            $table->string('title', 180)->nullable();
            $table->json('payload');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wm_ai_artifact');
    }
};

