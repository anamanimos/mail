<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>@yield('title', 'Mail Damai Jaya — Inbox Permanen')</title>
  <link rel="icon" type="image/png" href="{{ asset('assets/img/icon.png') }}" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Schibsted+Grotesk:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="{{ asset('assets/css/theme.css') }}?v={{ filemtime(public_path('assets/css/theme.css')) }}" />
  <style>
    .app-shell.is-sidebar-collapsed .app-sidebar {
      display: none !important;
    }
    .app-shell.is-sidebar-collapsed .app-workspace {
      width: 100% !important;
      max-width: 100% !important;
      margin-left: 0 !important;
    }
    .btn-sidebar-toggle {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 36px;
      height: 36px;
      border-radius: 9px;
      border: 1px solid var(--border-subtle, #e2e8f0);
      background: #fff;
      color: #334155;
      cursor: pointer;
      flex-shrink: 0;
      transition: background 0.12s ease, border-color 0.12s ease;
    }
    .btn-sidebar-toggle:hover {
      background: #f8fafc;
      border-color: #cbd5e1;
    }
  </style>
  @stack('styles')
</head>
<body>
  @php
    $user = auth()->user();
    $userName = $user?->name ?? 'User';
    $userEmail = $user?->email ?? '';
    $userInitial = mb_strtoupper(mb_substr(trim((string) $userName), 0, 1) ?: 'U');
    $activeNav = $activeNav ?? 'home';
  @endphp

  <div class="app-shell" id="app-shell">
    <aside class="app-sidebar" aria-label="Sidebar TempMail">
      <div style="padding:0 14px 12px;border-bottom:1px solid var(--border-subtle,#eef2f6);margin-bottom:8px;display:flex;flex-direction:column;gap:6px;">
        <a href="{{ route('home') }}" style="display:flex;align-items:center;justify-content:flex-start;text-decoration:none;border:0;background:transparent;padding:0;">
          <img src="{{ asset('assets/img/logo.jpg') }}" alt="Mail Damai Jaya" style="width:100%;max-width:196px;max-height:54px;height:auto;object-fit:contain;display:block;" />
        </a>
      </div>

      <nav class="sidebar-nav">
        @hasSection('sidebar_override')
          @yield('sidebar_override')
        @else
          @auth
            @php
              $swAddrQuery = \App\Models\Address::query()->with('user:id,name')->withCount('messages');
              if (! $user?->isAdmin()) {
                  $swAddrQuery->where('user_id', $user?->id);
              }
              $swAddresses = $swAddrQuery->orderByDesc('id')->get();
              $swCurrentId = (int) (request('address_id') ?: ($activeAddress->id ?? 0));
              $swCurrent = $swCurrentId > 0 ? $swAddresses->firstWhere('id', $swCurrentId) : null;
              $swDomains = \App\Models\MailDomain::activeDomains();
              $swDefaultDomain = \App\Models\MailDomain::defaultDomainName();
            @endphp
            <div>
              <div class="sidebar-group-label">Email Tersimpan</div>
              <div class="sidebar-group-items">
                <button
                  type="button"
                  id="btn-open-addr-switcher"
                  class="sidebar-link {{ $activeNav === 'home' || $activeNav === 'sent' || $activeNav === 'draft' ? 'active' : '' }}"
                  style="width:100%;cursor:pointer;text-align:left;background:#ffffff;border:1px solid var(--border,#e2e8f0);border-radius:9px;padding:9px 10px;box-shadow:0 1px 2px rgba(15,23,42,0.05);appearance:none;"
                  aria-haspopup="dialog"
                >
                  <span style="min-width:0;display:flex;align-items:center;gap:8px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:#94a3b8;flex-shrink:0;"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                    <span style="min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-family:var(--font-mono,monospace);font-size:12.5px;color:#0f172a;">
                      {{ $swCurrent ? $swCurrent->full_address : 'Pilih alamat email' }}
                    </span>
                  </span>
                  <span style="display:inline-flex;align-items:center;gap:6px;flex-shrink:0;margin-left:auto;">
                    <span class="sidebar-link-badge">{{ $swAddresses->count() }}</span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="color:#94a3b8;"><polyline points="6 9 12 15 18 9"/></svg>
                  </span>
                </button>
                <button
                  type="button"
                  id="btn-open-addr-create"
                  class="sidebar-link"
                  style="width:100%;cursor:pointer;text-align:left;background:none;border:0;"
                >
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                  <span>Buat Email Baru</span>
                </button>
              </div>
            </div>
          @endauth

          <div>
            <div class="sidebar-group-label">Inbox</div>
            <div class="sidebar-group-items">
              <a href="{{ route('home') }}" class="sidebar-link {{ $activeNav === 'home' ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                <span>Kotak Masuk</span>
                @if ($activeNav === 'home')
                  <span class="sidebar-link-arrow">&rarr;</span>
                @endif
              </a>
              <a href="{{ route('home', array_filter(['folder' => 'sent', 'address_id' => request('address_id')])) }}" class="sidebar-link {{ $activeNav === 'sent' ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                <span>Terkirim</span>
                @if ($activeNav === 'sent')
                  <span class="sidebar-link-arrow">&rarr;</span>
                @endif
              </a>
              <a href="{{ route('home', array_filter(['folder' => 'draft', 'address_id' => request('address_id')])) }}" class="sidebar-link {{ $activeNav === 'draft' ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                <span>Draft</span>
                @if ($activeNav === 'draft')
                  <span class="sidebar-link-arrow">&rarr;</span>
                @endif
              </a>
              <a href="{{ route('contacts.index') }}" class="sidebar-link {{ $activeNav === 'contacts' ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>Database Email</span>
                @if ($activeNav === 'contacts')
                  <span class="sidebar-link-arrow">&rarr;</span>
                @endif
              </a>
              <a href="{{ route('templates.index') }}" class="sidebar-link {{ $activeNav === 'templates' ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                <span>Template Email</span>
                @if ($activeNav === 'templates')
                  <span class="sidebar-link-arrow">&rarr;</span>
                @endif
              </a>
            </div>
          </div>

          @yield('sidebar_extra')
        @endif
      </nav>
    </aside>

    <div class="app-workspace">
      <header class="desktop-topbar">
        <div class="topbar-left" style="display:flex;align-items:center;gap:12px;">
          <button type="button" class="btn-sidebar-toggle" id="btn-toggle-sidebar" title="Tampilkan / Sembunyikan Sidebar" aria-label="Toggle Sidebar">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="9" y1="3" x2="9" y2="21"/></svg>
          </button>
          <div>
            <h1 style="margin:0;font-size:17px;font-weight:700;color:var(--heading,#0f172a);">@yield('page_title', 'Inbox Permanen')</h1>
            <p style="margin:2px 0 0;font-size:12.5px;color:var(--muted-text,#64748b);">@yield('page_subtitle', 'Ketik alamat custom untuk membuat atau membuka ulang inbox')</p>
          </div>
        </div>

        <div class="topbar-right">
          <div class="topbar-user-wrap" id="topbar-user">
            <button type="button" class="topbar-user-btn" id="btn-user-menu" aria-haspopup="menu" aria-expanded="false">
              <span class="topbar-user-avatar">{{ $userInitial }}</span>
              <span class="topbar-user-meta">
                <span class="topbar-user-name">{{ $userName }}</span>
                <span class="topbar-user-role">{{ $user?->isAdmin() ? 'Admin' : 'User' }}</span>
              </span>
            </button>

            <div class="topbar-user-popover" id="user-menu-popover" role="menu" style="width:255px;">
              <div class="topbar-user-header">
                <span class="topbar-user-avatar" style="flex-shrink:0;">{{ $userInitial }}</span>
                <div style="min-width:0;flex:1;">
                  <div style="font-weight:600;font-size:13px;color:var(--heading,#0f172a);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $userName }}</div>
                  <div style="font-size:11.5px;color:var(--muted-text,#64748b);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $userEmail }}</div>
                </div>
              </div>
              @if ($user?->isAdmin())
                <div class="topbar-user-divider"></div>
                <a href="{{ route('settings.index') }}" class="topbar-user-item" role="menuitem">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                  <span>Pengaturan</span>
                </a>
              @endif
              <div class="topbar-user-divider"></div>
              <form method="POST" action="{{ route('logout') }}" id="logout-form" style="margin:0;">
                @csrf
                <button type="submit" class="topbar-user-item is-danger" role="menuitem">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                  <span>Keluar</span>
                </button>
              </form>
            </div>
          </div>
        </div>
      </header>

      <main class="app-main">
        <div class="page-container">
        @if (session('toast'))
          <div class="api-notice is-ok" role="status" style="margin-bottom:14px;">
            <div class="api-notice-left"><span>{{ session('toast') }}</span></div>
          </div>
        @endif
        @if (session('error'))
          <div class="api-notice is-error" role="alert" style="margin-bottom:14px;">
            <div class="api-notice-left"><span>{{ session('error') }}</span></div>
          </div>
        @endif
        @if ($errors->any())
          <div class="api-notice is-error" role="alert" style="margin-bottom:14px;">
            <div class="api-notice-left"><span>{{ $errors->first() }}</span></div>
          </div>
        @endif

        @yield('content')
        </div>
      </main>
    </div>
  </div>

  @auth
    <!-- Modal Pilih Alamat Tersimpan -->
    <div class="modal-backdrop" id="addr-switcher-modal" role="dialog" aria-modal="true" aria-labelledby="addr-switcher-title">
      <div class="modal-card" style="max-width:480px;width:100%;max-height:85vh;display:flex;flex-direction:column;">
        <div class="modal-head">
          <h3 id="addr-switcher-title" style="margin:0;font-size:15.5px;font-weight:700;">Alamat Tersimpan ({{ $swAddresses->count() }})</h3>
          <button type="button" class="btn-secondary" id="btn-close-addr-switcher" style="height:30px;padding:0 10px;font-size:12px;">Tutup</button>
        </div>
        <div style="padding:14px 18px;display:flex;flex-direction:column;gap:10px;overflow:hidden;flex:1;">
          <input type="text" id="modal-addr-search" class="field-control" placeholder="Cari alamat email..." style="height:36px;font-size:13px;" />
          <div id="modal-addr-list" style="overflow-y:auto;max-height:360px;display:flex;flex-direction:column;gap:6px;">
            @forelse ($swAddresses as $addr)
              <a
                href="{{ route('home', ['address_id' => $addr->id]) }}"
                data-search="{{ strtolower($addr->full_address.' '.$addr->label.' '.($addr->user?->name ?? '')) }}"
                style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-radius:9px;border:1px solid {{ $swCurrentId === $addr->id ? 'var(--primary,#ff6600)' : '#e2e8f0' }};background:{{ $swCurrentId === $addr->id ? '#fff7ed' : '#fff' }};text-decoration:none;color:#0f172a;"
              >
                <span style="min-width:0;display:flex;flex-direction:column;">
                  <span class="font-mono" style="font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $addr->full_address }}</span>
                  @if ($addr->label || ($user?->isAdmin() && $addr->user_id !== $user?->id))
                    <span style="font-size:11.5px;color:#64748b;">
                      {{ collect([$addr->label, ($user?->isAdmin() && $addr->user_id !== $user?->id) ? ($addr->user?->name ?? 'Tanpa Pemilik') : null])->filter()->implode(' · ') }}
                    </span>
                  @endif
                </span>
                <span class="sidebar-link-badge" style="flex-shrink:0;">{{ $addr->messages_count }}</span>
              </a>
            @empty
              <div style="padding:24px;text-align:center;color:#64748b;font-size:13px;">Belum ada alamat tersimpan.</div>
            @endforelse
          </div>
          <div style="padding-top:8px;border-top:1px solid #eef2f6;display:flex;justify-content:flex-end;">
            <button type="button" class="btn-primary" id="btn-switcher-to-create" style="height:34px;padding:0 14px;font-size:12.5px;">+ Buat Email Baru</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Buat Email Baru -->
    <div class="modal-backdrop" id="addr-create-modal" role="dialog" aria-modal="true" aria-labelledby="addr-create-title" data-dismissable="false">
      <div class="modal-card" style="max-width:480px;width:100%;">
        <div class="modal-head">
          <h3 id="addr-create-title" style="margin:0;font-size:15.5px;font-weight:700;">Buat Email Baru</h3>
          <button type="button" class="btn-secondary" id="btn-close-addr-create" style="height:30px;padding:0 10px;font-size:12px;">Tutup</button>
        </div>
        <form method="POST" action="{{ route('addresses.open') }}" id="addr-create-form" style="padding:18px 20px;display:flex;flex-direction:column;gap:12px;">
          @csrf
          <div style="display:flex;flex-direction:column;gap:5px;">
            <label style="font-size:12.5px;font-weight:600;color:#334155;">Nama Alamat</label>
            <input type="text" name="local_part" id="modal-new-local-part" class="field-control font-mono" placeholder="contoh: cs, billing, promo" required autocomplete="off" />
          </div>
          <div style="display:flex;flex-direction:column;gap:5px;">
            <label style="font-size:12.5px;font-weight:600;color:#334155;">Domain</label>
            <select name="domain" class="field-control font-mono" data-width="resolve" data-search="false">
              @foreach ($swDomains as $dom)
                <option value="{{ $dom->domain }}" {{ $swDefaultDomain === $dom->domain ? 'selected' : '' }}>{{ '@'.$dom->domain }}</option>
              @endforeach
            </select>
          </div>
          <div style="display:flex;flex-direction:column;gap:5px;">
            <label style="font-size:12.5px;font-weight:600;color:#334155;">Label / Catatan (Opsional)</label>
            <input type="text" name="label" class="field-control" placeholder="Contoh: Email Finance" />
          </div>
          <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:4px;">
            <button type="button" class="btn-secondary" id="btn-cancel-addr-create">Batal</button>
            <button type="submit" class="btn-primary">Buat / Buka Alamat</button>
          </div>
        </form>
      </div>
    </div>
  @endauth

  <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    (function () {
      const shell = document.getElementById('app-shell');
      const toggleBtn = document.getElementById('btn-toggle-sidebar');
      const storageKey = 'tempmail_sidebar_collapsed';
      if (shell && localStorage.getItem(storageKey) === '1') {
        shell.classList.add('is-sidebar-collapsed');
      }
      toggleBtn?.addEventListener('click', () => {
        if (!shell) return;
        const collapsed = shell.classList.toggle('is-sidebar-collapsed');
        localStorage.setItem(storageKey, collapsed ? '1' : '0');
      });

      const swModal = document.getElementById('addr-switcher-modal');
      const crModal = document.getElementById('addr-create-modal');
      const swSearch = document.getElementById('modal-addr-search');
      document.getElementById('btn-open-addr-switcher')?.addEventListener('click', () => swModal?.classList.add('open'));
      document.getElementById('btn-close-addr-switcher')?.addEventListener('click', () => swModal?.classList.remove('open'));
      swModal?.addEventListener('click', (e) => { if (e.target === swModal) swModal.classList.remove('open'); });
      document.getElementById('btn-open-addr-create')?.addEventListener('click', () => {
        swModal?.classList.remove('open');
        crModal?.classList.add('open');
        document.getElementById('modal-new-local-part')?.focus();
      });
      document.getElementById('btn-switcher-to-create')?.addEventListener('click', () => {
        swModal?.classList.remove('open');
        crModal?.classList.add('open');
        document.getElementById('modal-new-local-part')?.focus();
      });
      document.getElementById('btn-close-addr-create')?.addEventListener('click', () => crModal?.classList.remove('open'));
      document.getElementById('btn-cancel-addr-create')?.addEventListener('click', () => crModal?.classList.remove('open'));
      document.getElementById('addr-create-form')?.addEventListener('submit', () => crModal?.classList.remove('open'));
      // Buat Email Baru modal: only close via Tutup/Batal or submit, never backdrop click
      crModal?.addEventListener('click', (e) => {
        if (e.target === crModal && crModal.dataset.dismissable === 'true') crModal.classList.remove('open');
      });
      swSearch?.addEventListener('input', () => {
        const q = (swSearch.value || '').trim().toLowerCase();
        document.querySelectorAll('#modal-addr-list a').forEach((a) => {
          a.style.display = !q || (a.dataset.search || '').includes(q) ? 'flex' : 'none';
        });
      });

      const btn = document.getElementById('btn-user-menu');
      const menu = document.getElementById('user-menu-popover');
      btn?.addEventListener('click', (e) => {
        e.stopPropagation();
        const open = menu?.classList.toggle('open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
      document.addEventListener('click', () => {
        menu?.classList.remove('open');
        btn?.setAttribute('aria-expanded', 'false');
      });

      const swalConfig = {
        buttonsStyling: false,
        customClass: {
          popup: 'tebar-swal-popup',
          title: 'tebar-swal-title',
          htmlContainer: 'tebar-swal-html',
          actions: 'tebar-swal-actions',
          confirmButton: 'tebar-swal-confirm',
          cancelButton: 'tebar-swal-cancel'
        }
      };

      const logoutForm = document.getElementById('logout-form');
      logoutForm?.addEventListener('submit', async (e) => {
        if (logoutForm.dataset.confirmed === '1' || typeof Swal === 'undefined') return;
        e.preventDefault();
        const result = await Swal.fire({
          ...swalConfig,
          icon: 'question',
          title: 'Keluar dari TempMail?',
          text: 'Sesi login Anda saat ini akan diakhiri.',
          showCancelButton: true,
          confirmButtonText: 'Ya, Keluar',
          cancelButtonText: 'Batal',
          customClass: {
            ...swalConfig.customClass,
            confirmButton: 'tebar-swal-confirm-danger'
          }
        });
        if (result.isConfirmed) {
          logoutForm.dataset.confirmed = '1';
          logoutForm.submit();
        }
      });

      document.addEventListener('submit', async (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        const msg = form.getAttribute('data-confirm');
        if (!msg || form.dataset.confirmed === '1' || typeof Swal === 'undefined') return;
        e.preventDefault();
        const result = await Swal.fire({
          ...swalConfig,
          icon: 'warning',
          title: 'Konfirmasi',
          text: msg,
          showCancelButton: true,
          confirmButtonText: 'Ya, Lanjutkan',
          cancelButtonText: 'Batal',
          customClass: {
            ...swalConfig.customClass,
            confirmButton: 'tebar-swal-confirm-danger'
          }
        });
        if (result.isConfirmed) {
          form.dataset.confirmed = '1';
          form.submit();
        }
      });

      if (window.jQuery && jQuery.fn.select2) {
        jQuery('.js-select2').each(function () {
          const $el = jQuery(this);
          const $modal = $el.closest('.modal-card');
          $el.select2({
            width: $el.data('width') || 'resolve',
            minimumResultsForSearch: $el.data('search') === false ? Infinity : 5,
            dropdownParent: $modal.length ? $modal : undefined
          });
        });
      }
    })();
  </script>
  @stack('scripts')
</body>
</html>
