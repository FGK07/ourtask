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
        if (! Schema::hasTable('calendar_events')) {
            Schema::create('calendar_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('title', 180);
                $table->text('description')->nullable();
                $table->string('category', 32)->default('event');
                $table->dateTime('start_at');
                $table->dateTime('end_at')->nullable();
                $table->boolean('is_all_day')->default(false);
                $table->string('location', 255)->nullable();
                $table->string('color', 20)->default('#7655D9');
                $table->string('recurrence_rule', 32)->nullable();
                $table->date('recurrence_end_date')->nullable();
                $table->integer('reminder_minutes_before')->nullable();
                $table->boolean('is_completed')->default(false);
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'start_at']);
                $table->index(['user_id', 'category']);
            });
        }

        Schema::table('tasks', function (Blueprint $table): void {
            $table->dateTime('scheduled_start_at')->nullable()->after('scheduled_date');
            $table->dateTime('scheduled_end_at')->nullable()->after('scheduled_start_at');
            $table->dateTime('due_at')->nullable()->after('due_date');

            $table->index(['user_id', 'scheduled_start_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'scheduled_start_at']);
            $table->dropColumn(['scheduled_start_at', 'scheduled_end_at', 'due_at']);
        });

        Schema::dropIfExists('calendar_events');
    }
};
