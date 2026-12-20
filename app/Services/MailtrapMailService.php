<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MailtrapMailService
{
    private const API_BASE = 'https://send.api.mailtrap.io/api/send';

    /**
     * Resolve global Mailtrap settings from database (user_id=0) with .env fallback.
     *
     * @return array{enabled: bool, api_key: string, inbox_id: string, default_from_name: string}
     */
    public static function resolveConfig(): array
    {
        $rows = Setting::getMany([
            'mailtrap.enabled',
            'mailtrap.api_key',
            'mailtrap.inbox_id',
            'mailtrap.default_from_name',
        ], 0);

        $envKey = trim((string) config('services.mailtrap.key', ''));
        $apiKey = array_key_exists('mailtrap.api_key', $rows) ? trim($rows['mailtrap.api_key']) : $envKey;
        $enabledRaw = $rows['mailtrap.enabled'] ?? ($apiKey !== '' ? '1' : '0');

        return [
            'enabled' => in_array(strtolower(trim($enabledRaw)), ['1', 'true', 'yes', 'on'], true),
            'api_key' => $apiKey,
            'inbox_id' => trim($rows['mailtrap.inbox_id'] ?? ''),
            'default_from_name' => trim($rows['mailtrap.default_from_name'] ?? ''),
        ];
    }

    /**
     * Check whether outbound sending via Mailtrap is enabled and configured.
     */
    public static function isConfigured(): bool
    {
        $cfg = static::resolveConfig();

        return $cfg['enabled'] && $cfg['api_key'] !== '';
    }

    /**
     * Send an email via Mailtrap sending API.
     *
     * @param  array{from: string, to: string, subject: string, text: string, html?: string|null, reply_to?: string|null, attachments?: array<int, array{filename: string, content: string}>}  $payload
     * @return array{id: string|null, raw: array<string, mixed>}
     */
    public function send(array $payload): array
    {
        $cfg = static::resolveConfig();
        if (! $cfg['enabled']) {
            throw new RuntimeException('Pengiriman email melalui Mailtrap sedang dinonaktifkan di Pengaturan → Mailtrap API.');
        }
        if ($cfg['api_key'] === '') {
            throw new RuntimeException('API Key Mailtrap belum dikonfigurasi. Silakan isi di Pengaturan → Mailtrap API.');
        }

        $body = [
            'from' => ['email' => $payload['from'], 'name' => $cfg['default_from_name'] ?: $payload['from']],
            'to' => [['email' => $payload['to']]],
            'subject' => $payload['subject'],
            'text' => $payload['text'],
        ];

        if (! empty($payload['html'])) {
            $body['html'] = $payload['html'];
        }
        if (! empty($payload['reply_to'])) {
            $body['reply_to'] = ['email' => $payload['reply_to']];
        }
        if (! empty($payload['attachments'])) {
            $body['attachments'] = array_map(fn ($a) => [
                'filename' => $a['filename'],
                'content' => $a['content'],
            ], $payload['attachments']);
        }
        if ($cfg['inbox_id'] !== '') {
            $body['inbox_id'] = $cfg['inbox_id'];
        }

        $response = Http::timeout(20)
            ->acceptJson()
            ->withToken($cfg['api_key'])
            ->post(self::API_BASE, $body);

        if (! $response->successful()) {
            $err = (string) ($response->json('errors.0.message') ?: $response->json('message') ?: "HTTP {$response->status()}");
            throw new RuntimeException("Gagal mengirim email via Mailtrap: {$err}");
        }

        $data = $response->json();

        return [
            'id' => is_array($data) ? ($data['message_ids'][0] ?? ($data['id'] ?? null)) : null,
            'raw' => is_array($data) ? $data : [],
        ];
    }

    /**
     * Test Mailtrap API key connectivity by listing inboxes of the default account.
     *
     * @return array{ok: bool, message: string, inboxes: array<int, array<string, mixed>>}
     */
    public function testConnection(?string $overrideKey = null): array
    {
        $cfg = static::resolveConfig();
        $apiKey = $overrideKey !== null && trim($overrideKey) !== '' ? trim($overrideKey) : $cfg['api_key'];

        if ($apiKey === '') {
            return [
                'ok' => false,
                'message' => 'API Key Mailtrap belum diisi.',
                'inboxes' => [],
            ];
        }

        $response = Http::timeout(15)
            ->acceptJson()
            ->withToken($apiKey)
            ->get('https://mailtrap.io/api/accounts');

        if (! $response->successful()) {
            $err = (string) ($response->json('message') ?: "HTTP {$response->status()}");

            return [
                'ok' => false,
                "message" => "Koneksi Mailtrap gagal: {$err}",
                'inboxes' => [],
            ];
        }

        $accounts = $response->json();
        if (! is_array($accounts)) {
            $accounts = [];
        }

        return [
            'ok' => true,
            'message' => 'Koneksi ke Mailtrap berhasil! Ditemukan '.count($accounts).' akun.',
            'inboxes' => $accounts,
        ];
    }
}