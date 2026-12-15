<?php

declare(strict_types=1);

use App\Models\Concerns\BelongsToUser;
use App\Models\Scopes\UserScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

#[ScopedBy([UserScope::class])]
#[Fillable(['name', 'color', 'status'])]
class ScopedProjectStub extends Model
{
    use BelongsToUser;

    protected $table = 'projects';
}

test('user scope isolates queries and auto assigns user_id on create', function (): void {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $this->actingAs($userA);
    $projectA = ScopedProjectStub::query()->create(['name' => 'Alpha']);

    $this->actingAs($userB);
    $projectB = ScopedProjectStub::query()->create(['name' => 'Beta']);

    expect($projectA->user_id)->toBe($userA->id)
        ->and($projectB->user_id)->toBe($userB->id);

    $this->actingAs($userA);
    expect(ScopedProjectStub::query()->pluck('name')->all())->toBe(['Alpha']);

    $this->actingAs($userB);
    expect(ScopedProjectStub::query()->pluck('name')->all())->toBe(['Beta']);
});
