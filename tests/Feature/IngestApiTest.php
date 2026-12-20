<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Attachment;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IngestApiTest extends TestCase
{
    use RefreshDatabase;

    private string $secret = 'test-ingest-hmac-secret-123';

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('tempmail.ingest_hmac_secret', $this->secret);
        config()->set('tempmail.accept_policy', 'registered_only');
        config()->set('tempmail.attachment_disk', 'local');
        Storage::fake('local');
    }

    private function signedPost(array $payload, ?int $timestamp = null, ?string $signatureOverride = null)
    {
        $ts = (string) ($timestamp ?? time());
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $sig = $signatureOverride ?? hash_hmac('sha256', "{$ts}.{$body}", $this->secret);

        return $this->call(
            'POST',
            '/api/ingest',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_TIMESTAMP' => $ts,
                'HTTP_X_SIGNATURE' => $sig,
                'HTTP_X_IDEMPOTENCY_KEY' => $payload['idempotencyKey'],
            ],
            $body
        );
    }

    public function test_rejects_invalid_signature_and_expired_timestamp(): void
    {
        $payload = [
            'idempotencyKey' => hash('sha256', 'msg-1|user@example.com'),
            'to' => 'user@example.com',
            'from' => 'noreply@site.com',
            'subject' => 'Test',
        ];

        $this->signedPost($payload, time(), 'deadbeef')->assertStatus(401);
        $this->signedPost($payload, time() - 600)->assertStatus(401);
    }

    public function test_rejects_unregistered_address_in_registered_only_mode(): void
    {
        $payload = [
            'idempotencyKey' => hash('sha256', 'msg-2|unknown@example.com'),
            'to' => 'unknown@example.com',
            'from' => 'noreply@site.com',
            'subject' => 'Hello',
        ];

        $res = $this->signedPost($payload);
        $res->assertOk()->assertJson([
            'ok' => true,
            'accepted' => false,
            'reason' => 'unregistered_address',
        ]);
        $this->assertSame(0, Message::query()->count());
    }

    public function test_stores_message_attachment_otp_and_deduplicates_idempotently(): void
    {
        $address = Address::query()->create([
            'local_part' => 'mybox',
            'domain' => 'example.com',
            'permanent' => true,
        ]);

        $idempotencyKey = hash('sha256', 'msg-3|mybox@example.com');
        $payload = [
            'idempotencyKey' => $idempotencyKey,
            'to' => 'mybox@example.com',
            'from' => 'noreply@github.com',
            'subject' => 'Your verification code',
            'receivedAt' => '2026-12-09T08:00:00Z',
            'messageId' => '<msg-3@github.com>',
            'text' => 'Your verification code is 739104.',
            'html' => '<p>Your verification code is <strong>739104</strong>.</p>',
            'rawSize' => 1024,
            'attachments' => [
                [
                    'filename' => 'invoice.txt',
                    'mimeType' => 'text/plain',
                    'size' => 5,
                    'contentBase64' => base64_encode('hello'),
                ],
            ],
        ];

        $first = $this->signedPost($payload);
        $first->assertOk()->assertJson([
            'ok' => true,
            'accepted' => true,
            'duplicate' => false,
        ]);

        $second = $this->signedPost($payload);
        $second->assertOk()->assertJson([
            'ok' => true,
            'accepted' => true,
            'duplicate' => true,
        ]);

        $this->assertSame(1, Message::query()->count());
        $msg = Message::query()->firstOrFail();
        $this->assertSame($address->id, $msg->address_id);
        $this->assertSame('739104', $msg->detected_otp);

        $this->assertSame(1, Attachment::query()->count());
        $att = Attachment::query()->firstOrFail();
        Storage::disk('local')->assertExists($att->storage_path);
    }

    public function test_auto_registers_address_in_accept_all_mode(): void
    {
        config()->set('tempmail.accept_policy', 'accept_all');

        $payload = [
            'idempotencyKey' => hash('sha256', 'msg-4|fresh@example.com'),
            'to' => 'fresh@example.com',
            'from' => 'noreply@site.com',
            'subject' => 'Welcome',
            'text' => 'Hi there',
        ];

        $this->signedPost($payload)->assertOk()->assertJson(['ok' => true, 'accepted' => true]);

        $this->assertDatabaseHas('addresses', [
            'local_part' => 'fresh',
            'domain' => 'example.com',
            'permanent' => 1,
        ]);
    }
}
