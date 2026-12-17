<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 32)->nullable()->after('email');
            $table->string('avatar_path', 2048)->nullable()->after('avatar');
            $table->string('date_format', 24)->default('d M Y')->after('timezone');
            $table->string('time_format', 8)->default('24')->after('date_format');
            $table->string('default_calendar_view', 16)->default('week')->after('time_format');
            $table->json('notification_preferences')->nullable()->after('default_calendar_view');
            $table->boolean('ai_context_enabled')->default(true)->after('notification_preferences');
            $table->json('external_calendar_integrations')->nullable()->after('ai_context_enabled');
            $table->string('billing_cycle', 16)->nullable()->after('plan_expires_at');
            $table->string('subscription_status', 24)->default('active')->after('billing_cycle');
            $table->json('billing_history')->nullable()->after('subscription_status');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'phone',
                'avatar_path',
                'date_format',
                'time_format',
                'default_calendar_view',
                'notification_preferences',
                'ai_context_enabled',
                'external_calendar_integrations',
                'billing_cycle',
                'subscription_status',
                'billing_history',
            ]);
        });
    }
};
