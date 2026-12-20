@extends('layouts.app')

@section('title', 'Database Email — Mail Damai Jaya')
@section('page_title', 'Database Email')
@section('page_subtitle', 'Kelola daftar kontak, organisasi, kategori (1 email bisa masuk banyak kategori), dan import CSV')

@push('styles')
<style>
  .db-layout {
    display: grid;
    grid-template-columns: 290px minmax(0, 1fr);
    gap: 16px;
    align-items: start;
  }
  @media (max-width: 960px) {
    .db-layout {
      grid-template-columns: 1fr;
    }
  }
  .db-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 16px;
  }
  @media (max-width: 640px) {
    .db-stats {
      grid-template-columns: 1fr;
    }
  }
  .db-stat-card {
    padding: 14px 16px;
    display: flex;
    flex-direction: column;
    gap: 2px;
  }
  .db-stat-label {
    font-size: 12px;
    font-weight: 600;
    color: var(--muted-text, #64748b);
  }
  .db-stat-value {
    font-size: 22px;
    font-weight: 800;
    color: var(--heading, #0f172a);
    letter-spacing: -0.4px;
  }
  .db-cat-form {
    display: flex;
    gap: 6px;
    margin-bottom: 12px;
    width: 100%;
  }
  .db-cat-form input {
    flex: 1 1 0;
    min-width: 0;
    height: 36px;
    font-size: 12.5px;
  }
  .db-cat-form button {
    flex: 0 0 auto;
    height: 36px;
    padding: 0 12px;
    font-size: 12.5px;
    white-space: nowrap;
  }
  .db-table-wrap {
    overflow-x: auto;
  }
  .db-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
    min-width: 640px;
  }
  .db-table th {
    background: #f8fafc;
    padding: 11px 14px;
    text-align: left;
    font-size: 12px;
    font-weight: 700;
    color: #475569;
    border-bottom: 1px solid var(--border, #e2e8f0);
  }
  .db-table td {
    padding: 12px 14px;
    border-bottom: 1px solid var(--border-subtle, #eef2f6);
    vertical-align: middle;
  }
  .db-table tr:last-child td {
    border-bottom: 0;
  }
  .db-table tbody tr:hover {
    background: #fcfcfd;
  }
</style>
@endpush

@section('content')
  @php
    $categorizedCount = $contacts->filter(fn ($c) => $c->categories->isNotEmpty())->count();
  @endphp

  <!-- Summary Stats -->
  <div class="db-stats">
    <div class="card db-stat-card">
      <span class="db-stat-label">Total Kontak Ditampilkan</span>
      <span class="db-stat-value">{{ $contacts->count() }}</span>
    </div>
    <div class="card db-stat-card">
      <span class="db-stat-label">Total Kategori</span>
      <span class="db-stat-value">{{ $categories->count() }}</span>
    </div>
    <div class="card db-stat-card">
      <span class="db-stat-label">Kontak Berkategori</span>
      <span class="db-stat-value">{{ $categorizedCount }}</span>
    </div>
  </div>

  <div class="db-layout">
    <!-- Left: Categories Card -->
    <div class="card" style="padding:16px;min-width:0;overflow:hidden;">
      <h3 style="margin:0 0 10px;font-size:14px;font-weight:700;color:var(--heading);">Kategori</h3>

      <form method="POST" action="{{ route('contacts.categories.store') }}" class="db-cat-form">
        @csrf
        <input type="text" name="name" class="field-control" placeholder="Nama kategori..." required />
        <button type="submit" class="btn-primary">Tambah</button>
      </form>

      <div style="display:flex;flex-direction:column;gap:4px;">
        <a
          href="{{ route('contacts.index') }}"
          class="sidebar-link {{ $selectedCategoryId === 0 ? 'active' : '' }}"
          style="display:flex;justify-content:space-between;align-items:center;"
        >
          <span>Semua Kontak</span>
          <span class="sidebar-link-badge">{{ $contacts->count() }}</span>
        </a>

        @forelse ($categories as $cat)
          <div style="display:flex;align-items:center;gap:4px;min-width:0;">
            <a
              href="{{ route('contacts.index', ['category_id' => $cat->id, 'q' => $search]) }}"
              class="sidebar-link {{ $selectedCategoryId === $cat->id ? 'active' : '' }}"
              style="flex:1;display:flex;justify-content:space-between;align-items:center;min-width:0;"
            >
              <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $cat->name }}</span>
              <span class="sidebar-link-badge">{{ $cat->contacts_count }}</span>
            </a>
            <form method="POST" action="{{ route('contacts.categories.destroy', $cat) }}" data-confirm="Hapus kategori {{ $cat->name }}?" style="margin:0;flex-shrink:0;">
              @csrf
              @method('DELETE')
              <button type="submit" title="Hapus kategori" style="border:0;background:transparent;color:#94a3b8;cursor:pointer;padding:4px 6px;font-size:15px;line-height:1;">&times;</button>
            </form>
          </div>
        @empty
          <div style="padding:10px 6px;font-size:12px;color:var(--muted-text);">Belum ada kategori.</div>
        @endforelse
      </div>
    </div>

    <!-- Right: Toolbar & Contacts Table -->
    <div style="display:flex;flex-direction:column;gap:14px;min-width:0;">
      <div class="card" style="padding:14px 16px;display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between;">
        <form method="GET" action="{{ route('contacts.index') }}" style="display:flex;gap:8px;flex:1 1 260px;min-width:0;">
          @if ($selectedCategoryId > 0)
            <input type="hidden" name="category_id" value="{{ $selectedCategoryId }}" />
          @endif
          <input type="text" name="q" value="{{ $search }}" placeholder="Cari email, nama, atau organisasi..." class="field-control" style="flex:1;min-width:0;height:36px;" />
          <button type="submit" class="btn-secondary" style="height:36px;padding:0 14px;flex-shrink:0;">Cari</button>
        </form>

        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
          <a href="{{ route('contacts.import-template') }}" class="btn-secondary" style="height:36px;padding:0 12px;display:inline-flex;align-items:center;gap:6px;text-decoration:none;font-size:12.5px;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            <span>Template CSV</span>
          </a>
          <button type="button" class="btn-secondary" id="btn-import-contacts" style="height:36px;padding:0 12px;display:inline-flex;align-items:center;gap:6px;font-size:12.5px;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
            <span>Import CSV</span>
          </button>
          <button type="button" class="btn-primary" id="btn-add-contact" style="height:36px;padding:0 15px;font-size:12.5px;">+ Tambah Kontak</button>
        </div>
      </div>

      <div class="card db-table-wrap" style="padding:0;">
        <table class="db-table">
          <thead>
            <tr>
              <th>Email</th>
              <th>Nama Pribadi</th>
              <th>Organisasi</th>
              <th>Kategori</th>
              <th style="text-align:right;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($contacts as $contact)
              <tr>
                <td class="font-mono" style="font-weight:600;color:#0f172a;">{{ $contact->email }}</td>
                <td>
                  <div style="font-weight:500;color:#1e293b;">{{ $contact->name ?: '-' }}</div>
                  @if ($contact->position || $contact->phone)
                    <div style="font-size:11.5px;color:var(--muted-text);">
                      {{ collect([$contact->position, $contact->phone])->filter()->implode(' · ') }}
                    </div>
                  @endif
                </td>
                <td>{{ $contact->organization ?: '-' }}</td>
                <td>
                  <div style="display:flex;gap:4px;flex-wrap:wrap;">
                    @forelse ($contact->categories as $c)
                      <span style="padding:2px 8px;border-radius:999px;font-size:11px;font-weight:600;background:#fff3eb;color:#c2410c;">{{ $c->name }}</span>
                    @empty
                      <span style="color:var(--muted-text);font-size:12px;">-</span>
                    @endforelse
                  </div>
                </td>
                <td style="text-align:right;white-space:nowrap;">
                  <button
                    type="button"
                    class="btn-secondary btn-edit-contact"
                    style="height:30px;padding:0 10px;font-size:12px;"
                    data-contact='@json($contact->load("categories:id"))'
                    data-url="{{ route('contacts.update', $contact) }}"
                  >Edit</button>
                  <form method="POST" action="{{ route('contacts.destroy', $contact) }}" data-confirm="Hapus kontak {{ $contact->email }}?" style="display:inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-secondary" style="height:30px;padding:0 10px;font-size:12px;color:#b91c1c;border-color:#fecaca;">Hapus</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" style="padding:40px 20px;text-align:center;color:var(--muted-text);">
                  <div style="font-size:14px;font-weight:600;color:#334155;margin-bottom:4px;">Belum ada kontak di database email</div>
                  <div style="font-size:12.5px;">Tambahkan kontak secara manual atau gunakan tombol <strong>Import CSV</strong> dengan template yang tersedia.</div>
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Add / Edit Contact Modal -->
  <div class="modal-backdrop" id="contact-modal" role="dialog" aria-modal="true">
    <div class="modal-card" style="max-width:540px;width:100%;">
      <div class="modal-head">
        <h3 id="contact-modal-title" style="margin:0;font-size:16px;font-weight:700;">Tambah Kontak</h3>
        <button type="button" class="btn-secondary" id="btn-close-contact-modal" style="height:30px;padding:0 10px;font-size:12px;">Tutup</button>
      </div>
      <form method="POST" action="{{ route('contacts.store') }}" id="contact-form" style="padding:18px 20px;display:flex;flex-direction:column;gap:12px;">
        @csrf
        <input type="hidden" name="_method" id="contact-form-method" value="POST" />

        <div style="display:flex;flex-direction:column;gap:5px;">
          <label style="font-size:12.5px;font-weight:600;">Email <span style="color:#b91c1c;">*</span></label>
          <input type="email" name="email" id="cf-email" class="field-control font-mono" placeholder="nama@perusahaan.com" required />
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <div style="display:flex;flex-direction:column;gap:5px;">
            <label style="font-size:12.5px;font-weight:600;">Nama Pribadi</label>
            <input type="text" name="name" id="cf-name" class="field-control" placeholder="Budi Santoso" />
          </div>
          <div style="display:flex;flex-direction:column;gap:5px;">
            <label style="font-size:12.5px;font-weight:600;">Nama Organisasi</label>
            <input type="text" name="organization" id="cf-organization" class="field-control" placeholder="PT Damai Jaya" />
          </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <div style="display:flex;flex-direction:column;gap:5px;">
            <label style="font-size:12.5px;font-weight:600;">Jabatan</label>
            <input type="text" name="position" id="cf-position" class="field-control" placeholder="Manajer" />
          </div>
          <div style="display:flex;flex-direction:column;gap:5px;">
            <label style="font-size:12.5px;font-weight:600;">Telepon</label>
            <input type="text" name="phone" id="cf-phone" class="field-control" placeholder="0812..." />
          </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:5px;">
          <label style="font-size:12.5px;font-weight:600;">Kategori (bisa pilih lebih dari satu)</label>
          <div style="display:flex;flex-wrap:wrap;gap:8px;padding:10px;border:1px solid var(--border-subtle,#cbd5e1);border-radius:8px;background:#f8fafc;">
            @forelse ($categories as $cat)
              <label style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;cursor:pointer;">
                <input type="checkbox" name="category_ids[]" value="{{ $cat->id }}" class="cf-cat-cb" />
                <span>{{ $cat->name }}</span>
              </label>
            @empty
              <span style="font-size:12px;color:var(--muted-text);">Belum ada kategori. Tambahkan dulu di panel kiri.</span>
            @endforelse
          </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:5px;">
          <label style="font-size:12.5px;font-weight:600;">Catatan</label>
          <input type="text" name="notes" id="cf-notes" class="field-control" placeholder="Catatan opsional" />
        </div>

        <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:4px;">
          <button type="button" class="btn-secondary" id="btn-cancel-contact-modal">Batal</button>
          <button type="submit" class="btn-primary">Simpan Kontak</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Import CSV Modal -->
  <div class="modal-backdrop" id="import-modal" role="dialog" aria-modal="true">
    <div class="modal-card" style="max-width:520px;width:100%;">
      <div class="modal-head">
        <h3 style="margin:0;font-size:16px;font-weight:700;">Import Kontak dari CSV</h3>
        <button type="button" class="btn-secondary" id="btn-close-import-modal" style="height:30px;padding:0 10px;font-size:12px;">Tutup</button>
      </div>
      <form method="POST" action="{{ route('contacts.import') }}" enctype="multipart/form-data" style="padding:18px 20px;display:flex;flex-direction:column;gap:14px;">
        @csrf

        <div style="padding:12px 14px;border-radius:8px;background:#f8fafc;border:1px solid var(--border,#e2e8f0);font-size:12.5px;color:#475569;line-height:1.5;">
          <div style="font-weight:700;color:#0f172a;margin-bottom:4px;">Format Kolom CSV</div>
          <div><code>email, name, organization, position, phone, categories, notes</code></div>
          <div style="margin-top:4px;">Pisahkan beberapa kategori dalam satu baris dengan tanda titik koma (<code>;</code>), contoh: <code>Klien;VIP</code>.</div>
          <div style="margin-top:8px;">
            <a href="{{ route('contacts.import-template') }}" style="color:var(--primary,#ff6600);font-weight:700;text-decoration:none;">&darr; Unduh Template CSV</a>
          </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:5px;">
          <label for="import-file" style="font-size:12.5px;font-weight:600;">Pilih File CSV <span style="color:#b91c1c;">*</span></label>
          <input type="file" id="import-file" name="file" accept=".csv,.txt" class="field-control" required style="padding:8px 10px;height:auto;" />
        </div>

        @if ($categories->isNotEmpty())
          <div style="display:flex;flex-direction:column;gap:5px;">
            <label style="font-size:12.5px;font-weight:600;">Tambahkan Kategori Default (opsional)</label>
            <div style="display:flex;flex-wrap:wrap;gap:8px;padding:10px;border:1px solid var(--border-subtle,#cbd5e1);border-radius:8px;background:#f8fafc;">
              @foreach ($categories as $cat)
                <label style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;cursor:pointer;">
                  <input type="checkbox" name="default_category_ids[]" value="{{ $cat->id }}" />
                  <span>{{ $cat->name }}</span>
                </label>
              @endforeach
            </div>
          </div>
        @endif

        <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:4px;">
          <button type="button" class="btn-secondary" id="btn-cancel-import-modal">Batal</button>
          <button type="submit" class="btn-primary">Mulai Import</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    (function () {
      const modal = document.getElementById('contact-modal');
      const importModal = document.getElementById('import-modal');
      const form = document.getElementById('contact-form');
      const methodInput = document.getElementById('contact-form-method');
      const titleEl = document.getElementById('contact-modal-title');
      const closeModal = () => modal?.classList.remove('open');
      const closeImport = () => importModal?.classList.remove('open');

      document.getElementById('btn-add-contact')?.addEventListener('click', () => {
        titleEl.textContent = 'Tambah Kontak';
        form.action = '{{ route('contacts.store') }}';
        methodInput.value = 'POST';
        form.reset();
        document.querySelectorAll('.cf-cat-cb').forEach((cb) => { cb.checked = false; });
        modal.classList.add('open');
      });

      document.getElementById('btn-import-contacts')?.addEventListener('click', () => {
        importModal?.classList.add('open');
      });

      document.querySelectorAll('.btn-edit-contact').forEach((btn) => {
        btn.addEventListener('click', () => {
          const data = JSON.parse(btn.dataset.contact || '{}');
          titleEl.textContent = 'Edit Kontak';
          form.action = btn.dataset.url;
          methodInput.value = 'PUT';
          document.getElementById('cf-email').value = data.email || '';
          document.getElementById('cf-name').value = data.name || '';
          document.getElementById('cf-organization').value = data.organization || '';
          document.getElementById('cf-position').value = data.position || '';
          document.getElementById('cf-phone').value = data.phone || '';
          document.getElementById('cf-notes').value = data.notes || '';
          const catIds = (data.categories || []).map((c) => String(c.id));
          document.querySelectorAll('.cf-cat-cb').forEach((cb) => {
            cb.checked = catIds.includes(String(cb.value));
          });
          modal.classList.add('open');
        });
      });

      document.getElementById('btn-close-contact-modal')?.addEventListener('click', closeModal);
      document.getElementById('btn-cancel-contact-modal')?.addEventListener('click', closeModal);
      modal?.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });

      document.getElementById('btn-close-import-modal')?.addEventListener('click', closeImport);
      document.getElementById('btn-cancel-import-modal')?.addEventListener('click', closeImport);
      importModal?.addEventListener('click', (e) => { if (e.target === importModal) closeImport(); });
    })();
  </script>
@endsection
