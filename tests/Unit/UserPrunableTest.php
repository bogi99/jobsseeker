<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserPrunableTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_uses_default_prune_days_for_unverified_users(): void
    {
        config()->set('auth.unverified_email_prune_days', 30);

        $eligibleUser = User::factory()->unverified()->create([
            'created_at' => now()->subDays(30),
        ]);
        $ineligibleUser = User::factory()->unverified()->create([
            'created_at' => now()->subDays(29),
        ]);

        $prunableIds = (new User)->prunable()->pluck('id');

        $this->assertTrue($prunableIds->contains($eligibleUser->id));
        $this->assertFalse($prunableIds->contains($ineligibleUser->id));
    }

    public function test_it_uses_configured_prune_days_for_unverified_users(): void
    {
        config()->set('auth.unverified_email_prune_days', 2);

        $eligibleUser = User::factory()->unverified()->create([
            'created_at' => now()->subDays(2),
        ]);
        $ineligibleUser = User::factory()->unverified()->create([
            'created_at' => now()->subDay(),
        ]);

        $prunableIds = (new User)->prunable()->pluck('id');

        $this->assertTrue($prunableIds->contains($eligibleUser->id));
        $this->assertFalse($prunableIds->contains($ineligibleUser->id));
    }
}
