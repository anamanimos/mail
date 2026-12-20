@extends('layouts.app')

@section('title', $activeAddress ? $activeAddress->full_address.' — TempMail' : 'TempMail — Inbox Permanen')
@section('page_title', $activeAddress ? $activeAddress->full_address : 'Inbox Permanen')
@section('page_subtitle', 'Alamat custom permanen — ketik nama alamat kapan saja untuk membuka kembali inbox')

@push('styles')
<style>
  .tm-top-card {
    padding: 18px 20px;
    display: flex;
    flex-direction: column;
    gap: 14px;
  }
  .tm-active-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    padding-bottom: 14px;
    border-bottom: 1px solid var(--border-subtle, #e2e8f0);
  }
  .tm-active-identity {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    min-width: 0;
  }
  .tm-active-email {
    font-family: var(--font-mono, monospace);
    font-size: 16px;
    font-weight: 700;
    color: var(--heading, #0f172a);
    word-break: break-all;
  }
  .tm-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 600;
    background: #fff3eb;
    color: #c2410c;
  }
  .tm-pill.is-green {
    background: #ecfdf5;
    color: #047857;
  }
  .tm-pill.is-muted {
    background: #f1f5f9;
    color: #475569;
  }
  .tm-action-row {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }
  .tm-address-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
  }
  .tm-input-group {
    display: flex;
    align-items: center;
    flex: 1 1 300px;
    border: 1px solid var(--border-subtle, #cbd5e1);
    border-radius: 10px;
    background: var(--surface-muted, #f1f5f9);
    overflow: hidden;
    transition: background 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
  }
  .tm-input-group:focus-within {
    background: #fff;
    border-color: var(--primary, #ff6600);
    box-shadow: 0 0 0 3px rgba(255, 102, 0, 0.18);
  }
  .tm-input-group input {
    border: 0;
    outline: none;
    padding: 10px 12px;
    font-family: var(--font-mono, monospace);
    font-size: 13.5px;
    flex: 1;
    min-width: 120px;
    background: transparent;
  }
  .tm-domain-suffix {
    padding: 10px 12px;
    background: #e2e8f0;
    border-left: 1px solid var(--border-subtle, #cbd5e1);
    font-family: var(--font-mono, monospace);
    font-size: 13px;
    color: #334155;
    white-space: nowrap;
  }
  .tm-grid {
    display: grid;
    grid-template-columns: 360px 1fr;
    gap: 16px;
    margin-top: 16px;
    align-items: stretch;
  }
  @media (max-width: 1024px) {
    .tm-grid { grid-template-columns: 1fr; }
  }
  .tm-list-card {
    padding: 0;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    min-height: 540px;
  }
  .tm-list-head {
    padding: 14px 16px;
    border-bottom: 1px solid var(--border-subtle, #e2e8f0);
    background: #f8fafc;
    display: flex;
    flex-direction: column;
    gap: 10px;
  }
  .tm-list-title-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
  }
  .tm-msg-scroll {
    flex: 1;
    overflow-y: auto;
    max-height: 620px;
  }
  .tm-msg-item {
    display: block;
    padding: 13px 16px;
    border-bottom: 1px solid var(--border-subtle, #e2e8f0);
    border-left: 3px solid transparent;
    text-decoration: none;
    color: inherit;
    transition: background 0.12s ease;
  }
  .tm-msg-item:hover { background: #f8fafc; }
  .tm-msg-item.is-active {
    background: #fff3eb;
    border-left-color: var(--primary, #ff6600);
  }
  .tm-unread-dot {
    width: 8px;
    height: 8px;
    border-radius: 999px;
    background: var(--primary, #ff6600);
    flex-shrink: 0;
  }
  .tm-otp-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 999px;
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #a7f3d0;
    font-family: var(--font-mono, monospace);
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
  }
  .tm-detail-card {
    padding: 20px;
    display: flex;
    flex-direction: column;
    min-height: 540px;
  }
  .tm-sender-avatar {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: #fff3eb;
    color: #ff6600;
    font-weight: 700;
    font-size: 14px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .tm-seg-tabs {
    display: inline-flex;
    background: #f1f5f9;
    padding: 3px;
    border-radius: 9px;
    gap: 3px;
  }
  .tm-seg-btn {
    border: 0;
    background: transparent;
    padding: 6px 12px;
    border-radius: 7px;
    font-size: 12.5px;
    font-weight: 600;
    color: #475569;
    cursor: pointer;
  }
  .tm-seg-btn.is-active {
    background: #fff;
    color: #0f172a;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
  }
  .tm-iframe {
    width: 100%;
    min-height: 460px;
    border: 1px solid var(--border-subtle, #e2e8f0);
    border-radius: 10px;
    background: #fff;
  }
  .tm-btn-secondary {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 38px;
    padding: 0 13px;
    border-radius: 9px;
    border: 1px solid var(--border-subtle, #cbd5e1);
    background: #fff;
    color: #1e293b;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: background 0.12s ease;
  }
  .tm-btn-secondary:hover { background: #f8fafc; }
  .tm-btn-sm {
    height: 32px;
    padding: 0 10px;
    font-size: 12.5px;
  }
  .tm-btn-danger {
    color: #b91c1c;
    border-color: #fecaca;
    background: #fef2f2;
  }
  .tm-btn-danger:hover { background: #fee2e2; }
  .tm-addr-list {
    max-height: 340px;
    overflow-y: auto;
    margin-top: 8px;
  }
  @keyframes tm-spin {
    to { transform: rotate(360deg); }
  }
  .is-spinning svg {
    animation: tm-spin 0.7s linear infinite;
  }
</style>
@endpush

@section('sidebar_extra')
  <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border-subtle);">
    <div class="sidebar-group-label" style="display:flex;justify-content:space-between;align-items:center;">
      <span>Alamat Tersimpan</span>
      <span style="font-size:11px;opacity:0.7;">{{ $addresses->count() }}</span>
    </div>
    <input
      type="text"
      id="sidebar-addr-filter"
      placeholder="Cari alamat..."
      class="field-control"
      style="width:100%;margin-top:6px;height:34px;font-size:12.5px;"
    />
    <div class="sidebar-group-items tm-addr-list" id="sidebar-addr-list">
      @forelse ($addresses as $addr)
        <a
          href="{{ route('home', ['address_id' => $addr->id]) }}"
          class="sidebar-link {{ $activeAddress && $activeAddress->id === $addr->id ? 'active' : '' }}"
          data-addr="{{ $addr->full_address }} {{ $addr->label }}"
          title="{{ $addr->full_address }}"
        >
          <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:flex;flex-direction:column;min-width:0;">
            <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-family:var(--font-mono,monospace);font-size:12.5px;">
              {{ $activeDomains->count() > 1 ? $addr->full_address : $addr->local_part }}
            </span>
            @if (auth()->user()?->isAdmin() && $addr->user_id !== auth()->id())
              <span style="font-size:10.5px;color:var(--muted-text);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                {{ $addr->user?->name ?? 'Tanpa Pemilik' }}
              </span>
            @endif
          </span>
          @if ($addr->messages_count > 0)
            <span class="sidebar-link-badge">{{ $addr->messages_count }}</span>
          @endif
        </a>
      @empty
        <div style="padding:8px 10px;font-size:12px;color:var(--muted-text);">Belum ada alamat.</div>
      @endforelse
    </div>
  </div>
@endsection

@section('content')
  <!-- Address Bar & Active Identity Card -->
  <div class="card tm-top-card">
    @if ($activeAddress)
      <div class="tm-active-bar">
        <div class="tm-active-identity">
          <span class="tm-active-email">{{ $activeAddress->full_address }}</span>
          <span class="tm-pill is-green">Permanen</span>
          @if ($activeAddress->label)
            <span class="tm-pill is-muted">{{ $activeAddress->label }}</span>
          @endif
          <span class="tm-pill">{{ $messages->count() }} email</span>
          @if (auth()->user()?->isAdmin())
            <span class="tm-pill is-muted">Pemilik: {{ $activeAddress->user?->name ?? 'Belum tertaut' }}</span>
          @endif
        </div>

        <div class="tm-action-row">
          @if (auth()->user()?->isAdmin() && isset($allUsers) && $allUsers->isNotEmpty())
            <form method="POST" action="{{ route('addresses.transfer', $activeAddress) }}" style="display:inline-flex;align-items:center;gap:6px;">
              @csrf
              <select name="user_id" class="field-control js-select2" data-width="175px" aria-label="Pindahkan ke user">
                @foreach ($allUsers as $uOpt)
                  <option value="{{ $uOpt->id }}" {{ $activeAddress->user_id === $uOpt->id ? 'selected' : '' }}>
                    {{ $uOpt->name }}
                  </option>
                @endforeach
              </select>
              <button type="submit" class="tm-btn-secondary tm-btn-sm">Pindahkan</button>
            </form>
          @endif
          <button
            type="button"
            class="tm-btn-secondary tm-btn-sm"
            id="btn-copy-address"
            data-copy="{{ $activeAddress->full_address }}"
          >
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
            <span>Salin Alamat</span>
          </button>

          <button type="button" class="tm-btn-secondary tm-btn-sm" id="btn-refresh-inbox" title="Muat ulang kotak masuk">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
            <span>Refresh</span>
          </button>

          <form method="POST" action="{{ route('addresses.destroy', $activeAddress) }}" data-confirm="Hapus alamat {{ $activeAddress->full_address }} beserta semua email di dalamnya?" style="display:inline;">
            @csrf
            @method('DELETE')
            <button type="submit" class="tm-btn-secondary tm-btn-sm tm-btn-danger">Hapus Alamat</button>
          </form>
        </div>
      </div>
    @endif

    <form method="POST" action="{{ route('addresses.open') }}" class="tm-address-bar" id="tm-address-form">
      @csrf
      <div class="tm-input-group">
        <input
          type="text"
          id="input-local-part"
          name="local_part"
          value="{{ old('local_part', $activeAddress?->local_part ?? '') }}"
          placeholder="ketik-alamat-custom"
          autocomplete="off"
          required
        />
        @if ($activeDomains->count() > 1)
          <select name="domain" class="tm-domain-suffix js-select2" data-width="200px" style="border:0;border-left:1px solid var(--border-subtle,#e2e8f0);outline:none;cursor:pointer;">
            @foreach ($activeDomains as $dom)
              <option value="{{ $dom->domain }}" {{ old('domain', $mailDomain) === $dom->domain ? 'selected' : '' }}>
                {{ '@' . $dom->domain }}
              </option>
            @endforeach
          </select>
        @else
          <span class="tm-domain-suffix">{{ '@' . $mailDomain }}</span>
          <input type="hidden" name="domain" value="{{ $mailDomain }}" />
        @endif
      </div>

      <button type="button" class="tm-btn-secondary" id="btn-generate-address" title="Buat nama alamat acak">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/></svg>
        <span>Generate</span>
      </button>

      <input
        type="text"
        name="label"
        value="{{ old('label', '') }}"
        placeholder="Label / catatan (opsional)"
        class="field-control"
        style="flex:0 1 200px;height:38px;"
      />
      <button type="submit" class="btn-primary" style="height:38px;padding:0 16px;">Buat / Buka Alamat</button>
    </form>
  </div>

  @if ($activeAddress)
    <div class="tm-grid">
      <!-- Left: Message List -->
      <div class="card tm-list-card">
        <div class="tm-list-head">
          <div class="tm-list-title-row">
            <span style="font-size:13.5px;font-weight:700;color:var(--heading,#0f172a);">Pesan Masuk</span>
            <span style="font-size:11.5px;color:var(--muted-text);" id="tm-poll-status">Auto-cek 10d</span>
          </div>
          <form method="GET" action="{{ route('home') }}" style="display:flex;gap:8px;flex-wrap:wrap;">
            <input type="hidden" name="address_id" value="{{ $activeAddress->id }}" />
            <input
              type="text"
              name="q"
              value="{{ $search }}"
              placeholder="Cari pengirim / subjek..."
              class="field-control"
              style="flex:1;min-width:130px;height:34px;padding:0 10px;font-size:13px;"
            />
            <select name="filter" onchange="this.form.submit()" class="field-control js-select2" data-width="155px" data-search="false" style="height:34px;padding:0 10px;font-size:13px;">
              <option value="all" {{ $filter === 'all' ? 'selected' : '' }}>Semua</option>
              <option value="otp" {{ $filter === 'otp' ? 'selected' : '' }}>Verifikasi / OTP</option>
            </select>
          </form>
        </div>

        <div class="tm-msg-scroll" id="tm-message-list">
          @forelse ($messages as $msg)
            <a
              href="{{ route('home', ['address_id' => $activeAddress->id, 'message' => $msg->id, 'q' => $search, 'filter' => $filter]) }}"
              class="tm-msg-item {{ $activeMessage && $activeMessage->id === $msg->id ? 'is-active' : '' }}"
            >
              <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                <span style="display:inline-flex;align-items:center;gap:6px;min-width:0;font-weight:{{ $msg->is_read ? '500' : '700' }};font-size:13.5px;">
                  @if (! $msg->is_read)
                    <span class="tm-unread-dot" title="Belum dibaca"></span>
                  @endif
                  <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $msg->from_addr }}</span>
                </span>
                <span style="font-size:11.5px;color:var(--muted-text);white-space:nowrap;">
                  {{ $msg->received_at?->timezone('Asia/Jakarta')->format('d M H:i') }}
                </span>
              </div>
              <div style="font-size:13px;margin-top:4px;color:#334155;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                {{ $msg->subject ?: '(Tanpa Subjek)' }}
              </div>
              @if ($msg->detected_otp)
                <div style="margin-top:6px;">
                  <span class="tm-otp-pill" style="padding:2px 8px;font-size:11.5px;">OTP: {{ $msg->detected_otp }}</span>
                </div>
              @endif
            </a>
          @empty
            <div style="padding:40px 16px;text-align:center;color:var(--muted-text);font-size:13.5px;">
              Belum ada email masuk ke <strong>{{ $activeAddress->full_address }}</strong>.
            </div>
          @endforelse
        </div>
      </div>

      <!-- Right: Message Detail -->
      <div class="card tm-detail-card">
        @if ($activeMessage)
          @php
            $rawHtml = (string) ($activeMessage->html_body ?? '');
            $safeHtmlNoImages = preg_replace(
                '/(<img\b[^>]*?)\ssrc\s*=\s*(["\'])(?:https?:)?\/\/[^"\']*\2/i',
                '$1 data-blocked-src=$2$2 alt="[Gambar remote diblokir]"',
                $rawHtml
            );
            $safeHtmlNoImages = preg_replace(
                '/url\((["\']?)(?:https?:)?\/\/[^)]+\1\)/i',
                'none',
                (string) $safeHtmlNoImages
            );
            $senderInitial = mb_strtoupper(mb_substr(trim((string) $activeMessage->from_addr), 0, 1) ?: 'M');
          @endphp

          <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;border-bottom:1px solid var(--border-subtle,#e2e8f0);padding-bottom:14px;">
            <div style="display:flex;align-items:flex-start;gap:12px;min-width:0;">
              <span class="tm-sender-avatar">{{ $senderInitial }}</span>
              <div style="min-width:0;">
                <h2 style="font-size:17px;font-weight:700;margin:0 0 4px 0;color:var(--heading,#0f172a);">{{ $activeMessage->subject ?: '(Tanpa Subjek)' }}</h2>
                <div style="font-size:13px;color:var(--muted-text);word-break:break-word;">
                  Dari: <strong style="color:#0f172a;">{{ $activeMessage->from_addr }}</strong>
                  &middot;
                  {{ $activeMessage->received_at?->timezone('Asia/Jakarta')->format('d M Y, H:i:s') }} WIB
                </div>
              </div>
            </div>

            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
              @if ($activeMessage->detected_otp)
                <button
                  type="button"
                  class="tm-otp-pill"
                  id="btn-copy-otp"
                  data-copy="{{ $activeMessage->detected_otp }}"
                  title="Klik untuk menyalin kode OTP"
                >
                  OTP: {{ $activeMessage->detected_otp }} (Salin)
                </button>
              @endif

              <form method="POST" action="{{ route('messages.destroy', $activeMessage) }}" data-confirm="Hapus email ini?">
                @csrf
                @method('DELETE')
                <button type="submit" class="tm-btn-secondary tm-btn-sm tm-btn-danger">Hapus</button>
              </form>
            </div>
          </div>

          @if ($activeMessage->attachments->isNotEmpty())
            <div style="margin:12px 0;padding:10px 12px;background:#f8fafc;border-radius:8px;border:1px solid var(--border-subtle,#e2e8f0);display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
              <span style="font-size:12.5px;font-weight:600;color:#475569;">Lampiran:</span>
              @foreach ($activeMessage->attachments as $att)
                <a href="{{ route('attachments.download', $att) }}" class="tm-btn-secondary tm-btn-sm">
                  {{ $att->filename }} ({{ number_format(($att->size ?? 0) / 1024, 1) }} KB)
                </a>
              @endforeach
            </div>
          @endif

          <div style="margin-top:12px;display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
            <div class="tm-seg-tabs">
              @if ($rawHtml !== '')
                <button type="button" class="tm-seg-btn is-active" id="btn-view-html">HTML (Sandbox)</button>
              @endif
              <button type="button" class="tm-seg-btn {{ $rawHtml === '' ? 'is-active' : '' }}" id="btn-view-text">Teks Polos</button>
            </div>

            @if ($rawHtml !== '')
              <button type="button" class="tm-btn-secondary tm-btn-sm" id="btn-load-remote-img">Muat Gambar Remote</button>
            @endif
          </div>

          <div style="margin-top:12px;flex:1;display:flex;flex-direction:column;">
            @if ($rawHtml !== '')
              <iframe
                id="tm-html-frame"
                class="tm-iframe"
                sandbox=""
                referrerpolicy="no-referrer"
                srcdoc="{{ $safeHtmlNoImages }}"
              ></iframe>
              <textarea id="tm-raw-html-src" style="display:none;">{{ $rawHtml }}</textarea>
              <textarea id="tm-safe-html-src" style="display:none;">{{ $safeHtmlNoImages }}</textarea>
            @endif

            <pre
              id="tm-text-body"
              style="{{ $rawHtml !== '' ? 'display:none;' : '' }}margin:0;white-space:pre-wrap;word-break:break-word;font-family:var(--font-mono,monospace);font-size:13px;background:#f8fafc;padding:16px;border-radius:10px;border:1px solid var(--border-subtle,#e2e8f0);flex:1;"
            >{{ $activeMessage->text_body ?: '(Tidak ada konten teks polos)' }}</pre>
          </div>
        @else
          <div style="margin:auto;padding:48px 16px;text-align:center;color:var(--muted-text);font-size:14px;">
            Pilih email dari daftar di sebelah kiri untuk membaca isinya.
          </div>
        @endif
      </div>
    </div>
  @else
    <div class="card" style="margin-top:16px;padding:40px;text-align:center;color:var(--muted-text);">
      Ketik nama alamat custom di atas (misalnya <strong>tokopedia</strong> atau <strong>github-test</strong>) atau klik <strong>Generate</strong>, lalu tekan <strong>Buat / Buka Alamat</strong>.
    </div>
  @endif
@endsection

@push('scripts')
<script>
  (function () {
    const addrFilter = document.getElementById('sidebar-addr-filter');
    const addrList = document.getElementById('sidebar-addr-list');
    addrFilter?.addEventListener('input', () => {
      const q = addrFilter.value.trim().toLowerCase();
      addrList?.querySelectorAll('a[data-addr]').forEach((el) => {
        const hay = (el.getAttribute('data-addr') || '').toLowerCase();
        el.style.display = hay.includes(q) ? '' : 'none';
      });
    });

    // Generate random readable custom address
    const genBtn = document.getElementById('btn-generate-address');
    const localInput = document.getElementById('input-local-part');
    genBtn?.addEventListener('click', () => {
      const words = ['alpha', 'amber', 'bravo', 'cedar', 'delta', 'ember', 'frost', 'grove', 'haven', 'ivory', 'jade', 'kilo', 'luna', 'maple', 'nova', 'orbit', 'pearl', 'quest', 'river', 'solar', 'terra', 'vivid', 'zephyr'];
      const w = words[Math.floor(Math.random() * words.length)];
      const rand = Math.random().toString(36).slice(2, 6);
      if (localInput) {
        localInput.value = `${w}-${rand}`;
        localInput.focus();
      }
    });

    // Manual Refresh button
    const refreshBtn = document.getElementById('btn-refresh-inbox');
    refreshBtn?.addEventListener('click', () => {
      refreshBtn.classList.add('is-spinning');
      window.location.reload();
    });

    function bindCopy(btnId, labelDone) {
      const btn = document.getElementById(btnId);
      btn?.addEventListener('click', async () => {
        const text = btn.getAttribute('data-copy') || '';
        if (!text) return;
        await navigator.clipboard.writeText(text);
        const span = btn.querySelector('span') || btn;
        const orig = span.textContent;
        span.textContent = labelDone;
        setTimeout(() => { span.textContent = orig; }, 1500);
      });
    }
    bindCopy('btn-copy-address', 'Tersalin!');
    bindCopy('btn-copy-otp', 'OTP Tersalin!');

    const frame = document.getElementById('tm-html-frame');
    const textBody = document.getElementById('tm-text-body');
    const safeSrc = document.getElementById('tm-safe-html-src');
    const rawSrc = document.getElementById('tm-raw-html-src');
    const btnHtml = document.getElementById('btn-view-html');
    const btnText = document.getElementById('btn-view-text');

    btnHtml?.addEventListener('click', () => {
      if (frame && safeSrc) {
        frame.srcdoc = safeSrc.value;
        frame.style.display = 'block';
      }
      if (textBody) textBody.style.display = 'none';
      btnHtml.classList.add('is-active');
      btnText?.classList.remove('is-active');
    });

    document.getElementById('btn-load-remote-img')?.addEventListener('click', () => {
      if (frame && rawSrc) {
        frame.srcdoc = rawSrc.value;
        frame.style.display = 'block';
      }
      if (textBody) textBody.style.display = 'none';
      btnHtml?.classList.add('is-active');
      btnText?.classList.remove('is-active');
    });

    btnText?.addEventListener('click', () => {
      if (frame) frame.style.display = 'none';
      if (textBody) textBody.style.display = 'block';
      btnText.classList.add('is-active');
      btnHtml?.classList.remove('is-active');
    });

    @if ($activeAddress)
      let knownCount = {{ $messages->count() }};
      let knownLatestId = {{ $messages->first()?->id ?? 'null' }};
      const pollUrl = @json(route('api.inbox.poll', $activeAddress));

      setInterval(async () => {
        try {
          const res = await fetch(pollUrl, { headers: { 'Accept': 'application/json' } });
          if (!res.ok) return;
          const data = await res.json();
          if (data.count !== knownCount || data.latest_id !== knownLatestId) {
            window.location.reload();
          }
        } catch (_) {}
      }, 10000);
    @endif
  })();
</script>
@endpush
