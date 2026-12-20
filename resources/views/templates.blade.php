@extends('layouts.app')

@section('title', 'Template Email — Mail Damai Jaya')
@section('page_title', 'Template Email')
@section('page_subtitle', 'Kelola template pesan siap pakai dengan variabel dinamis untuk kirim email massal')

@push('styles')
<style>
  .tpl-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 16px;
  }
  @media (max-width: 720px) {
    .tpl-stats { grid-template-columns: 1fr; }
  }
  .tpl-stat-card {
    padding: 14px 16px;
    display: flex;
    flex-direction: column;
    gap: 2px;
  }
  .tpl-stat-label {
    font-size: 12px;
    font-weight: 600;
    color: var(--muted-text, #64748b);
  }
  .tpl-stat-value {
    font-size: 22px;
    font-weight: 800;
    color: var(--heading, #0f172a);
    letter-spacing: -0.4px;
  }
  .tpl-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 14px;
  }
  .tpl-card {
    padding: 18px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
  }
  .tpl-card:hover {
    border-color: #cbd5e1;
    box-shadow: 0 6px 20px rgba(15, 23, 42, 0.06);
  }
  .tpl-var-chip {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 6px;
    background: #fff3eb;
    color: #c2410c;
    font-family: var(--font-mono, monospace);
    font-size: 11px;
    font-weight: 600;
  }
</style>
@endpush

@section('content')
  @php
    $varNames = ['nama', 'organisasi', 'email', 'jabatan', 'telepon', 'tanggal'];
  @endphp

  <!-- Summary Stats -->
  <div class="tpl-stats">
    <div class="card tpl-stat-card">
      <span class="tpl-stat-label">Total Template</span>
      <span class="tpl-stat-value">{{ $templates->count() }}</span>
    </div>
    <div class="card tpl-stat-card">
      <span class="tpl-stat-label">Variabel Tersedia</span>
      <span class="tpl-stat-value">{{ count($varNames) }}</span>
    </div>
    <div class="card tpl-stat-card">
      <span class="tpl-stat-label">Otomatis Terisi</span>
      <span class="tpl-stat-value" style="font-size:15px;padding-top:4px;font-weight:700;color:#047857;">Dari Database Email</span>
    </div>
  </div>

  <!-- Toolbar -->
  <div class="card" style="padding:14px 16px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;font-size:12.5px;color:#475569;">
      <span style="font-weight:600;margin-right:2px;">Variabel:</span>
      @foreach ($varNames as $v)
        <span class="tpl-var-chip">@{{ {{ $v }} }}</span>
      @endforeach
    </div>

    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
      <input type="text" id="tpl-search" class="field-control" placeholder="Cari template..." style="width:200px;height:36px;font-size:12.5px;" />
      <button type="button" class="btn-primary" id="btn-add-template" style="height:36px;padding:0 16px;font-size:12.5px;">+ Buat Template</button>
    </div>
  </div>

  <!-- Template Cards -->
  <div class="tpl-grid" id="tpl-grid">
    @forelse ($templates as $tpl)
      <div class="card tpl-card" data-search="{{ strtolower($tpl->name.' '.$tpl->subject.' '.$tpl->body) }}">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
          <div style="min-width:0;">
            <h3 style="margin:0;font-size:15px;font-weight:700;color:var(--heading);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $tpl->name }}</h3>
            <div style="font-size:11.5px;color:var(--muted-text);margin-top:2px;">
              Diperbarui {{ $tpl->updated_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
            </div>
          </div>
          <div style="display:flex;gap:6px;flex-shrink:0;">
            <button
              type="button"
              class="btn-secondary btn-edit-template"
              style="height:30px;padding:0 10px;font-size:12px;"
              data-tpl='@json($tpl)'
              data-url="{{ route('templates.update', $tpl) }}"
            >Edit</button>
            <form method="POST" action="{{ route('templates.destroy', $tpl) }}" data-confirm="Hapus template {{ $tpl->name }}?" style="margin:0;">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn-secondary" style="height:30px;padding:0 10px;font-size:12px;color:#b91c1c;border-color:#fecaca;">Hapus</button>
            </form>
          </div>
        </div>

        <div style="padding:8px 10px;border-radius:8px;background:#f8fafc;border:1px solid #eef2f6;font-size:12.5px;color:#334155;">
          <span style="color:#64748b;font-weight:600;">Subjek:</span> {{ $tpl->subject }}
        </div>

        <div style="font-size:12.5px;color:#475569;white-space:pre-line;line-height:1.55;max-height:105px;overflow:hidden;">{{ $tpl->body }}</div>
      </div>
    @empty
      <div class="card" style="padding:48px 24px;text-align:center;color:var(--muted-text);grid-column:1 / -1;">
        <div style="font-size:15px;font-weight:700;color:#334155;margin-bottom:6px;">Belum ada template email</div>
        <div style="font-size:13px;margin-bottom:16px;">Buat template email dengan variabel dinamis agar kirim email ke banyak kontak menjadi lebih cepat.</div>
        <button type="button" class="btn-primary" id="btn-empty-add-template" style="height:36px;padding:0 18px;">+ Buat Template Pertama</button>
      </div>
    @endforelse
  </div>

  <!-- Add / Edit Template Modal -->
  <div class="modal-backdrop" id="template-modal" role="dialog" aria-modal="true">
    <div class="modal-card" style="max-width:620px;width:100%;">
      <div class="modal-head">
        <h3 id="template-modal-title" style="margin:0;font-size:16px;font-weight:700;">Buat Template Email</h3>
        <button type="button" class="btn-secondary" id="btn-close-template-modal" style="height:30px;padding:0 10px;font-size:12px;">Tutup</button>
      </div>
      <form method="POST" action="{{ route('templates.store') }}" id="template-form" style="padding:18px 20px;display:flex;flex-direction:column;gap:12px;">
        @csrf
        <input type="hidden" name="_method" id="template-form-method" value="POST" />

        <div style="display:flex;flex-direction:column;gap:5px;">
          <label style="font-size:12.5px;font-weight:600;">Nama Template</label>
          <input type="text" name="name" id="tf-name" class="field-control" placeholder="Contoh: Undangan Rapat" required />
        </div>

        <div style="display:flex;flex-direction:column;gap:5px;">
          <label style="font-size:12.5px;font-weight:600;">Subjek</label>
          <input type="text" name="subject" id="tf-subject" class="field-control" placeholder="Contoh: Undangan untuk @{{organisasi}}" required />
        </div>

        <div style="display:flex;flex-direction:column;gap:6px;">
          <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;">
            <label style="font-size:12.5px;font-weight:600;">Isi Pesan</label>
            <div style="display:flex;gap:4px;flex-wrap:wrap;">
              @foreach ($varNames as $v)
                <button type="button" class="btn-secondary btn-insert-var" data-var="{{ '{'.'{'.$v.'}'.'}' }}" style="height:24px;padding:0 8px;font-size:11px;">+ {{ $v }}</button>
              @endforeach
            </div>
          </div>
          <textarea name="body" id="tf-body" rows="9" class="field-control" placeholder="Yth. @{{nama}} dari @{{organisasi}},..." required style="resize:vertical;font-family:inherit;line-height:1.55;padding:10px 12px;"></textarea>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:4px;">
          <button type="button" class="btn-secondary" id="btn-cancel-template-modal">Batal</button>
          <button type="submit" class="btn-primary">Simpan Template</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    (function () {
      const modal = document.getElementById('template-modal');
      const form = document.getElementById('template-form');
      const methodInput = document.getElementById('template-form-method');
      const titleEl = document.getElementById('template-modal-title');
      const bodyEl = document.getElementById('tf-body');
      const searchEl = document.getElementById('tpl-search');
      const closeModal = () => modal?.classList.remove('open');

      const openCreate = () => {
        titleEl.textContent = 'Buat Template Email';
        form.action = '{{ route('templates.store') }}';
        methodInput.value = 'POST';
        form.reset();
        modal.classList.add('open');
      };

      document.getElementById('btn-add-template')?.addEventListener('click', openCreate);
      document.getElementById('btn-empty-add-template')?.addEventListener('click', openCreate);

      document.querySelectorAll('.btn-edit-template').forEach((btn) => {
        btn.addEventListener('click', () => {
          const data = JSON.parse(btn.dataset.tpl || '{}');
          titleEl.textContent = 'Edit Template Email';
          form.action = btn.dataset.url;
          methodInput.value = 'PUT';
          document.getElementById('tf-name').value = data.name || '';
          document.getElementById('tf-subject').value = data.subject || '';
          bodyEl.value = data.body || '';
          modal.classList.add('open');
        });
      });

      document.querySelectorAll('.btn-insert-var').forEach((btn) => {
        btn.addEventListener('click', () => {
          const token = btn.dataset.var || '';
          const start = bodyEl.selectionStart || bodyEl.value.length;
          const end = bodyEl.selectionEnd || bodyEl.value.length;
          bodyEl.value = bodyEl.value.slice(0, start) + token + bodyEl.value.slice(end);
          bodyEl.focus();
          bodyEl.selectionStart = bodyEl.selectionEnd = start + token.length;
        });
      });

      searchEl?.addEventListener('input', () => {
        const q = (searchEl.value || '').trim().toLowerCase();
        document.querySelectorAll('#tpl-grid .tpl-card').forEach((card) => {
          card.style.display = !q || (card.dataset.search || '').includes(q) ? 'flex' : 'none';
        });
      });

      document.getElementById('btn-close-template-modal')?.addEventListener('click', closeModal);
      document.getElementById('btn-cancel-template-modal')?.addEventListener('click', closeModal);
      modal?.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    })();
  </script>
@endsection
