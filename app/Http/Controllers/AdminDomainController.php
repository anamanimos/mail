<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\MailDomain;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDomainController extends Controller
{
    public function index(): View
    {
        $domains = MailDomain::query()
            ->orderByDesc('is_default')
            ->orderBy('domain')
            ->get()
            ->map(function (MailDomain $d) {
                $d->addresses_count = Address::query()->where('domain', $d->domain)->count();

                return $d;
            });

        return view('admin.domains', [
            'activeNav' => 'admin.domains',
            'domains' => $domains,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $raw = strtolower(trim((string) $request->input('domain', '')));
        $raw = ltrim($raw, '@');
        $request->merge(['domain' => $raw]);

        $validated = $request->validate([
            'domain' => [
                'required',
                'string',
                'max:255',
                'regex:/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/',
                'unique:mail_domains,domain',
            ],
            'notes' => ['nullable', 'string', 'max:255'],
            'is_default' => ['nullable', 'boolean'],
        ], [
            'domain.regex' => 'Format domain tidak valid (contoh: mail.example.com).',
            'domain.unique' => 'Domain tersebut sudah terdaftar.',
        ]);

        $makeDefault = $request->boolean('is_default') || MailDomain::query()->count() === 0;

        DB::transaction(function () use ($validated, $makeDefault) {
            if ($makeDefault) {
                MailDomain::query()->update(['is_default' => false]);
            }

            MailDomain::query()->create([
                'domain' => $validated['domain'],
                'is_active' => true,
                'is_default' => $makeDefault,
                'notes' => ! empty($validated['notes']) ? trim((string) $validated['notes']) : null,
            ]);
        });

        $route = $request->input('redirect_to') === 'settings'
            ? route('settings.domains')
            : route('admin.domains.index');

        return redirect($route)
            ->with('toast', "Domain {$validated['domain']} berhasil ditambahkan.");
    }

    public function setDefault(MailDomain $mailDomain): RedirectResponse
    {
        DB::transaction(function () use ($mailDomain) {
            MailDomain::query()->update(['is_default' => false]);
            $mailDomain->update([
                'is_default' => true,
                'is_active' => true,
            ]);
        });

        $route = request()->input('redirect_to') === 'settings'
            ? route('settings.domains')
            : route('admin.domains.index');

        return redirect($route)
            ->with('toast', "Domain {$mailDomain->domain} dijadikan default.");
    }

    public function toggleActive(MailDomain $mailDomain): RedirectResponse
    {
        $nextActive = ! $mailDomain->is_active;
        $route = request()->input('redirect_to') === 'settings'
            ? route('settings.domains')
            : route('admin.domains.index');

        if (! $nextActive && $mailDomain->is_default) {
            return redirect($route)
                ->with('error', 'Domain default tidak dapat dinonaktifkan. Pindahkan default ke domain lain terlebih dahulu.');
        }

        $mailDomain->update(['is_active' => $nextActive]);

        return redirect($route)
            ->with('toast', "Domain {$mailDomain->domain} ".($nextActive ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function destroy(MailDomain $mailDomain): RedirectResponse
    {
        $route = request()->input('redirect_to') === 'settings'
            ? route('settings.domains')
            : route('admin.domains.index');

        $usedCount = Address::query()->where('domain', $mailDomain->domain)->count();
        if ($usedCount > 0) {
            return redirect($route)
                ->with('error', "Domain {$mailDomain->domain} masih memiliki {$usedCount} alamat tersimpan. Nonaktifkan saja atau hapus alamatnya terlebih dahulu.");
        }

        $domainName = $mailDomain->domain;
        $wasDefault = $mailDomain->is_default;
        $mailDomain->delete();

        if ($wasDefault) {
            $next = MailDomain::query()->where('is_active', true)->first();
            $next?->update(['is_default' => true]);
        }

        return redirect($route)
            ->with('toast', "Domain {$domainName} telah dihapus.");
    }
}
