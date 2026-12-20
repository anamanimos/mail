@extends('layouts.app')

@section('title', 'Domain Email — Panel Admin TempMail')
@section('page_title', 'Domain Email')
@section('page_subtitle', 'Kelola daftar domain yang dapat dipakai untuk membuat alamat inbox permanen')

@section('content')
  <div class="card" style="padding:16px;margin-bottom:16px;">
    <h2 style="font-size:15px;font-weight:700;margin:0 0 10px 0;">Tambah Domain Baru</h2>
    <p style="font-size:12.5px;color:var(--muted-text);margin:0 0 12px 0;">
      Pastikan zone domain di Cloudflare sudah mengaktifkan <strong>Email Routing (Catch-All)</strong> ke Worker <code>tempmail-ingest</code>.
    </p>
    <form method="POST" action="{{ route('admin.domains.store') }}" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
      @csrf
      <input
        type="text"
        name="domain"
        value="{{ old('domain') }}"
        placeholder="mail.domainanda.com"
        class="field-control"
        style="flex:1 1 240px;font-family:var(--font-mono,monospace);"
        required
      />
      <input
        type="text"
        name="notes"
        value="{{ old('notes') }}"
        placeholder="Catatan (opsional)"
        class="field-control"
        style="flex:1 1 200px;"
      />
      <label style="display:inline-flex;align-items:center;gap:6px;font-size:13px;">
        <input type="checkbox" name="is_default" value="1" />
        <span>Jadikan Default</span>
      </label>
      <button type="submit" class="btn-primary">Tambah Domain</button>
    </form>
  </div>

  <div class="card" style="padding:0;overflow:hidden;">
    <table style="width:100%;border-collapse:collapse;font-size:13.5px;">
      <thead>
        <tr style="background:#f8fafc;border-bottom:1px solid var(--border-subtle,#e2e8f0);text-align:left;">
          <th style="padding:12px 14px;">Domain</th>
          <th style="padding:12px 14px;">Status</th>
          <th style="padding:12px 14px;">Alamat</th>
          <th style="padding:12px 14px;">Catatan</th>
          <th style="padding:12px 14px;text-align:right;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($domains as $d)
          <tr style="border-bottom:1px solid var(--border-subtle,#e2e8f0);">
            <td style="padding:12px 14px;font-family:var(--font-mono,monospace);font-weight:600;">
              {{ $d->domain }}
              @if ($d->is_default)
                <span style="margin-left:6px;padding:2px 8px;border-radius:999px;background:#eef2ff;color:#4338ca;font-size:11px;font-family:sans-serif;">Default</span>
              @endif
            </td>
            <td style="padding:12px 14px;">
              @if ($d->is_active)
                <span style="padding:2px 8px;border-radius:999px;background:#ecfdf5;color:#047857;font-size:11.5px;font-weight:600;">Aktif</span>
              @else
                <span style="padding:2px 8px;border-radius:999px;background:#f1f5f9;color:#475569;font-size:11.5px;font-weight:600;">Nonaktif</span>
              @endif
            </td>
            <td style="padding:12px 14px;">{{ $d->addresses_count ?? 0 }}</td>
            <td style="padding:12px 14px;color:var(--muted-text);">{{ $d->notes ?: '-' }}</td>
            <td style="padding:12px 14px;text-align:right;white-space:nowrap;">
              @if (! $d->is_default)
                <form method="POST" action="{{ route('admin.domains.default', $d) }}" style="display:inline;">
                  @csrf
                  <button type="submit" class="btn-secondary" style="padding:5px 10px;font-size:12px;">Set Default</button>
                </form>
              @endif

              <form method="POST" action="{{ route('admin.domains.toggle', $d) }}" style="display:inline;">
                @csrf
                <button type="submit" class="btn-secondary" style="padding:5px 10px;font-size:12px;">
                  {{ $d->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
              </form>

              @if (($d->addresses_count ?? 0) === 0)
                <form method="POST" action="{{ route('admin.domains.destroy', $d) }}" onsubmit="return confirm('Hapus domain {{ $d->domain }}?');" style="display:inline;">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn-secondary" style="padding:5px 10px;font-size:12px;color:#b91c1c;border-color:#fecaca;">Hapus</button>
                </form>
              @endif
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="5" style="padding:24px;text-align:center;color:var(--muted-text);">
              Belum ada domain di database. Tambahkan domain di form di atas.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
@endsection
