<?php

declare(strict_types=1);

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
        if (! Schema::hasTable('ai_conversations')) {
            Schema::create('ai_conversations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('title', 180);
                $table->string('mode', 40)->default('chat');
                $table->boolean('is_archived')->default(false);
                $table->timestamps();

                $table->index(['user_id', 'is_archived', 'updated_at']);
            });
        }

        if (! Schema::hasTable('ai_messages')) {
            Schema::create('ai_messages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('role', 20);
                $table->longText('content');
                $table->json('suggested_actions')->nullable();
                $table->string('actions_status', 20)->nullable();
                $table->string('feedback', 10)->nullable();
                $table->integer('tokens_used')->default(0);
                $table->string('status', 20)->default('completed');
                $table->unsignedBigInteger('draft_id')->nullable();
                $table->timestamps();

                $table->index(['conversation_id', 'created_at']);
                $table->index(['user_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('ai_action_logs')) {
            Schema::create('ai_action_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('conversation_id')->nullable()->constrained('ai_conversations')->nullOnDelete();
                $table->foreignId('message_id')->nullable()->constrained('ai_messages')->nullOnDelete();
                $table->string('action_type', 40);
                $table->string('target_type', 60);
                $table->unsignedBigInteger('target_id')->nullable();
                $table->string('summary', 255);
                $table->json('payload')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'created_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_action_logs');
        Schema::dropIfExists('ai_messages');
        Schema::dropIfExists('ai_conversations');
    }
};
