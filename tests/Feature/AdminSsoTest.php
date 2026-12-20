<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSsoTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_access_and_update_sso_settings(): void
    {
        $regularUser = User::factory()->create(['role' => User::ROLE_USER, 'is_active' => true]);
        $adminUser = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);

        $this->actingAs($regularUser)->get('/admin/sso')->assertStatus(403);

        $this->actingAs($adminUser)->get('/admin/sso')
            ->assertOk()
            ->assertSee('Single Sign-On (app.damaijaya.my.id)');

        $res = $this->actingAs($adminUser)->postJson('/admin/sso', [
            'sso_enabled' => '1',
            'sso_url' => 'https://app.damaijaya.my.id',
            'sso_mode' => 'oidc',
            'sso_app_uuid' => '11111111-2222-3333-4444-555555555555',
            'sso_client_secret' => 'secret-xyz',
        ]);

        $res->assertOk()->assertJson(['ok' => true]);
        $this->assertSame('oidc', Setting::getValue('sso.mode', null, 0));
        $this->assertSame('11111111-2222-3333-4444-555555555555', Setting::getValue('sso.app_uuid', null, 0));
    }
}
