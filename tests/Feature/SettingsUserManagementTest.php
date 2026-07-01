<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_manager_user(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->post(route('settings.users.store'), [
            'name' => 'Shop Helper',
            'email' => 'helper@ironstore.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => UserRole::Manager->value,
        ]);

        $response->assertRedirect(route('settings.users.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'helper@ironstore.com',
            'role' => UserRole::Manager->value,
        ]);
    }

    public function test_manager_cannot_access_user_settings(): void
    {
        $manager = User::factory()->create(['role' => UserRole::Manager]);

        $response = $this->actingAs($manager)->get(route('settings.users.index'));

        $response->assertForbidden();
    }
}
