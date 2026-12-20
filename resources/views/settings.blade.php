@extends('layouts.app')

@php
  $pageMeta = match ($activeTab) {
      'users' => ['title' => 'Manajemen User', 'sub' => 'Kelola user lokal dan impor akun karyawan dari app.damaijaya.my.id'],
      'domains' => ['title' => 'Domain Email', 'sub' => 'Kelola daftar domain yang dapat dipakai untuk membuat alamat inbox permanen'],
      'resend' => ['title' => 'Resend API', 'sub' => 'Konfigurasi API Key Resend untuk mengirim dan membalas email keluar'],
      default => ['title' => 'SSO & API', 'sub' => 'Konfigurasi Single Sign-On dan sinkronisasi API app.damaijaya.my.id'],
  };
@endphp

@section('title', $pageMeta['title'].' — TempMail')
@section('page_title', $pageMeta['title'])
@section('page_subtitle', $pageMeta['sub'])

@section('sidebar_override')
  <div>
    <div class="sidebar-group-items">
      <a href="{{ route('home') }}" class="sidebar-link" style="font-weight:600;">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
        <span>Kembali ke Aplikasi Utama</span>
      </a>
    </div>
  </div>

  <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border-subtle);">
    <div class="sidebar-group-label" style="color:var(--primary,#ff6600);">Pengaturan</div>
    <div class="sidebar-group-items">
      <a href="{{ route('settings.sso') }}" class="sidebar-link {{ $activeTab === 'sso' ? 'active' : '' }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3z"/><path d="m9 12 2 2 4-4"/></svg>
        <span>SSO &amp; API</span>
        @if ($activeTab === 'sso')
          <span class="sidebar-link-arrow">&rarr;</span>
        @endif
      </a>
      <a href="{{ route('settings.users') }}" class="sidebar-link {{ $activeTab === 'users' ? 'active' : '' }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        <span>Manajemen User</span>
        @if ($activeTab === 'users')
          <span class="sidebar-link-arrow">&rarr;</span>
        @else
          <span class="sidebar-link-badge">{{ $users->count() }}</span>
        @endif
      </a>
      <a href="{{ route('settings.domains') }}" class="sidebar-link {{ $activeTab === 'domains' ? 'active' : '' }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
        <span>Domain Email</span>
        @if ($activeTab === 'domains')
          <span class="sidebar-link-arrow">&rarr;</span>
        @else
          <span class="sidebar-link-badge">{{ $domains->count() }}</span>
        @endif
      </a>
      <a href="{{ route('settings.resend') }}" class="sidebar-link {{ $activeTab === 'resend' ? 'active' : '' }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
        <span>Resend API</span>
        @if ($activeTab === 'resend')
          <span class="sidebar-link-arrow">&rarr;</span>
        @endif
      </a>
      <a href="{{ route('settings.mailtrap') }}" class="sidebar-link {{ $activeTab === 'mailtrap' ? 'active' : '' }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
        <span>Mailtrap API</span>
        @if ($activeTab === 'mailtrap')
          <span class="sidebar-link-arrow">&rarr;</span>
        @endif
      </a>
    </div>
  </div>
@endsection

@push('styles')
<style>
  .tm-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
  }
  .tm-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 16px;
  }
  @media (max-width: 900px) {
    .tm-stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  }
  @media (max-width: 768px) {
    .tm-grid-2 { grid-template-columns: 1fr; }
  }
  .tm-stat-card {
    padding: 16px 18px;
    display: flex;
    flex-direction: column;
    gap: 4px;
  }
  .tm-stat-label {
    font-size: 12px;
    font-weight: 600;
    color: var(--muted-text, #64748b);
  }
  .tm-stat-value {
    font-size: 24px;
    font-weight: 800;
    color: var(--heading, #0f172a);
    letter-spacing: -0.5px;
  }
  .tm-form-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
  }
  .tm-form-group label {
    font-size: 12.5px;
    font-weight: 600;
    color: #334155;
  }
  .tm-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
  }
  .tm-table th {
    background: #f8fafc;
    padding: 11px 14px;
    text-align: left;
    font-size: 12px;
    font-weight: 700;
    color: #475569;
    border-bottom: 1px solid var(--border, #e2e8f0);
  }
  .tm-table td {
    padding: 11px 14px;
    border-bottom: 1px solid var(--border-subtle, #eef2f6);
    vertical-align: middle;
  }
  .tm-badge {
    display: inline-flex;
    align-items: center;
    padding: 2px 9px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 600;
  }
  .tm-badge.is-orange { background: #fff3eb; color: #c2410c; }
  .tm-badge.is-green { background: #ecfdf5; color: #047857; }
  .tm-badge.is-muted { background: #f1f5f9; color: #475569; }
  .tm-mode-switch {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    background: #f1f5f9;
    padding: 4px;
    border-radius: 10px;
  }
  .tm-mode-btn {
    border: 0;
    background: transparent;
    padding: 9px 12px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    color: #475569;
    cursor: pointer;
  }
  .tm-mode-btn.is-active {
    background: #ffffff;
    color: var(--primary, #ff6600);
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
  }
  .tm-erp-list {
    max-height: 190px;
    overflow-y: auto;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: 10px;
    background: #f8fafc;
  }
  .tm-erp-item {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 9px 12px;
    border: 0;
    border-bottom: 1px solid var(--border-subtle, #eef2f6);
    background: transparent;
    text-align: left;
    cursor: pointer;
  }
  .tm-erp-item:hover {
    background: #fff3eb;
  }
  .tm-erp-item:last-child {
    border-bottom: 0;
  }
</style>
@endpush

@section('content')
  @if ($activeTab === 'sso')
    <div class="card" style="padding:20px;">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px;padding-bottom:14px;border-bottom:1px solid var(--border-subtle);">
        <div>
          <h2 style="margin:0;font-size:16px;font-weight:700;">Single Sign-On &amp; API ({{ $ssoSettings['url'] }})</h2>
          <p style="margin:3px 0 0;font-size:12.5px;color:var(--muted-text);">Atur kredensial SSO dan API Key ERP untuk mengambil data user dari {{ $ssoSettings['url'] }}.</p>
        </div>
        <span class="tm-badge {{ ($ssoSettings['enabled'] && $ssoSettings['app_uuid'] !== '') ? 'is-green' : 'is-orange' }}">
          {{ ($ssoSettings['enabled'] && $ssoSettings['app_uuid'] !== '') ? 'SSO Aktif & Siap' : 'Butuh App UUID' }}
        </span>
      </div>

      <form method="POST" action="{{ route('admin.sso.update') }}" style="display:flex;flex-direction:column;gap:14px;">
        @csrf
        <input type="hidden" name="redirect_to" value="settings" />

        <label style="display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:600;">
          <input type="checkbox" name="sso_enabled" value="1" {{ $ssoSettings['enabled'] ? 'checked' : '' }} />
          <span>Tampilkan tombol &ldquo;Masuk dengan SSO Damai Jaya&rdquo; di halaman Login</span>
        </label>

        <div class="tm-grid-2">
          <div class="tm-form-group">
            <label for="sso-url">URL Server SSO &amp; API</label>
            <input type="url" id="sso-url" name="sso_url" class="field-control font-mono" value="{{ old('sso_url', $ssoSettings['url']) }}" required />
          </div>
          <div class="tm-form-group">
            <label for="sso-mode">Mode Autentikasi SSO</label>
            <select id="sso-mode" name="sso_mode" class="field-control js-select2" data-width="100%" data-search="false">
              <option value="token" {{ $ssoSettings['mode'] === 'token' ? 'selected' : '' }}>Custom SSO Token (/auth/sso_request)</option>
              <option value="oidc" {{ $ssoSettings['mode'] === 'oidc' ? 'selected' : '' }}>OAuth2 / OIDC Standard (/oauth/authorize)</option>
            </select>
          </div>
        </div>

        <div class="tm-grid-2">
          <div class="tm-form-group">
            <label for="sso-app-uuid">Client ID / App UUID</label>
            <input type="text" id="sso-app-uuid" name="sso_app_uuid" class="field-control font-mono" value="{{ old('sso_app_uuid', $ssoSettings['app_uuid']) }}" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx" />
          </div>
          <div class="tm-form-group">
            <label for="sso-client-secret">Client Secret {{ $ssoSettings['has_client_secret'] ? '('.$ssoSettings['masked_client_secret'].')' : '(Opsional untuk Token)' }}</label>
            <input type="password" id="sso-client-secret" name="sso_client_secret" class="field-control font-mono" placeholder="{{ $ssoSettings['has_client_secret'] ? 'Kosongkan jika tidak ingin mengubah' : 'sk_...' }}" />
          </div>
        </div>

        <div class="tm-form-group">
          <label for="sso-api-key">API Key ERP (<code>X-API-Key</code> — dipakai di Manajemen User untuk ambil user ERP) {{ $ssoSettings['has_api_key'] ? '('.$ssoSettings['masked_api_key'].')' : '' }}</label>
          <input type="password" id="sso-api-key" name="sso_api_key" class="field-control font-mono" placeholder="{{ $ssoSettings['has_api_key'] ? 'Kosongkan jika tidak ingin mengubah' : 'Masukkan API Key Read Users dari ERP...' }}" />
        </div>

        <div style="padding:12px 14px;border-radius:10px;background:#f8fafc;border:1px solid var(--border);font-size:12px;color:var(--muted-text);display:flex;flex-direction:column;gap:4px;">
          <div><strong>Callback Custom Token:</strong> <code class="font-mono">{{ $ssoSettings['callback_token_url'] }}</code></div>
          <div><strong>Callback OIDC:</strong> <code class="font-mono">{{ $ssoSettings['callback_oidc_url'] }}</code></div>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;padding-top:6px;">
          <div style="display:flex;align-items:center;gap:10px;">
            <button type="button" class="btn-secondary" id="btn-test-sso">Tes Koneksi SSO</button>
            <span id="sso-test-result" style="font-size:12.5px;color:var(--muted-text);"></span>
          </div>
          <button type="submit" class="btn-primary">Simpan Konfigurasi SSO &amp; API</button>
        </div>
      </form>
    </div>

  @elseif ($activeTab === 'users')
    <!-- User Statistics -->
    <div class="tm-stats-grid">
      <div class="card tm-stat-card">
        <span class="tm-stat-label">Total User</span>
        <span class="tm-stat-value">{{ $userStats['total'] }}</span>
      </div>
      <div class="card tm-stat-card">
        <span class="tm-stat-label">User Aktif</span>
        <span class="tm-stat-value" style="color:#047857;">{{ $userStats['active'] }}</span>
      </div>
      <div class="card tm-stat-card">
        <span class="tm-stat-label">Admin</span>
        <span class="tm-stat-value" style="color:var(--primary,#ff6600);">{{ $userStats['admins'] }}</span>
      </div>
      <div class="card tm-stat-card">
        <span class="tm-stat-label">Terhubung SSO</span>
        <span class="tm-stat-value">{{ $userStats['sso'] }}</span>
      </div>
    </div>

    <!-- Users Table Card -->
    <div class="card" style="padding:0;overflow:hidden;">
      <div style="padding:14px 18px;border-bottom:1px solid var(--border-subtle);display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <div>
          <h2 style="margin:0;font-size:15px;font-weight:700;">Daftar User</h2>
          <p style="margin:2px 0 0;font-size:12.5px;color:var(--muted-text);">Tambahkan user secara manual atau ambil data langsung dari ERP.</p>
        </div>
        <button type="button" class="btn-primary" id="btn-open-user-modal">+ Tambah User</button>
      </div>

      <table class="tm-table">
        <thead>
          <tr>
            <th>Nama</th>
            <th>Email</th>
            <th>Alamat</th>
            <th>Total Pesan</th>
            <th>Sumber</th>
            <th>Role</th>
            <th>Status</th>
            <th style="text-align:right;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($users as $u)
            <tr>
              <td style="font-weight:600;">{{ $u->name }}</td>
              <td class="font-mono" style="font-size:12.5px;">{{ $u->email }}</td>
              <td>
                <a href="{{ route('home', ['owner_id' => $u->id]) }}" class="tm-badge is-orange" style="text-decoration:none;" title="Lihat alamat milik {{ $u->name }}">
                  {{ $u->addresses_count ?? 0 }} alamat
                </a>
              </td>
              <td>
                <span class="tm-badge is-muted">{{ $u->messages_count ?? 0 }} pesan</span>
              </td>
              <td>
                <span class="tm-badge {{ $u->sso_provider ? 'is-orange' : 'is-muted' }}">
                  {{ $u->sso_provider ? 'SSO ('.$u->sso_provider.')' : 'Lokal' }}
                </span>
              </td>
              <td>
                <span class="tm-badge {{ $u->isAdmin() ? 'is-orange' : 'is-muted' }}">
                  {{ $u->isAdmin() ? 'Admin' : 'User' }}
                </span>
              </td>
              <td>
                <span class="tm-badge {{ $u->is_active ? 'is-green' : 'is-muted' }}">
                  {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>
              <td style="text-align:right;white-space:nowrap;">
                <form method="POST" action="{{ route('settings.users.update', $u) }}" style="display:inline;">
                  @csrf
                  @method('PATCH')
                  <input type="hidden" name="role" value="{{ $u->isAdmin() ? 'user' : 'admin' }}" />
                  <button type="submit" class="btn-secondary" style="height:30px;padding:0 10px;font-size:12px;">
                    Jadikan {{ $u->isAdmin() ? 'User' : 'Admin' }}
                  </button>
                </form>

                @if ($u->id !== auth()->id())
                  <form method="POST" action="{{ route('settings.users.update', $u) }}" style="display:inline;">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="is_active" value="{{ $u->is_active ? '0' : '1' }}" />
                    <button type="submit" class="btn-secondary" style="height:30px;padding:0 10px;font-size:12px;">
                      {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                    </button>
                  </form>

                  <form method="POST" action="{{ route('settings.users.destroy', $u) }}" data-confirm="Hapus user {{ $u->email }}?" style="display:inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-secondary" style="height:30px;padding:0 10px;font-size:12px;color:#b91c1c;border-color:#fecaca;">Hapus</button>
                  </form>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <!-- Modal Tambah User (Standard modal-backdrop + modal-card) -->
    <div class="modal-backdrop" id="user-modal" role="dialog" aria-modal="true" aria-labelledby="user-modal-title">
      <div class="modal-card" style="max-width:580px;max-height:92vh;display:flex;flex-direction:column;">
        <div class="modal-head">
          <h3 id="user-modal-title" style="margin:0;font-size:16px;font-weight:700;">Tambah User</h3>
          <button type="button" class="btn-secondary" id="btn-close-user-modal" style="height:30px;padding:0 10px;font-size:12px;">Tutup</button>
        </div>

        <div class="modal-body" style="padding:18px 20px;overflow-y:auto;display:flex;flex-direction:column;gap:14px;">
          <div class="tm-mode-switch">
            <button type="button" class="tm-mode-btn is-active" id="mode-manual-btn">Buat Manual</button>
            <button type="button" class="tm-mode-btn" id="mode-erp-btn">Ambil dari ERP</button>
          </div>

          <!-- ERP Picker Panel (shown when mode = ERP) -->
          <div id="erp-picker-panel" style="display:none;flex-direction:column;gap:10px;padding:12px;border-radius:10px;background:#f8fafc;border:1px solid var(--border);">
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
              <input type="text" id="erp-search" placeholder="Cari nama / email di ERP..." class="field-control" style="flex:1 1 180px;height:34px;" />
              <button type="button" class="btn-primary" id="btn-fetch-erp" style="height:34px;padding:0 14px;font-size:12.5px;">Ambil Data ERP</button>
            </div>
            <div id="erp-status" style="font-size:12px;color:var(--muted-text);">
              @if (! $ssoSettings['has_api_key'])
                API Key ERP belum diset. Atur di menu <a href="{{ route('settings.sso') }}" style="color:var(--primary,#ff6600);font-weight:600;">SSO &amp; API</a> terlebih dahulu.
              @else
                Klik <strong>Ambil Data ERP</strong> lalu pilih user untuk mengisi form di bawah.
              @endif
            </div>
            <div class="tm-erp-list" id="erp-list" style="display:none;"></div>
          </div>

          <!-- User Form (always shown so admin can customize password / role / info) -->
          <form method="POST" action="{{ route('settings.users.store') }}" id="modal-user-form" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <input type="hidden" name="source" id="modal-user-source" value="manual" />
            <input type="hidden" name="sso_id" id="modal-user-sso-id" value="" />

            <div class="tm-form-group">
              <label for="modal-user-name">Nama Lengkap</label>
              <input type="text" id="modal-user-name" name="name" value="{{ old('name') }}" class="field-control" placeholder="Nama lengkap" required />
            </div>

            <div class="tm-form-group">
              <label for="modal-user-email">Email</label>
              <input type="email" id="modal-user-email" name="email" value="{{ old('email') }}" class="field-control font-mono" placeholder="nama@damaijaya.my.id" required />
            </div>

            <div class="tm-grid-2">
              <div class="tm-form-group">
                <label for="modal-user-password">Password Default</label>
                <input type="text" id="modal-user-password" name="password" class="field-control font-mono" placeholder="Minimal 6 karakter" required />
              </div>
              <div class="tm-form-group">
                <label for="modal-user-role">Role</label>
                <select id="modal-user-role" name="role" class="field-control js-select2" data-width="100%" data-search="false">
                  <option value="user">User</option>
                  <option value="admin">Admin</option>
                </select>
              </div>
            </div>

            <div class="modal-foot" style="margin:6px -20px -18px -20px;">
              <button type="button" class="btn-secondary" id="btn-cancel-user-modal">Batal</button>
              <button type="submit" class="btn-primary">Simpan User</button>
            </div>
          </form>
        </div>
      </div>
    </div>

  @elseif ($activeTab === 'domains')
    <div class="card" style="padding:18px 20px;margin-bottom:16px;">
      <h2 style="margin:0 0 6px;font-size:15px;font-weight:700;">Tambah Domain Baru</h2>
      <p style="margin:0 0 12px;font-size:12.5px;color:var(--muted-text);">
        Pastikan zone domain di Cloudflare mengaktifkan <strong>Email Routing (Catch-All)</strong> ke Worker <code>tempmail-ingest</code>.
      </p>
      <form method="POST" action="{{ route('admin.domains.store') }}" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        @csrf
        <input type="hidden" name="redirect_to" value="settings" />
        <input type="text" name="domain" value="{{ old('domain') }}" placeholder="mail.domainanda.com" class="field-control font-mono" style="flex:1 1 240px;" required />
        <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Catatan (opsional)" class="field-control" style="flex:1 1 200px;" />
        <label style="display:inline-flex;align-items:center;gap:6px;font-size:13px;">
          <input type="checkbox" name="is_default" value="1" />
          <span>Jadikan Default</span>
        </label>
        <button type="submit" class="btn-primary">Tambah Domain</button>
      </form>
      <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--border-subtle,#eef2f6);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
        <span style="font-size:12.5px;color:var(--muted-text);">Hanya domain yang terdaftar &amp; <strong>verified</strong> di Resend yang dapat mengirim email.</span>
        <form method="POST" action="{{ route('settings.resend.sync-domains') }}" style="margin:0;">
          @csrf
          <input type="hidden" name="redirect_to" value="domains" />
          <button type="submit" class="btn-secondary" style="height:34px;padding:0 14px;font-size:12.5px;">Sinkronkan Domain dari Resend</button>
        </form>
      </div>
    </div>

    <div class="card" style="padding:0;overflow:hidden;">
      <table class="tm-table">
        <thead>
          <tr>
            <th>Domain</th>
            <th>Status</th>
            <th>Status Kirim (Resend)</th>
            <th>Alamat</th>
            <th>Catatan</th>
            <th style="text-align:right;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($domains as $d)
            <tr>
              <td class="font-mono" style="font-weight:600;">
                {{ $d->domain }}
                @if ($d->is_default)
                  <span class="tm-badge is-orange" style="margin-left:6px;">Default</span>
                @endif
              </td>
              <td>
                <span class="tm-badge {{ $d->is_active ? 'is-green' : 'is-muted' }}">
                  {{ $d->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>
              <td>
                @if ($d->canSendViaResend())
                  <span class="tm-badge is-green">Verified (Bisa Kirim)</span>
                @elseif ($d->isRegisteredInResend())
                  <span class="tm-badge is-orange">{{ ucfirst((string) $d->resend_status) }} (Belum Verified)</span>
                @else
                  <span class="tm-badge is-muted">Tidak di Resend (Disabled)</span>
                @endif
              </td>
              <td>{{ $d->addresses_count ?? 0 }}</td>
              <td style="color:var(--muted-text);">{{ $d->notes ?: '-' }}</td>
              <td style="text-align:right;white-space:nowrap;">
                @if (! $d->is_default)
                  <form method="POST" action="{{ route('admin.domains.default', $d) }}" style="display:inline;">
                    @csrf
                    <input type="hidden" name="redirect_to" value="settings" />
                    <button type="submit" class="btn-secondary" style="height:30px;padding:0 10px;font-size:12px;">Set Default</button>
                  </form>
                @endif

                <form method="POST" action="{{ route('admin.domains.toggle', $d) }}" style="display:inline;">
                  @csrf
                  <input type="hidden" name="redirect_to" value="settings" />
                  <button type="submit" class="btn-secondary" style="height:30px;padding:0 10px;font-size:12px;">
                    {{ $d->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                  </button>
                </form>

                @if (($d->addresses_count ?? 0) === 0)
                  <form method="POST" action="{{ route('admin.domains.destroy', $d) }}" data-confirm="Hapus domain {{ $d->domain }}?" style="display:inline;">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="redirect_to" value="settings" />
                    <button type="submit" class="btn-secondary" style="height:30px;padding:0 10px;font-size:12px;color:#b91c1c;border-color:#fecaca;">Hapus</button>
                  </form>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" style="padding:24px;text-align:center;color:var(--muted-text);">Belum ada domain terdaftar.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  @elseif ($activeTab === 'resend')
    <div class="panel-card" style="padding:22px;max-width:760px;">
      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:18px;">
        <div>
          <h2 style="margin:0;font-size:16px;font-weight:700;color:var(--heading);">Konfigurasi Resend API</h2>
          <p style="margin:4px 0 0;font-size:12.5px;color:var(--muted-text);">Digunakan untuk mengirim email baru dan membalas email masuk dari alamat domain yang terverifikasi di Resend.</p>
        </div>
        <span class="status-pill {{ $resendSettings['enabled'] && $resendSettings['has_api_key'] ? 'is-ok' : '' }}" style="font-size:12px;font-weight:600;padding:4px 10px;border-radius:999px;background:{{ $resendSettings['enabled'] && $resendSettings['has_api_key'] ? '#dcfce7;color:#166534' : '#f1f5f9;color:#475569' }};">
          {{ $resendSettings['enabled'] && $resendSettings['has_api_key'] ? 'Aktif' : 'Belum Aktif' }}
        </span>
      </div>

      <form method="POST" action="{{ route('settings.resend.update') }}" style="display:flex;flex-direction:column;gap:16px;">
        @csrf

        <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:13.5px;font-weight:600;color:#1e293b;">
          <input type="checkbox" name="enabled" value="1" {{ $resendSettings['enabled'] ? 'checked' : '' }} style="width:16px;height:16px;" />
          <span>Aktifkan pengiriman email melalui Resend</span>
        </label>

        <div class="tm-form-group">
          <label for="resend-api-key">Resend API Key</label>
          <input
            type="password"
            id="resend-api-key"
            name="api_key"
            class="field-control font-mono"
            placeholder="{{ $resendSettings['has_api_key'] ? 'Tersimpan: '.$resendSettings['masked_api_key'].' (kosongkan jika tidak diubah)' : 're_xxxxxxxxxxxxxxxxxxxxxxxxx' }}"
            autocomplete="new-password"
          />
          @if ($resendSettings['has_api_key'])
            <label style="display:flex;align-items:center;gap:6px;font-weight:500;font-size:12px;color:#64748b;margin-top:2px;">
              <input type="checkbox" name="clear_api_key" value="1" />
              <span>Hapus API Key yang tersimpan</span>
            </label>
          @endif
        </div>

        <div class="tm-form-group">
          <label for="resend-from-name">Nama Pengirim Default (Opsional)</label>
          <input
            type="text"
            id="resend-from-name"
            name="default_from_name"
            value="{{ old('default_from_name', $resendSettings['default_from_name']) }}"
            class="field-control"
            placeholder="Contoh: Mail Damai Jaya"
          />
          <span style="font-size:12px;color:var(--muted-text);">Jika dikosongkan, akan menggunakan label alamat email aktif (jika ada).</span>
        </div>

        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding-top:6px;">
          <button type="submit" class="btn-primary" style="height:38px;padding:0 18px;font-size:13px;">Simpan Pengaturan</button>
          <button type="button" class="btn-secondary" id="btn-test-resend" style="height:38px;padding:0 16px;font-size:13px;">Test Koneksi Resend</button>
          <span id="resend-test-result" style="font-size:12.5px;"></span>
        </div>
      </form>

      <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--border-subtle,#eef2f6);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
        <span style="font-size:12.5px;color:var(--muted-text);">Sinkronkan daftar domain dari akun Resend ke tabel <strong>Domain Email</strong> aplikasi. Hanya domain <strong>verified</strong> di Resend yang boleh mengirim email.</span>
        <form method="POST" action="{{ route('settings.resend.sync-domains') }}" style="margin:0;">
          @csrf
          <input type="hidden" name="redirect_to" value="resend" />
          <button type="submit" class="btn-secondary" style="height:36px;padding:0 14px;font-size:12.5px;">Sinkronkan Domain dari Resend</button>
        </form>
      </div>

      <div style="margin-top:16px;padding:14px 16px;border-radius:10px;background:#f8fafc;border:1px solid var(--border);font-size:12.5px;color:#475569;line-height:1.6;">
        <div style="font-weight:700;color:#0f172a;margin-bottom:4px;">Catatan Verifikasi Domain</div>
        <ul style="margin:0;padding-left:18px;">
          <li>Pastikan domain Anda sudah diverifikasi di dashboard <a href="https://resend.com/domains" target="_blank" rel="noopener" style="color:var(--primary,#ff6600);font-weight:600;">Resend Domains</a>.</li>
          <li>DNS record SPF/DKIM dari Resend tidak bentrok dengan MX Cloudflare Email Routing untuk menerima email.</li>
          <li>Fallback otomatis: jika API Key di sini kosong, aplikasi akan membaca <code>RESEND_API_KEY</code> dari file <code>.env</code>.</li>
        </ul>
      </div>
    </div>
  @elseif ($activeTab === 'mailtrap')
    <div class="panel-card" style="padding:22px;max-width:760px;">
      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:18px;">
        <div>
          <h2 style="margin:0;font-size:16px;font-weight:700;color:var(--heading);">Konfigurasi Mailtrap API</h2>
          <p style="margin:4px 0 0;font-size:12.5px;color:var(--muted-text);">Provider pengiriman email alternatif. Bila diaktifkan, email keluar dikirim via Mailtrap menggantikan Resend.</p>
        </div>
        <span class="status-pill {{ $mailtrapSettings['enabled'] && $mailtrapSettings['has_api_key'] ? 'is-ok' : '' }}" style="font-size:12px;font-weight:600;padding:4px 10px;border-radius:999px;background:{{ $mailtrapSettings['enabled'] && $mailtrapSettings['has_api_key'] ? '#dcfce7;color:#166534' : '#f1f5f9;color:#475569' }};">
          {{ $mailtrapSettings['enabled'] && $mailtrapSettings['has_api_key'] ? 'Aktif' : 'Belum Aktif' }}
        </span>
      </div>

      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:20px;">
        <div style="padding:14px 16px;border-radius:10px;background:#f8fafc;border:1px solid var(--border-subtle,#eef2f6);">
          <div style="font-size:11.5px;color:#64748b;text-transform:uppercase;letter-spacing:0.04em;font-weight:600;">Terkirim via Mailtrap</div>
          <div style="font-size:22px;font-weight:700;color:#0f172a;margin-top:2px;">{{ $providerUsage['sent_mailtrap'] }}</div>
          <div style="font-size:11.5px;color:#64748b;">{{ $providerUsage['mailtrap_monthly'] }} dalam 30 hari terakhir</div>
        </div>
        <div style="padding:14px 16px;border-radius:10px;background:#f8fafc;border:1px solid var(--border-subtle,#eef2f6);">
          <div style="font-size:11.5px;color:#64748b;text-transform:uppercase;letter-spacing:0.04em;font-weight:600;">Terkirim via Resend</div>
          <div style="font-size:22px;font-weight:700;color:#0f172a;margin-top:2px;">{{ $providerUsage['sent_resend'] }}</div>
          <div style="font-size:11.5px;color:#64748b;">{{ $providerUsage['resend_monthly'] }} dalam 30 hari terakhir</div>
        </div>
        <div style="padding:14px 16px;border-radius:10px;background:#f8fafc;border:1px solid var(--border-subtle,#eef2f6);">
          <div style="font-size:11.5px;color:#64748b;text-transform:uppercase;letter-spacing:0.04em;font-weight:600;">Gagal Mailtrap</div>
          <div style="font-size:22px;font-weight:700;color:{{ $providerUsage['failed_mailtrap'] > 0 ? '#b91c1c' : '#0f172a' }};margin-top:2px;">{{ $providerUsage['failed_mailtrap'] }}</div>
        </div>
        <div style="padding:14px 16px;border-radius:10px;background:#f8fafc;border:1px solid var(--border-subtle,#eef2f6);">
          <div style="font-size:11.5px;color:#64748b;text-transform:uppercase;letter-spacing:0.04em;font-weight:600;">Gagal Resend</div>
          <div style="font-size:22px;font-weight:700;color:{{ $providerUsage['failed_resend'] > 0 ? '#b91c1c' : '#0f172a' }};margin-top:2px;">{{ $providerUsage['failed_resend'] }}</div>
        </div>
      </div>

      <form method="POST" action="{{ route('settings.mailtrap.update') }}" style="display:flex;flex-direction:column;gap:16px;">
        @csrf

        <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:13.5px;font-weight:600;color:#1e293b;">
          <input type="checkbox" name="enabled" value="1" {{ $mailtrapSettings['enabled'] ? 'checked' : '' }} style="width:16px;height:16px;" />
          <span>Aktifkan pengiriman email melalui Mailtrap (prioritas atas Resend)</span>
        </label>

        <div class="tm-form-group">
          <label for="mailtrap-api-key">Mailtrap API Key</label>
          <input
            type="password"
            id="mailtrap-api-key"
            name="api_key"
            class="field-control font-mono"
            placeholder="{{ $mailtrapSettings['has_api_key'] ? 'Tersimpan: '.$mailtrapSettings['masked_api_key'].' (kosongkan jika tidak diubah)' : 'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx' }}"
            autocomplete="new-password"
          />
          @if ($mailtrapSettings['has_api_key'])
            <label style="display:flex;align-items:center;gap:6px;font-weight:500;font-size:12px;color:#64748b;margin-top:2px;">
              <input type="checkbox" name="clear_api_key" value="1" />
              <span>Hapus API Key yang tersimpan</span>
            </label>
          @endif
        </div>

        <div class="tm-form-group">
          <label for="mailtrap-inbox-id">Inbox ID (Opsional)</label>
          <input
            type="text"
            id="mailtrap-inbox-id"
            name="inbox_id"
            value="{{ old('inbox_id', $mailtrapSettings['inbox_id']) }}"
            class="field-control font-mono"
            placeholder="123456"
          />
          <span style="font-size:12px;color:var(--muted-text);">ID inbox tujuan untuk arsip email keluar di Mailtrap.</span>
        </div>

        <div class="tm-form-group">
          <label for="mailtrap-from-name">Nama Pengirim Default (Opsional)</label>
          <input
            type="text"
            id="mailtrap-from-name"
            name="default_from_name"
            value="{{ old('default_from_name', $mailtrapSettings['default_from_name']) }}"
            class="field-control"
            placeholder="Contoh: Mail Damai Jaya"
          />
          <span style="font-size:12px;color:var(--muted-text);">Jika dikosongkan, akan menggunakan label alamat email aktif (jika ada).</span>
        </div>

        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding-top:6px;">
          <button type="submit" class="btn-primary" style="height:38px;padding:0 18px;font-size:13px;">Simpan Pengaturan</button>
          <button type="button" class="btn-secondary" id="btn-test-mailtrap" style="height:38px;padding:0 16px;font-size:13px;">Test Koneksi Mailtrap</button>
          <span id="mailtrap-test-result" style="font-size:12.5px;"></span>
        </div>
      </form>

      <div style="margin-top:16px;padding:14px 16px;border-radius:10px;background:#f8fafc;border:1px solid var(--border);font-size:12.5px;color:#475569;line-height:1.6;">
        <div style="font-weight:700;color:#0f172a;margin-bottom:4px;">Catatan Mailtrap</div>
        <ul style="margin:0;padding-left:18px;">
          <li>Ambil API Key dari dashboard <a href="https://mailtrap.io/" target="_blank" rel="noopener" style="color:var(--primary,#ff6600);font-weight:600;">Mailtrap</a> (Settings → API Keys).</li>
          <li>Domain pengirim tetap harus terverifikasi. Gunakan menu <strong>Domain Email</strong> untuk sinkronisasi Resend; Mailtrap memakai domain yang sudah terdaftar di aplikasi.</li>
          <li>Fallback otomatis: jika API Key di sini kosong, aplikasi akan membaca <code>MAILTRAP_API_KEY</code> dari file <code>.env</code>.</li>
          <li>Monitoring penggunaan: kartu di atas menghitung email keluar per provider dari tabel <code>messages</code>.</li>
        </ul>
      </div>
    </div>
  @endif
@endsection

@push('scripts')
<script>
  (function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    // Test Mailtrap Connection
    const testMailtrapBtn = document.getElementById('btn-test-mailtrap');
    const testMailtrapRes = document.getElementById('mailtrap-test-result');
    testMailtrapBtn?.addEventListener('click', async () => {
      testMailtrapBtn.disabled = true;
      if (testMailtrapRes) { testMailtrapRes.style.color = 'var(--muted-text)'; testMailtrapRes.textContent = 'Menguji koneksi Mailtrap...'; }
      try {
        const keyInput = document.getElementById('mailtrap-api-key');
        const res = await fetch('{{ route('settings.mailtrap.test') }}', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
          body: JSON.stringify({ api_key: keyInput?.value || '' }),
        });
        const data = await res.json();
        if (testMailtrapRes) {
          testMailtrapRes.style.color = data.ok ? '#15803d' : '#b91c1c';
          testMailtrapRes.textContent = data.message || (data.ok ? 'Koneksi berhasil.' : 'Koneksi gagal.');
        }
      } catch (err) {
        if (testMailtrapRes) {
          testMailtrapRes.style.color = '#b91c1c';
          testMailtrapRes.textContent = 'Gagal menghubungi server aplikasi.';
        }
      } finally {
        testMailtrapBtn.disabled = false;
      }
    });

    // Test Resend Connection
    const testResendBtn = document.getElementById('btn-test-resend');
    const testResendRes = document.getElementById('resend-test-result');
    testResendBtn?.addEventListener('click', async () => {
      testResendBtn.disabled = true;
      if (testResendRes) { testResendRes.style.color = 'var(--muted-text)'; testResendRes.textContent = 'Menguji koneksi Resend...'; }
      try {
        const keyInput = document.getElementById('resend-api-key');
        const res = await fetch('{{ route('settings.resend.test') }}', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
          body: JSON.stringify({ api_key: keyInput?.value || '' }),
        });
        const data = await res.json();
        if (testResendRes) {
          testResendRes.style.color = data.ok ? '#15803d' : '#b91c1c';
          testResendRes.textContent = data.message || (data.ok ? 'Koneksi berhasil.' : 'Koneksi gagal.');
        }
      } catch (err) {
        if (testResendRes) {
          testResendRes.style.color = '#b91c1c';
          testResendRes.textContent = 'Gagal menghubungi server aplikasi.';
        }
      } finally {
        testResendBtn.disabled = false;
      }
    });

    // Test SSO Connection
    const testBtn = document.getElementById('btn-test-sso');
    const testRes = document.getElementById('sso-test-result');
    testBtn?.addEventListener('click', async () => {
      testBtn.disabled = true;
      if (testRes) { testRes.style.color = 'var(--muted-text)'; testRes.textContent = 'Menguji koneksi...'; }
      try {
        const res = await fetch(@json(route('admin.sso.test')), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
          body: JSON.stringify({ sso_url: document.getElementById('sso-url')?.value || '' })
        });
        const data = await res.json().catch(() => ({}));
        if (testRes) {
          testRes.style.color = (res.ok && data.ok) ? '#047857' : '#b91c1c';
          testRes.textContent = data.message || 'Selesai.';
        }
      } catch (e) {
        if (testRes) { testRes.style.color = '#b91c1c'; testRes.textContent = e.message; }
      } finally {
        testBtn.disabled = false;
      }
    });

    // User Modal + ERP Picker
    const modal = document.getElementById('user-modal');
    const openBtn = document.getElementById('btn-open-user-modal');
    const closeBtn = document.getElementById('btn-close-user-modal');
    const cancelBtn = document.getElementById('btn-cancel-user-modal');
    const modeManualBtn = document.getElementById('mode-manual-btn');
    const modeErpBtn = document.getElementById('mode-erp-btn');
    const erpPanel = document.getElementById('erp-picker-panel');
    const sourceInput = document.getElementById('modal-user-source');
    const ssoIdInput = document.getElementById('modal-user-sso-id');
    const nameInput = document.getElementById('modal-user-name');
    const emailInput = document.getElementById('modal-user-email');
    const passInput = document.getElementById('modal-user-password');
    const roleSelect = document.getElementById('modal-user-role');

    function closeModal() {
      modal?.classList.remove('open');
    }

    openBtn?.addEventListener('click', () => {
      modal?.classList.add('open');
    });
    closeBtn?.addEventListener('click', closeModal);
    cancelBtn?.addEventListener('click', closeModal);
    modal?.addEventListener('click', (e) => {
      if (e.target === modal) closeModal();
    });

    modeManualBtn?.addEventListener('click', () => {
      modeManualBtn.classList.add('is-active');
      modeErpBtn?.classList.remove('is-active');
      if (erpPanel) erpPanel.style.display = 'none';
      if (sourceInput) sourceInput.value = 'manual';
      if (ssoIdInput) ssoIdInput.value = '';
    });

    modeErpBtn?.addEventListener('click', () => {
      modeErpBtn.classList.add('is-active');
      modeManualBtn?.classList.remove('is-active');
      if (erpPanel) erpPanel.style.display = 'flex';
      if (sourceInput) sourceInput.value = 'erp';
    });

    const fetchBtn = document.getElementById('btn-fetch-erp');
    const statusEl = document.getElementById('erp-status');
    const listEl = document.getElementById('erp-list');
    let erpRows = [];

    fetchBtn?.addEventListener('click', async () => {
      fetchBtn.disabled = true;
      if (statusEl) { statusEl.style.color = 'var(--muted-text)'; statusEl.textContent = 'Mengambil data user dari ERP...'; }
      try {
        const res = await fetch(@json(route('settings.users.erp')), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
          body: JSON.stringify({
            search: document.getElementById('erp-search')?.value || ''
          })
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.ok) {
          if (statusEl) { statusEl.style.color = '#b91c1c'; statusEl.textContent = data.message || `HTTP ${res.status}`; }
          if (listEl) listEl.style.display = 'none';
          return;
        }
        erpRows = data.users || [];
        if (statusEl) {
          statusEl.style.color = '#047857';
          statusEl.textContent = erpRows.length
            ? `Ditemukan ${erpRows.length} user. Klik salah satu untuk mengisi form di bawah:`
            : 'Tidak ada user ERP yang cocok.';
        }
        if (listEl) {
          listEl.innerHTML = erpRows.map((u, idx) => `
            <button type="button" class="tm-erp-item" data-idx="${idx}">
              <div>
                <div style="font-weight:600;font-size:13px;color:#0f172a;">${u.name}</div>
                <div class="font-mono" style="font-size:11.5px;color:#64748b;">${u.email}</div>
              </div>
              <span class="tm-badge ${u.already_registered ? 'is-muted' : 'is-green'}">${u.already_registered ? 'Sudah Ada' : 'Pilih'}</span>
            </button>
          `).join('');
          listEl.style.display = erpRows.length ? 'block' : 'none';

          listEl.querySelectorAll('.tm-erp-item').forEach((btn) => {
            btn.addEventListener('click', () => {
              const u = erpRows[Number(btn.getAttribute('data-idx'))];
              if (!u) return;
              if (sourceInput) sourceInput.value = 'erp';
              if (ssoIdInput) ssoIdInput.value = u.erp_id || '';
              if (nameInput) nameInput.value = u.name || '';
              if (emailInput) emailInput.value = u.email || '';
              if (roleSelect) {
                roleSelect.value = u.role || 'user';
                if (window.jQuery) window.jQuery(roleSelect).trigger('change');
              }
              if (passInput && !passInput.value) {
                passInput.value = 'TempMail' + Math.random().toString(36).slice(2, 8) + '!';
              }
              if (statusEl) {
                statusEl.style.color = '#c2410c';
                statusEl.textContent = `Data ${u.name} (${u.email}) diisikan ke form. Silakan ubah password/role jika perlu lalu klik Simpan User.`;
              }
            });
          });
        }
      } catch (e) {
        if (statusEl) { statusEl.style.color = '#b91c1c'; statusEl.textContent = e.message; }
      } finally {
        fetchBtn.disabled = false;
      }
    });
  })();
</script>
@endpush
