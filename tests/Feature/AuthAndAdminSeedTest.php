<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndAdminSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_shows_standard_form_and_sso_option(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
        $response->assertSee('Masuk dengan SSO Damai Jaya');
    }

    public function test_seeded_admin_can_login_without_sso(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', User::ROLE_ADMIN)->first();
        $this->assertNotNull($admin);
        $this->assertNull($admin->sso_provider);
        $this->assertNull($admin->sso_id);

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => env('ADMIN_PASSWORD', 'TempMailAdmin123!'),
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($admin);
    }
}
