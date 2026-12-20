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
      <div class="workspace-switcher-wrap" style="padding:14px 16px 10px;">
        <a href="{{ route('home') }}" style="display:flex;align-items:center;justify-content:flex-start;text-decoration:none;border:0;background:transparent;padding:0;">
          <img src="{{ asset('assets/img/logo.jpg') }}" alt="Mail Damai Jaya" style="width:100%;max-width:196px;max-height:54px;height:auto;object-fit:contain;display:block;" />
        </a>
      </div>

      <nav class="sidebar-nav">
        @hasSection('sidebar_override')
          @yield('sidebar_override')
        @else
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
            </div>
          </div>

          @if ($user?->isAdmin())
            <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border-subtle);">
              <div class="sidebar-group-label" style="color:var(--primary,#ff6600);">Administrator</div>
              <div class="sidebar-group-items">
                <a href="{{ route('settings.sso') }}" class="sidebar-link {{ str_starts_with((string) $activeNav, 'settings') ? 'active' : '' }}">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                  <span>Pengaturan</span>
                </a>
              </div>
            </div>
          @endif

          @yield('sidebar_extra')
        @endif
      </nav>
    </aside>

    <div class="app-workspace">
      <header class="desktop-topbar">
        <div class="topbar-left">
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

  <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    (function () {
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
