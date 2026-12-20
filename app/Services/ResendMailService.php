<?php

namespace App\Services;

use App\Models\MailDomain;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ResendMailService
{
    /**
     * Resolve global Resend settings from database (user_id=0) with .env fallback.
     *
     * @return array{enabled: bool, api_key: string, default_from_name: string}
     */
    public static function resolveConfig(): array
    {
        $rows = Setting::getMany([
            'resend.enabled',
            'resend.api_key',
            'resend.default_from_name',
        ], 0);

        $envKey = trim((string) config('services.resend.key', ''));
        $apiKey = array_key_exists('resend.api_key', $rows) ? trim($rows['resend.api_key']) : $envKey;
        $enabledRaw = $rows['resend.enabled'] ?? ($apiKey !== '' ? '1' : '0');

        return [
            'enabled' => in_array(strtolower(trim($enabledRaw)), ['1', 'true', 'yes', 'on'], true),
            'api_key' => $apiKey,
            'default_from_name' => trim($rows['resend.default_from_name'] ?? ''),
        ];
    }

    /**
     * Check whether outbound sending via Resend is enabled and configured.
     */
    public static function isConfigured(): bool
    {
        $cfg = static::resolveConfig();

        return $cfg['enabled'] && $cfg['api_key'] !== '';
    }

    /**
     * Send an email via Resend REST API.
     *
     * @param  array{from: string, to: string, subject: string, text: string, html?: string|null, reply_to?: string|null, attachments?: array<int, array{filename: string, content: string}>}  $payload
     * @return array{id: string|null, raw: array<string, mixed>}
     */
    public function send(array $payload): array
    {
        $cfg = static::resolveConfig();
        if (! $cfg['enabled']) {
            throw new RuntimeException('Pengiriman email melalui Resend sedang dinonaktifkan di Pengaturan → Resend API.');
        }
        if ($cfg['api_key'] === '') {
            throw new RuntimeException('API Key Resend belum dikonfigurasi. Silakan isi di Pengaturan → Resend API.');
        }

        $body = [
            'from' => $payload['from'],
            'to' => [$payload['to']],
            'subject' => $payload['subject'],
            'text' => $payload['text'],
        ];

        if (! empty($payload['html'])) {
            $body['html'] = $payload['html'];
        }
        if (! empty($payload['reply_to'])) {
            $body['reply_to'] = $payload['reply_to'];
        }
        if (! empty($payload['attachments'])) {
            $body['attachments'] = $payload['attachments'];
        }

        $response = Http::timeout(20)
            ->acceptJson()
            ->withToken($cfg['api_key'])
            ->post('https://api.resend.com/emails', $body);

        if (! $response->successful()) {
            $err = (string) ($response->json('message') ?: $response->json('name') ?: "HTTP {$response->status()}");
            throw new RuntimeException("Gagal mengirim email via Resend: {$err}");
        }

        $data = $response->json();

        return [
            'id' => is_array($data) ? ($data['id'] ?? null) : null,
            'raw' => is_array($data) ? $data : [],
        ];
    }

    /**
     * Test Resend API key connectivity by listing configured domains.
     *
     * @return array{ok: bool, message: string, domains: array<int, array<string, mixed>>}
     */
    public function testConnection(?string $overrideKey = null): array
    {
        $cfg = static::resolveConfig();
        $apiKey = $overrideKey !== null && trim($overrideKey) !== '' ? trim($overrideKey) : $cfg['api_key'];

        if ($apiKey === '') {
            return [
                'ok' => false,
                'message' => 'API Key Resend belum diisi.',
                'domains' => [],
            ];
        }

        $response = Http::timeout(15)
            ->acceptJson()
            ->withToken($apiKey)
            ->get('https://api.resend.com/domains');

        if (! $response->successful()) {
            $err = (string) ($response->json('message') ?: $response->json('name') ?: "HTTP {$response->status()}");

            return [
                'ok' => false,
                'message' => "Koneksi Resend gagal: {$err}",
                'domains' => [],
            ];
        }

        $domains = $response->json('data');
        if (! is_array($domains)) {
            $domains = [];
        }

        return [
            'ok' => true,
            'message' => 'Koneksi ke Resend berhasil! Ditemukan '.count($domains).' domain.',
            'domains' => $domains,
        ];
    }

    /**
     * Synchronize registered domains from Resend into local mail_domains table.
     * Any local domain not found in Resend will have its resend_* fields cleared
     * so it can no longer send outbound emails.
     *
     * @return array{ok: bool, message: string, total: int, created: int, updated: int, cleared: int}
     */
    public function syncDomains(): array
    {
        $check = $this->testConnection();
        if (! $check['ok']) {
            return [
                'ok' => false,
                'message' => $check['message'],
                'total' => 0,
                'created' => 0,
                'updated' => 0,
                'cleared' => 0,
            ];
        }

        $now = now();
        $remoteNames = [];
        $created = 0;
        $updated = 0;
        $hasDefault = MailDomain::query()->where('is_default', true)->exists();

        foreach ($check['domains'] as $item) {
            if (! is_array($item) || empty($item['name'])) {
                continue;
            }

            $name = strtolower(trim((string) $item['name']));
            $resendId = isset($item['id']) ? trim((string) $item['id']) : null;
            $status = isset($item['status']) ? strtolower(trim((string) $item['status'])) : 'unknown';

            $remoteNames[] = $name;

            $existing = MailDomain::query()->where('domain', $name)->first();
            if ($existing) {
                $existing->update([
                    'resend_domain_id' => $resendId,
                    'resend_status' => $status,
                    'resend_synced_at' => $now,
                ]);
                $updated++;
            } else {
                MailDomain::query()->create([
                    'domain' => $name,
                    'is_active' => true,
                    'is_default' => ! $hasDefault,
                    'notes' => 'Disinkronkan dari Resend',
                    'resend_domain_id' => $resendId,
                    'resend_status' => $status,
                    'resend_synced_at' => $now,
                ]);
                $hasDefault = true;
                $created++;
            }
        }

        $clearedQuery = MailDomain::query()
            ->where(function ($q) {
                $q->whereNotNull('resend_domain_id')
                    ->orWhereNotNull('resend_status');
            });

        if ($remoteNames !== []) {
            $clearedQuery->whereNotIn('domain', $remoteNames);
        }

        $cleared = $clearedQuery->update([
            'resend_domain_id' => null,
            'resend_status' => null,
            'resend_synced_at' => $now,
        ]);

        return [
            'ok' => true,
            'message' => "Sinkronisasi Resend selesai: {$created} domain baru, {$updated} diperbarui, {$cleared} dicabut status Resend-nya.",
            'total' => count($remoteNames),
            'created' => $created,
            'updated' => $updated,
            'cleared' => $cleared,
        ];
    }
}
