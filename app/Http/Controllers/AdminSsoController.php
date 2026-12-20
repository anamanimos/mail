<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Throwable;

class AdminSsoController extends Controller
{
    public function index(): View
    {
        $cfg = SsoController::resolveConfig();

        return view('admin.sso', [
            'activeNav' => 'admin.sso',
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
        ]);
    }

    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'sso_url' => ['required', 'url', 'max:255'],
            'sso_mode' => ['required', 'in:token,oidc'],
            'sso_app_uuid' => ['nullable', 'string', 'max:120'],
            'sso_client_secret' => ['nullable', 'string', 'max:255'],
            'sso_api_key' => ['nullable', 'string', 'max:255'],
        ]);

        $pairs = [
            'sso.enabled' => $request->boolean('sso_enabled') ? '1' : '0',
            'sso.url' => rtrim(trim($validated['sso_url']), '/'),
            'sso.mode' => $validated['sso_mode'],
            'sso.app_uuid' => trim((string) ($validated['sso_app_uuid'] ?? '')),
        ];

        if ($request->boolean('clear_sso_secret')) {
            $pairs['sso.client_secret'] = '';
        } elseif (filled($validated['sso_client_secret'] ?? null)) {
            $pairs['sso.client_secret'] = trim((string) $validated['sso_client_secret']);
        }

        if ($request->boolean('clear_sso_api_key')) {
            $pairs['sso.api_key'] = '';
        } elseif (filled($validated['sso_api_key'] ?? null)) {
            $pairs['sso.api_key'] = trim((string) $validated['sso_api_key']);
        }

        Setting::setMany($pairs, 0);

        $msg = 'Konfigurasi SSO Damai Jaya berhasil disimpan.';
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $msg]);
        }

        if ($request->input('redirect_to') === 'settings') {
            return redirect()->route('settings.sso')->with('toast', $msg);
        }

        return redirect()->route('admin.sso.index')->with('toast', $msg);
    }

    public function test(Request $request): JsonResponse
    {
        $url = rtrim(trim((string) $request->input('sso_url', SsoController::resolveConfig()['url'])), '/');
        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return response()->json(['ok' => false, 'message' => 'URL SSO tidak valid.'], 422);
        }

        try {
            $res = Http::timeout(8)->get($url.'/.well-known/openid-configuration');
            if ($res->successful()) {
                return response()->json(['ok' => true, 'message' => "Endpoint OIDC {$url} merespons HTTP {$res->status()}."]);
            }

            $fallback = Http::timeout(8)->get($url);

            return response()->json([
                'ok' => $fallback->successful(),
                'message' => "Server {$url} merespons HTTP {$fallback->status()}.",
            ], $fallback->successful() ? 200 : 502);
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'Gagal menghubungi server SSO: '.$e->getMessage()], 502);
        }
    }
}
