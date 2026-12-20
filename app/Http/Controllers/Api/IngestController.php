<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Attachment;
use App\Models\MailDomain;
use App\Models\Message;
use App\Services\OtpDetector;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class IngestController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'idempotencyKey' => ['required', 'string', 'max:64'],
            'to' => ['required', 'email', 'max:320'],
            'from' => ['required', 'string', 'max:320'],
            'subject' => ['nullable', 'string', 'max:512'],
            'receivedAt' => ['nullable', 'date'],
            'messageId' => ['nullable', 'string', 'max:512'],
            'text' => ['nullable', 'string'],
            'html' => ['nullable', 'string'],
            'rawSize' => ['nullable', 'integer', 'min:0'],
            'attachments' => ['nullable', 'array'],
            'attachments.*.filename' => ['nullable', 'string', 'max:255'],
            'attachments.*.mimeType' => ['nullable', 'string', 'max:127'],
            'attachments.*.size' => ['nullable', 'integer', 'min:0'],
            'attachments.*.contentBase64' => ['required_with:attachments', 'string'],
        ]);

        $idempotencyKey = trim($validated['idempotencyKey']);

        if (Message::query()->where('idempotency_key', $idempotencyKey)->exists()) {
            return response()->json(['ok' => true, 'accepted' => true, 'duplicate' => true]);
        }

        $toEmail = strtolower(trim($validated['to']));
        if (! str_contains($toEmail, '@')) {
            return response()->json(['ok' => false, 'message' => 'Invalid recipient address.'], 422);
        }

        [$localPart, $domain] = explode('@', $toEmail, 2);

        if (MailDomain::query()->exists()) {
            $domainActive = MailDomain::query()
                ->where('domain', $domain)
                ->where('is_active', true)
                ->exists();

            if (! $domainActive) {
                return response()->json([
                    'ok' => true,
                    'accepted' => false,
                    'reason' => 'inactive_or_unknown_domain',
                ]);
            }
        }

        $address = Address::query()
            ->where('local_part', $localPart)
            ->where('domain', $domain)
            ->first();

        if (! $address) {
            if (config('tempmail.accept_policy') === 'accept_all') {
                $address = Address::query()->create([
                    'local_part' => $localPart,
                    'domain' => $domain,
                    'permanent' => true,
                ]);
            } else {
                return response()->json([
                    'ok' => true,
                    'accepted' => false,
                    'reason' => 'unregistered_address',
                ]);
            }
        }

        if ($address->isExpired()) {
            return response()->json([
                'ok' => true,
                'accepted' => false,
                'reason' => 'address_expired',
            ]);
        }

        $receivedAt = ! empty($validated['receivedAt'])
            ? Carbon::parse($validated['receivedAt'])->utc()
            : now()->utc();

        $subject = $validated['subject'] ?? null;
        $textBody = $validated['text'] ?? null;
        $htmlBody = $validated['html'] ?? null;

        $message = DB::transaction(function () use (
            $address,
            $idempotencyKey,
            $validated,
            $subject,
            $textBody,
            $htmlBody,
            $receivedAt
        ): Message {
            $msg = Message::query()->create([
                'address_id' => $address->id,
                'idempotency_key' => $idempotencyKey,
                'message_id' => $validated['messageId'] ?? null,
                'from_addr' => mb_substr(trim($validated['from']), 0, 320),
                'subject' => $subject !== null ? mb_substr($subject, 0, 512) : null,
                'received_at' => $receivedAt,
                'text_body' => $textBody,
                'html_body' => $htmlBody,
                'raw_size' => $validated['rawSize'] ?? null,
                'is_read' => false,
                'detected_otp' => OtpDetector::detect($subject, $textBody, $htmlBody),
            ]);

            $disk = (string) config('tempmail.attachment_disk', 'local');

            foreach ($validated['attachments'] ?? [] as $att) {
                $raw = base64_decode((string) $att['contentBase64'], true);
                if ($raw === false) {
                    continue;
                }

                $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename((string) ($att['filename'] ?? 'attachment.bin'))) ?: 'attachment.bin';
                $storagePath = "attachments/{$address->id}/{$msg->id}/".Str::uuid()."_{$safeName}";

                Storage::disk($disk)->put($storagePath, $raw);

                Attachment::query()->create([
                    'message_id' => $msg->id,
                    'filename' => mb_substr((string) ($att['filename'] ?? $safeName), 0, 255),
                    'mime_type' => mb_substr((string) ($att['mimeType'] ?? 'application/octet-stream'), 0, 127),
                    'size' => strlen($raw),
                    'storage_path' => $storagePath,
                ]);
            }

            return $msg;
        });

        return response()->json([
            'ok' => true,
            'accepted' => true,
            'duplicate' => false,
            'message_id' => $message->id,
        ]);
    }
}
