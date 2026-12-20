<?php

namespace App\Console\Commands;

use App\Models\Address;
use App\Models\Message;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneMessagesCommand extends Command
{
    protected $signature = 'tempmail:prune';

    protected $description = 'Prune expired addresses and old messages according to retention settings';

    public function handle(): int
    {
        $disk = (string) config('tempmail.attachment_disk', 'local');
        $retentionDays = (int) config('tempmail.retention_days', 0);
        $maxPerAddress = (int) config('tempmail.max_messages_per_address', 0);

        $deletedMessages = 0;
        $deletedAddresses = 0;

        // 1. Prune expired non-permanent addresses
        $expiredAddresses = Address::query()
            ->where('permanent', false)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->with('messages.attachments')
            ->get();

        foreach ($expiredAddresses as $address) {
            foreach ($address->messages as $msg) {
                $this->deleteAttachments($msg, $disk);
                $deletedMessages++;
            }
            $address->delete();
            $deletedAddresses++;
        }

        // 2. Prune messages older than RETENTION_DAYS
        if ($retentionDays > 0) {
            $cutoff = now()->subDays($retentionDays);
            Message::query()
                ->where('received_at', '<', $cutoff)
                ->with('attachments')
                ->chunkById(100, function ($messages) use ($disk, &$deletedMessages) {
                    foreach ($messages as $msg) {
                        $this->deleteAttachments($msg, $disk);
                        $msg->delete();
                        $deletedMessages++;
                    }
                });
        }

        // 3. Enforce MAX_MESSAGES_PER_ADDRESS
        if ($maxPerAddress > 0) {
            $addressIds = Message::query()
                ->select('address_id')
                ->groupBy('address_id')
                ->havingRaw('COUNT(*) > ?', [$maxPerAddress])
                ->pluck('address_id');

            foreach ($addressIds as $addressId) {
                $keepIds = Message::query()
                    ->where('address_id', $addressId)
                    ->orderByDesc('received_at')
                    ->orderByDesc('id')
                    ->limit($maxPerAddress)
                    ->pluck('id');

                $toDelete = Message::query()
                    ->where('address_id', $addressId)
                    ->whereNotIn('id', $keepIds)
                    ->with('attachments')
                    ->get();

                foreach ($toDelete as $msg) {
                    $this->deleteAttachments($msg, $disk);
                    $msg->delete();
                    $deletedMessages++;
                }
            }
        }

        $this->info("Pruned {$deletedMessages} messages and {$deletedAddresses} expired addresses.");

        return self::SUCCESS;
    }

    private function deleteAttachments(Message $message, string $disk): void
    {
        foreach ($message->attachments as $att) {
            Storage::disk($disk)->delete($att->storage_path);
        }
    }
}
