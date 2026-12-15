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
        Schema::create('ai_usage', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('plan_snapshot', 20);
            $table->string('feature_key', 50);
            $table->unsignedInteger('units_used')->default(1);
            $table->string('provider', 50)->default('gemini');
            $table->string('model', 100);
            $table->string('reset_period', 20);
            $table->timestamps();

            $table->index(['user_id', 'reset_period']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_usage');
    }
};
