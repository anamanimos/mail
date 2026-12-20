<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\MailDomain;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiDomainTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_multiple_domains_and_user_can_create_per_domain_addresses(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $user = User::factory()->create(['role' => User::ROLE_USER, 'is_active' => true]);

        $this->actingAs($user)->get('/admin/domains')->assertStatus(403);

        // Admin adds two domains
        $this->actingAs($admin)->post('/admin/domains', [
            'domain' => 'alpha.mail',
            'is_default' => '1',
        ])->assertRedirect('/admin/domains');

        $this->actingAs($admin)->post('/admin/domains', [
            'domain' => 'beta.mail',
        ])->assertRedirect('/admin/domains');

        $this->assertDatabaseHas('mail_domains', ['domain' => 'alpha.mail', 'is_default' => 1, 'is_active' => 1]);
        $this->assertDatabaseHas('mail_domains', ['domain' => 'beta.mail', 'is_default' => 0, 'is_active' => 1]);

        // Inbox shows domain dropdown when >1 active domains exist
        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('<select name="domain"', false)
            ->assertSee('@alpha.mail')
            ->assertSee('@beta.mail');

        // Same local_part on two different domains creates two distinct permanent addresses
        $this->actingAs($user)->post('/addresses', ['local_part' => 'shopee', 'domain' => 'alpha.mail']);
        $this->actingAs($user)->post('/addresses', ['local_part' => 'shopee@beta.mail']);

        $this->assertSame(2, Address::query()->count());
        $this->assertDatabaseHas('addresses', ['local_part' => 'shopee', 'domain' => 'alpha.mail']);
        $this->assertDatabaseHas('addresses', ['local_part' => 'shopee', 'domain' => 'beta.mail']);

        // Cannot delete domain that still has addresses
        $alpha = MailDomain::query()->where('domain', 'alpha.mail')->firstOrFail();
        $this->actingAs($admin)->delete('/admin/domains/'.$alpha->id)->assertRedirect('/admin/domains');
        $this->assertDatabaseHas('mail_domains', ['id' => $alpha->id]);
    }

    public function test_ingest_rejects_inactive_or_unknown_domain_when_domains_configured(): void
    {
        $secret = 'secret-multi-domain-test';
        config()->set('tempmail.ingest_hmac_secret', $secret);
        config()->set('tempmail.accept_policy', 'accept_all');

        MailDomain::query()->create(['domain' => 'alpha.mail', 'is_active' => true, 'is_default' => true]);
        MailDomain::query()->create(['domain' => 'disabled.mail', 'is_active' => false, 'is_default' => false]);

        $payload = [
            'idempotencyKey' => hash('sha256', 'm1|u@disabled.mail'),
            'to' => 'u@disabled.mail',
            'from' => 'noreply@site.com',
            'subject' => 'Test',
        ];

        $ts = (string) time();
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $sig = hash_hmac('sha256', "{$ts}.{$body}", $secret);

        $res = $this->call('POST', '/api/ingest', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_TIMESTAMP' => $ts,
            'HTTP_X_SIGNATURE' => $sig,
            'HTTP_X_IDEMPOTENCY_KEY' => $payload['idempotencyKey'],
        ], $body);

        $res->assertOk()->assertJson([
            'ok' => true,
            'accepted' => false,
            'reason' => 'inactive_or_unknown_domain',
        ]);
    }
}
