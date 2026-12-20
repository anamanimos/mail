<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\MailDomain;
use App\Models\Message;
use App\Models\Setting;
use App\Models\User;
use App\Services\MailtrapMailService;
use App\Services\ResendMailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class SettingsController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return match ($request->query('tab')) {
            'users' => redirect()->route('settings.users'),
            'domains' => redirect()->route('settings.domains'),
            'resend' => redirect()->route('settings.resend'),
            'mailtrap' => redirect()->route('settings.mailtrap'),
            default => redirect()->route('settings.sso'),
        };
    }

    public function sso(): View
    {
        return $this->renderPage('sso');
    }

    public function users(): View
    {
        return $this->renderPage('users');
    }

    public function domains(): View
    {
        return $this->renderPage('domains');
    }

    public function resend(): View
    {
        return $this->renderPage('resend');
    }

    public function mailtrap(): View
    {
        return $this->renderPage('mailtrap');
    }

    public function updateResend(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'api_key' => ['nullable', 'string', 'max:255'],
            'clear_api_key' => ['nullable', 'boolean'],
            'default_from_name' => ['nullable', 'string', 'max:120'],
        ]);

        $pairs = [
            'resend.enabled' => $request->boolean('enabled') ? '1' : '0',
            'resend.default_from_name' => trim((string) ($validated['default_from_name'] ?? '')),
        ];

        $typedKey = trim((string) ($validated['api_key'] ?? ''));
        if ($request->boolean('clear_api_key')) {
            $pairs['resend.api_key'] = '';
        } elseif ($typedKey !== '') {
            $pairs['resend.api_key'] = $typedKey;
        }

        Setting::setMany($pairs, 0);

        return redirect()
            ->route('settings.resend')
            ->with('toast', 'Pengaturan Resend API berhasil disimpan.');
    }

    public function updateMailtrap(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'api_key' => ['nullable', 'string', 'max:255'],
            'clear_api_key' => ['nullable', 'boolean'],
            'inbox_id' => ['nullable', 'string', 'max:64'],
            'default_from_name' => ['nullable', 'string', 'max:120'],
        ]);

        $pairs = [
            'mailtrap.enabled' => $request->boolean('enabled') ? '1' : '0',
            'mailtrap.inbox_id' => trim((string) ($validated['inbox_id'] ?? '')),
            'mailtrap.default_from_name' => trim((string) ($validated['default_from_name'] ?? '')),
        ];

        $typedKey = trim((string) ($validated['api_key'] ?? ''));
        if ($request->boolean('clear_api_key')) {
            $pairs['mailtrap.api_key'] = '';
        } elseif ($typedKey !== '') {
            $pairs['mailtrap.api_key'] = $typedKey;
        }

        Setting::setMany($pairs, 0);

        return redirect()
            ->route('settings.mailtrap')
            ->with('toast', 'Pengaturan Mailtrap API berhasil disimpan.');
    }

    public function testMailtrap(Request $request, MailtrapMailService $mailtrap): JsonResponse
    {
        $validated = $request->validate([
            'api_key' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $result = $mailtrap->testConnection($validated['api_key'] ?? null);

            return response()->json($result, $result['ok'] ? 200 : 422);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Error menghubungi server Mailtrap: '.$e->getMessage(),
                'inboxes' => [],
            ], 502);
        }
    }

    public function testResend(Request $request, ResendMailService $resend): JsonResponse
    {
        $validated = $request->validate([
            'api_key' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $result = $resend->testConnection($validated['api_key'] ?? null);

            return response()->json($result, $result['ok'] ? 200 : 422);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Error menghubungi server Resend: '.$e->getMessage(),
                'domains' => [],
            ], 502);
        }
    }

    public function syncResendDomains(Request $request, ResendMailService $resend): RedirectResponse
    {
        $redirectTab = $request->input('redirect_to') === 'domains' ? 'settings.domains' : 'settings.resend';

        try {
            $result = $resend->syncDomains();

            if (! $result['ok']) {
                return redirect()->route($redirectTab)->with('error', $result['message']);
            }

            return redirect()->route($redirectTab)->with('toast', $result['message']);
        } catch (Throwable $e) {
            return redirect()
                ->route($redirectTab)
                ->with('error', 'Gagal sinkronisasi domain Resend: '.$e->getMessage());
        }
    }

    private function renderPage(string $tab): View
    {
        $cfg = SsoController::resolveConfig();

        $users = User::query()
            ->withCount(['addresses', 'messages'])
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        $userStats = [
            'total' => $users->count(),
            'active' => $users->where('is_active', true)->count(),
            'admins' => $users->where('role', User::ROLE_ADMIN)->count(),
            'sso' => $users->whereNotNull('sso_provider')->count(),
        ];

        $domains = MailDomain::query()
            ->orderByDesc('is_default')
            ->orderBy('domain')
            ->get()
            ->map(function (MailDomain $d) {
                $d->addresses_count = Address::query()->where('domain', $d->domain)->count();

                return $d;
            });

        $resendCfg = ResendMailService::resolveConfig();
        $mailtrapCfg = MailtrapMailService::resolveConfig();

        $sentByProvider = Message::query()
            ->select('provider', DB::raw('count(*) as total'))
            ->where('direction', Message::DIRECTION_OUTBOUND)
            ->groupBy('provider')
            ->pluck('total', 'provider')
            ->toArray();
        $failedByProvider = Message::query()
            ->select('provider', DB::raw('count(*) as total'))
            ->whereNotNull('provider_error')
            ->groupBy('provider')
            ->pluck('total', 'provider')
            ->toArray();
        $mailtrapMonthly = Message::query()
            ->where('provider', 'mailtrap')
            ->where('direction', Message::DIRECTION_OUTBOUND)
            ->where('sent_at', '>=', now()->subDays(30))
            ->count();
        $resendMonthly = Message::query()
            ->where('provider', 'resend')
            ->where('direction', Message::DIRECTION_OUTBOUND)
            ->where('sent_at', '>=', now()->subDays(30))
            ->count();

        return view('settings', [
            'activeNav' => 'settings.'.$tab,
            'activeTab' => $tab,
            'ssoSettings' => [
                'enabled' => $cfg['enabled'],
                'url' => $cfg['url'],
                'app_uuid' => $cfg['uuid'],
                'mode' => $cfg['mode'],
                'has_client_secret' => $cfg['client_secret'] !== '',
                'masked_client_secret' => $cfg['client_secret'] !== '' ? '••••'.substr($cfg['client_secret'], -4) : '',
                'has_api_key' => $cfg['api_key'] !== '',
                'masked_api_key' => $cfg['api_key'] !== '' ? '••••'.substr($cfg['api_key'], -4) : '',
                'callback_token_url' => route('sso.callback'),
                'callback_oidc_url' => route('sso.oidc.callback'),
            ],
            'resendSettings' => [
                'enabled' => $resendCfg['enabled'],
                'has_api_key' => $resendCfg['api_key'] !== '',
                'masked_api_key' => $resendCfg['api_key'] !== '' ? '••••'.substr($resendCfg['api_key'], -4) : '',
                'default_from_name' => $resendCfg['default_from_name'],
            ],
            'mailtrapSettings' => [
                'enabled' => $mailtrapCfg['enabled'],
                'has_api_key' => $mailtrapCfg['api_key'] !== '',
                'masked_api_key' => $mailtrapCfg['api_key'] !== '' ? '••••'.substr($mailtrapCfg['api_key'], -4) : '',
                'inbox_id' => $mailtrapCfg['inbox_id'],
                'default_from_name' => $mailtrapCfg['default_from_name'],
            ],
            'providerUsage' => [
                'resend_monthly' => $resendMonthly,
                'mailtrap_monthly' => $mailtrapMonthly,
                'sent_resend' => $sentByProvider['resend'] ?? 0,
                'sent_mailtrap' => $sentByProvider['mailtrap'] ?? 0,
                'failed_resend' => $failedByProvider['resend'] ?? 0,
                'failed_mailtrap' => $failedByProvider['mailtrap'] ?? 0,
            ],
            'users' => $users,
            'userStats' => $userStats,
            'domains' => $domains,
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_USER])],
            'source' => ['nullable', Rule::in(['manual', 'erp'])],
            'sso_id' => ['nullable', 'string', 'max:120'],
        ]);

        $isErp = ($validated['source'] ?? 'manual') === 'erp';

        User::query()->create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'sso_provider' => $isErp ? 'damaijaya' : null,
            'sso_id' => $isErp && ! empty($validated['sso_id']) ? trim((string) $validated['sso_id']) : null,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        return redirect()
            ->route('settings.users')
            ->with('toast', "User {$validated['email']} berhasil ditambahkan.");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['sometimes', Rule::in([User::ROLE_ADMIN, User::ROLE_USER])],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($user->id === $request->user()?->id && array_key_exists('is_active', $validated) && ! $validated['is_active']) {
            return redirect()
                ->route('settings.users')
                ->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update($validated);

        return redirect()
            ->route('settings.users')
            ->with('toast', "Data user {$user->name} diperbarui.");
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()?->id) {
            return redirect()
                ->route('settings.users')
                ->with('error', 'Anda tidak dapat menghapus akun yang sedang dipakai.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('settings.users')
            ->with('toast', "User {$name} telah dihapus.");
    }

    public function fetchErpUsers(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'erp_api_key' => ['nullable', 'string', 'max:255'],
            'save_api_key' => ['nullable', 'boolean'],
        ]);

        $cfg = SsoController::resolveConfig();
        $typedKey = trim((string) ($validated['erp_api_key'] ?? ''));
        $apiKey = $typedKey !== '' ? $typedKey : $cfg['api_key'];

        if ($apiKey === '') {
            return response()->json([
                'ok' => false,
                'needs_api_key' => true,
                'message' => 'API Key ERP belum diisi. Masukkan API Key dari app.damaijaya.my.id atau simpan di tab Pengaturan SSO.',
            ], 422);
        }

        if ($typedKey !== '' && $request->boolean('save_api_key')) {
            Setting::setMany(['sso.api_key' => $typedKey], 0);
        }

        $query = ['limit' => 50];
        if (! empty($validated['search'])) {
            $query['search'] = trim((string) $validated['search']);
        }

        try {
            $response = Http::timeout(15)
                ->acceptJson()
                ->withHeaders(['X-API-Key' => $apiKey])
                ->get($cfg['url'].'/api/v1/users', $query);

            if (! $response->successful()) {
                $err = (string) ($response->json('message') ?: "HTTP {$response->status()}");

                return response()->json([
                    'ok' => false,
                    'needs_api_key' => $response->status() === 401,
                    'message' => "Gagal mengambil data user dari {$cfg['url']}: {$err}",
                ], $response->status() === 401 ? 422 : 502);
            }

            $rows = $response->json('data');
            if (! is_array($rows)) {
                $rows = [];
            }

            $existingEmails = User::query()
                ->pluck('email')
                ->map(fn ($e) => strtolower((string) $e))
                ->flip();

            $mapped = collect($rows)
                ->filter(fn ($r) => is_array($r) && ! empty($r['email']))
                ->map(function (array $r) use ($existingEmails) {
                    $email = strtolower(trim((string) $r['email']));
                    $erpRole = strtolower(trim((string) ($r['role'] ?? $r['role_name'] ?? '')));

                    return [
                        'erp_id' => (string) ($r['id'] ?? $r['sub'] ?? ''),
                        'name' => trim((string) ($r['name'] ?? Str::before($email, '@'))),
                        'email' => $email,
                        'role' => in_array($erpRole, ['admin', 'superadmin', 'super_admin', 'owner'], true)
                            ? User::ROLE_ADMIN
                            : User::ROLE_USER,
                        'already_registered' => $existingEmails->has($email),
                    ];
                })
                ->values()
                ->all();

            return response()->json(['ok' => true, 'users' => $mapped]);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Error menghubungi server ERP: '.$e->getMessage(),
            ], 502);
        }
    }

    public function importErpUsers(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'users' => ['required', 'array', 'min:1'],
            'users.*.erp_id' => ['nullable', 'string', 'max:120'],
            'users.*.name' => ['required', 'string', 'min:1', 'max:120'],
            'users.*.email' => ['required', 'email', 'max:255'],
            'users.*.role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_USER])],
        ]);

        $res = DB::transaction(function () use ($validated): array {
            $created = 0;
            $linked = 0;

            foreach ($validated['users'] as $item) {
                $email = strtolower(trim((string) $item['email']));
                $erpId = ! empty($item['erp_id']) ? trim((string) $item['erp_id']) : null;
                $existing = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

                if ($existing) {
                    $existing->update([
                        'sso_provider' => 'damaijaya',
                        'sso_id' => $erpId ?: $existing->sso_id,
                    ]);
                    $linked++;
                } else {
                    User::query()->create([
                        'name' => trim((string) $item['name']),
                        'email' => $email,
                        'password' => Hash::make(Str::random(40)),
                        'role' => $item['role'],
                        'sso_provider' => 'damaijaya',
                        'sso_id' => $erpId,
                        'is_active' => true,
                        'email_verified_at' => now(),
                    ]);
                    $created++;
                }
            }

            return ['created' => $created, 'linked' => $linked];
        });

        return response()->json([
            'ok' => true,
            'message' => "Impor selesai: {$res['created']} user baru dibuat, {$res['linked']} user ditautkan ke SSO.",
        ]);
    }
}
