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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('password')->nullable()->change();
            $table->string('google_id')->nullable()->unique()->after('password');
            $table->string('avatar', 2048)->nullable()->after('google_id');
            $table->enum('locale', ['id', 'en'])->default('id')->after('avatar');
            $table->enum('theme', ['light', 'dark', 'system'])->default('system')->after('locale');
            $table->string('timezone', 64)->default('Asia/Jakarta')->after('theme');
            $table->enum('plan', ['free', 'pro'])->default('free')->after('timezone');
            $table->timestamp('plan_expires_at')->nullable()->after('plan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['google_id']);
            $table->dropColumn([
                'google_id',
                'avatar',
                'locale',
                'theme',
                'timezone',
                'plan',
                'plan_expires_at',
            ]);
            $table->string('password')->nullable(false)->change();
        });
    }
};
