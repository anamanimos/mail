<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Attachment;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PruneMessagesCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_prune_respects_retention_days_and_max_messages_per_address(): void
    {
        Storage::fake('local');
        config()->set('tempmail.attachment_disk', 'local');
        config()->set('tempmail.retention_days', 30);
        config()->set('tempmail.max_messages_per_address', 2);

        $permAddress = Address::query()->create([
            'local_part' => 'keep',
            'domain' => 'mail.test',
            'permanent' => true,
        ]);

        // 1 old message (> 30 days)
        $oldMsg = Message::query()->create([
            'address_id' => $permAddress->id,
            'idempotency_key' => hash('sha256', 'old-1'),
            'from_addr' => 'a@b.com',
            'subject' => 'Old',
            'received_at' => now()->subDays(45),
        ]);
        Storage::disk('local')->put('attachments/old.txt', 'old');
        Attachment::query()->create([
            'message_id' => $oldMsg->id,
            'filename' => 'old.txt',
            'mime_type' => 'text/plain',
            'size' => 3,
            'storage_path' => 'attachments/old.txt',
        ]);

        // 3 recent messages (only newest 2 should remain due to max_messages_per_address = 2)
        foreach ([3, 2, 1] as $i => $daysAgo) {
            Message::query()->create([
                'address_id' => $permAddress->id,
                'idempotency_key' => hash('sha256', "recent-{$i}"),
                'from_addr' => 'a@b.com',
                'subject' => "Recent {$daysAgo}",
                'received_at' => now()->subDays($daysAgo),
            ]);
        }

        // Expired temporary address
        Address::query()->create([
            'local_part' => 'temp-expired',
            'domain' => 'mail.test',
            'permanent' => false,
            'expires_at' => now()->subHour(),
        ]);

        $this->artisan('tempmail:prune')->assertSuccessful();

        $this->assertDatabaseMissing('addresses', ['local_part' => 'temp-expired', 'deleted_at' => null]);
        $this->assertDatabaseHas('addresses', ['local_part' => 'keep', 'deleted_at' => null]);
        Storage::disk('local')->assertMissing('attachments/old.txt');

        $remainingSubjects = Message::query()
            ->where('address_id', $permAddress->id)
            ->orderByDesc('received_at')
            ->pluck('subject')
            ->all();

        $this->assertSame(['Recent 1', 'Recent 2'], $remainingSubjects);
    }
}
