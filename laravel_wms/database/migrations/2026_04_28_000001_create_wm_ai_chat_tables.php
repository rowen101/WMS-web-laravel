<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wm_ai_chat_session', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('core_users');
            $table->foreignId('warehouse_id')->nullable()->constrained('wm_warehouse');
            $table->string('title', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('wm_ai_chat_message', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('wm_ai_chat_session')->cascadeOnDelete();
            $table->enum('role', ['user', 'assistant'])->index();
            $table->text('content');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wm_ai_chat_message');
        Schema::dropIfExists('wm_ai_chat_session');
    }
};

