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
        Schema::table('habits', function (Blueprint $table): void {
            $table->string('category', 32)->default('personal_growth')->after('description');
            $table->string('frequency', 32)->default('daily')->after('category');
            $table->json('schedule_days')->nullable()->after('frequency');
            $table->integer('target_value')->nullable()->default(1)->after('schedule_days');
            $table->string('target_unit', 40)->nullable()->after('target_value');
            $table->time('reminder_time')->nullable()->after('start_date');
            $table->boolean('reminder_enabled')->default(false)->after('reminder_time');
            $table->string('icon', 50)->nullable()->after('reminder_enabled');
            $table->string('color', 20)->default('#7655D9')->after('icon');
            $table->text('notes')->nullable()->after('color');
            $table->integer('current_streak')->default(0)->after('notes');
            $table->integer('best_streak')->default(0)->after('current_streak');
            $table->boolean('is_archived')->default(false)->after('best_streak');
            $table->timestamp('archived_at')->nullable()->after('is_archived');

            $table->index(['user_id', 'category']);
            $table->index(['user_id', 'is_archived']);
        });

        Schema::table('habit_schedules', function (Blueprint $table): void {
            $table->string('frequency_type', 32)->default('daily')->change();
        });

        Schema::table('habit_logs', function (Blueprint $table): void {
            $table->integer('value_completed')->nullable()->after('status');
            $table->text('notes')->nullable()->after('value_completed');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('habit_logs', function (Blueprint $table): void {
            $table->dropColumn(['value_completed', 'notes']);
        });

        Schema::table('habits', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'category']);
            $table->dropIndex(['user_id', 'is_archived']);
            $table->dropColumn([
                'category',
                'frequency',
                'schedule_days',
                'target_value',
                'target_unit',
                'reminder_time',
                'reminder_enabled',
                'icon',
                'color',
                'notes',
                'current_streak',
                'best_streak',
                'is_archived',
                'archived_at',
            ]);
        });
    }
};
