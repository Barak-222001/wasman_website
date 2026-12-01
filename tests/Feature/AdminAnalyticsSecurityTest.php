<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AdminAnalyticsSecurityTest extends TestCase
{
    public function test_guest_cannot_access_analytics(): void
    {
        $this->get('/admin/analytics')
            ->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_access_analytics(): void
    {
        $user = User::factory()->make([
            'id' => 1001,
            'is_admin' => 0,
        ]);

        $this->actingAs($user)
            ->get('/admin/analytics')
            ->assertForbidden();
    }

    public function test_admin_can_access_analytics(): void
    {
        $admin = User::factory()->make([
            'id' => 1002,
            'is_admin' => 1,
        ]);

        $this->actingAs($admin)
            ->get('/admin/analytics')
            ->assertOk()
            ->assertSee('Website Analytics');
    }
}
