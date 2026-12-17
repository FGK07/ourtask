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
        Schema::table('projects', function (Blueprint $table): void {
            $table->string('status', 32)->default('active')->change();
            $table->text('objective')->nullable()->after('description');
            $table->string('priority', 20)->default('medium')->after('status');
            $table->string('icon', 50)->nullable()->after('color');
            $table->date('start_date')->nullable()->after('icon');
            $table->date('due_date')->nullable()->after('start_date');
            $table->text('notes')->nullable()->after('due_date');
            $table->timestamp('completed_at')->nullable()->after('notes');
            $table->timestamp('archived_at')->nullable()->after('completed_at');
            $table->timestamp('status_changed_at')->nullable()->after('archived_at');

            $table->index(['user_id', 'priority']);
            $table->index(['user_id', 'due_date']);
        });

        if (! Schema::hasTable('project_milestones')) {
            Schema::create('project_milestones', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('project_id')->constrained()->cascadeOnDelete();
                $table->string('title', 150);
                $table->text('description')->nullable();
                $table->date('due_date')->nullable();
                $table->string('status', 20)->default('not_started');
                $table->integer('sort_order')->default(0);
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->index(['project_id', 'sort_order']);
                $table->index(['user_id', 'project_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_milestones');

        Schema::table('projects', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'priority']);
            $table->dropIndex(['user_id', 'due_date']);
            $table->dropColumn([
                'objective',
                'priority',
                'icon',
                'start_date',
                'due_date',
                'notes',
                'completed_at',
                'archived_at',
                'status_changed_at',
            ]);
        });
    }
};
