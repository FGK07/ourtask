<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserLocale;
use App\Enums\UserPlan;
use App\Enums\UserTheme;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'name',
    'email',
    'phone',
    'password',
    'google_id',
    'avatar',
    'avatar_path',
    'locale',
    'theme',
    'timezone',
    'date_format',
    'time_format',
    'default_calendar_view',
    'notification_preferences',
    'ai_context_enabled',
    'external_calendar_integrations',
    'plan',
    'plan_expires_at',
    'billing_cycle',
    'subscription_status',
    'billing_history',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'locale' => UserLocale::class,
            'theme' => UserTheme::class,
            'plan' => UserPlan::class,
            'plan_expires_at' => 'datetime',
            'notification_preferences' => 'array',
            'ai_context_enabled' => 'boolean',
            'external_calendar_integrations' => 'array',
            'billing_history' => 'array',
        ];
    }

    public function avatarUrl(): ?string
    {
        if (is_string($this->avatar_path) && $this->avatar_path !== '') {
            return Storage::disk('public')->url($this->avatar_path);
        }

        return is_string($this->avatar) && $this->avatar !== '' ? $this->avatar : null;
    }

    /**
     * Determine whether the user currently has an active Pro plan.
     */
    public function isPro(): bool
    {
        return $this->plan === UserPlan::Pro
            && ($this->plan_expires_at === null || $this->plan_expires_at->isFuture());
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function projectMilestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function inboxItems(): HasMany
    {
        return $this->hasMany(InboxItem::class);
    }

    public function habits(): HasMany
    {
        return $this->hasMany(Habit::class);
    }

    public function habitLogs(): HasMany
    {
        return $this->hasMany(HabitLog::class);
    }

    public function aiUsages(): HasMany
    {
        return $this->hasMany(AiUsage::class);
    }

    public function aiActionDrafts(): HasMany
    {
        return $this->hasMany(AiActionDraft::class);
    }

    public function calendarEvents(): HasMany
    {
        return $this->hasMany(CalendarEvent::class);
    }

    public function aiConversations(): HasMany
    {
        return $this->hasMany(AiConversation::class);
    }

    public function aiActionLogs(): HasMany
    {
        return $this->hasMany(AiActionLog::class);
    }
}
