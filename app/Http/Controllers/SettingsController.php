<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\MailDomain;
use App\Models\Setting;
use App\Models\User;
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
