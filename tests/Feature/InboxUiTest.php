<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Attachment;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InboxUiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('tempmail.mail_domain', 'mail.test');
        config()->set('tempmail.attachment_disk', 'local');
        Storage::fake('local');

        $this->user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
    }

    public function test_custom_address_can_be_created_and_reopened_by_retyping(): void
    {
        $createRes = $this->actingAs($this->user)->post('/addresses', [
            'local_part' => 'shopee-promo',
            'label' => 'Belanja',
        ]);

        $address = Address::query()->where('local_part', 'shopee-promo')->firstOrFail();
        $this->assertTrue($address->permanent);
        $this->assertSame('mail.test', $address->domain);
        $createRes->assertRedirect(route('home', ['address_id' => $address->id]));

        // Re-typing the same address (even with @domain) reopens existing address without duplicate
        $reopenRes = $this->actingAs($this->user)->post('/addresses', [
            'local_part' => 'shopee-promo@mail.test',
        ]);

        $reopenRes->assertRedirect(route('home', ['address_id' => $address->id]));
        $this->assertSame(1, Address::query()->count());
    }

    public function test_inbox_displays_sandboxed_html_otp_filter_and_attachment_download(): void
    {
        $address = Address::query()->create([
            'user_id' => $this->user->id,
            'local_part' => 'github',
            'domain' => 'mail.test',
            'permanent' => true,
        ]);

        $otpMsg = Message::query()->create([
            'address_id' => $address->id,
            'idempotency_key' => hash('sha256', 'otp-1'),
            'from_addr' => 'noreply@github.com',
            'subject' => 'Verification Code',
            'received_at' => now(),
            'text_body' => 'Your code is 554433',
            'html_body' => '<p>Code 554433</p><img src="https://tracker.example.com/pixel.png"><script>alert(1)</script>',
            'detected_otp' => '554433',
        ]);

        Message::query()->create([
            'address_id' => $address->id,
            'idempotency_key' => hash('sha256', 'news-2'),
            'from_addr' => 'news@digest.com',
            'subject' => 'Weekly Digest',
            'received_at' => now()->subMinute(),
            'text_body' => 'Hello world',
        ]);

        Storage::disk('local')->put('attachments/1/1/doc.txt', 'secret-doc');
        $att = Attachment::query()->create([
            'message_id' => $otpMsg->id,
            'filename' => 'doc.txt',
            'mime_type' => 'text/plain',
            'size' => 10,
            'storage_path' => 'attachments/1/1/doc.txt',
        ]);

        $page = $this->actingAs($this->user)->get('/?address_id='.$address->id.'&filter=otp');
        $page->assertOk();
        $page->assertSee('Verification Code');
        $page->assertDontSee('Weekly Digest');
        $page->assertSee('554433');
        $page->assertSee('sandbox=""', false);
        $page->assertSee('data-blocked-src=&quot;&quot;', false);
        $page->assertSee('[Gambar remote diblokir]', false);

        $dl = $this->actingAs($this->user)->get(route('attachments.download', $att));
        $dl->assertOk();
        $this->assertSame('secret-doc', $dl->streamedContent());

        // Delete address cleans up attachment on disk and DB rows
        $this->actingAs($this->user)->delete(route('addresses.destroy', $address))
            ->assertRedirect(route('home'));

        $this->assertSame(0, Address::query()->count());
        $this->assertSame(0, Message::query()->count());
        Storage::disk('local')->assertMissing('attachments/1/1/doc.txt');
    }
}
