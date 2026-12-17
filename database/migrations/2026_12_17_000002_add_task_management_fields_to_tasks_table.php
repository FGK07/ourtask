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
        Schema::table('tasks', function (Blueprint $table): void {
            $table->string('priority', 20)->default('none')->change();
            $table->text('notes')->nullable()->after('description');
            $table->json('labels')->nullable()->after('notes');
            $table->date('scheduled_date')->nullable()->after('priority');
            $table->string('recurrence_rule', 32)->nullable()->after('due_date');
            $table->timestamp('status_changed_at')->nullable()->after('completed_at');

            $table->index(['user_id', 'scheduled_date']);
            $table->index(['user_id', 'completed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'scheduled_date']);
            $table->dropIndex(['user_id', 'completed_at']);
            $table->dropColumn([
                'notes',
                'labels',
                'scheduled_date',
                'recurrence_rule',
                'status_changed_at',
            ]);
        });
    }
};
