@extends('layouts.app')

@section('title', 'Manajemen Akun')
@section('greet-title', 'Akun')
@section('greet-sub', 'Kelola akun pengguna yang dapat mengakses sistem.')

@section('content')
  <div class="page-header">
    <div><h2>Manajemen Akun</h2><p>Kelola akun pengguna yang dapat mengakses sistem.</p></div>
    <button class="btn btn-primary" type="button" data-open-modal="modalAddAccount">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>Tambah Akun
    </button>
  </div>

  @if ($errors->any())
    <div style="background:#FDECEC;border:1px solid #F3C4C4;color:#9B2C2C;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:13px;">
      <strong>Akun belum tersimpan:</strong>
      <ul style="margin:6px 0 0 18px;padding:0;">
        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
      </ul>
    </div>
  @endif

  <form method="GET" action="{{ route('akun.index') }}" class="toolbar">
    <div class="search-box">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="6.5"/><path d="m20.5 20.5-4.3-4.3"/></svg>
      <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, username, atau email..." onchange="this.form.submit()">
    </div>
    <select class="select-filter" name="role" onchange="this.form.submit()">
      <option value="Semua" {{ $roleFilter === 'Semua' ? 'selected' : '' }}>Semua Role</option>
      @foreach ($roleList as $value => $label)
        <option value="{{ $value }}" {{ $roleFilter === $value ? 'selected' : '' }}>{{ $label }}</option>
      @endforeach
    </select>
    <select class="select-filter" name="status" onchange="this.form.submit()">
      <option value="Semua" {{ $statusFilter === 'Semua' ? 'selected' : '' }}>Semua Status</option>
      @foreach ($statusList as $s)
        <option value="{{ $s }}" {{ $statusFilter === $s ? 'selected' : '' }}>{{ $s }}</option>
      @endforeach
    </select>
  </form>

  <div class="panel">
    <table>
      <thead>
        <tr>
          <th style="width:48px;">No</th>
          <th>Nama</th>
          <th>Username / Email</th>
          <th>Role</th>
          <th>Status</th>
          <th style="text-align:right;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($accounts as $i => $a)
          <tr>
            <td>{{ $i + 1 }}</td>
            <td class="student-name">{{ $a->name }}</td>
            <td>
              <div>{{ $a->username }}</div>
              <div style="font-size:12px;color:var(--secondary-text, #71847C);">{{ $a->email }}</div>
            </td>
            <td>
              <div>{{ $roleList[$a->role] ?? $a->role }}</div>
              @if ($a->role === 'wali_murid')
                <div style="font-size:12px;color:var(--secondary-text, #71847C);">{{ $a->kelasDitugaskan?->nama ?? 'Belum ada kelas' }}</div>
              @endif
            </td>
            <td>
              @if ($a->status === 'Aktif')
                <span class="badge badge-green"><span class="badge-dot-i"></span>Aktif</span>
              @else
                <span class="badge badge-gray"><span class="badge-dot-i"></span>Nonaktif</span>
              @endif
            </td>
            <td>
              <div class="row-actions">
                <button type="button" title="Edit" data-open-modal="modalEditAccount{{ $a->id }}">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4L18.5 9.5a2.1 2.1 0 0 0-3-3L5 17v3z"/></svg>
                </button>
                <button type="button" class="danger" title="Hapus" data-open-modal="modalDeleteAccount{{ $a->id }}">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7h14"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/><path d="M6.5 7 7.3 19a2 2 0 0 0 2 1.8h5.4a2 2 0 0 0 2-1.8L17.5 7"/></svg>
                </button>
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="6"><div class="empty-state"><p>Belum ada akun terdaftar</p></div></td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
@endsection

@section('modals')

  <div class="modal-backdrop" id="modalAddAccount">
    <div class="modal">
      <div class="modal-head"><h3>Tambah Akun</h3><button type="button" class="modal-close" data-close-modal>&times;</button></div>
      <form method="POST" action="{{ route('akun.store') }}">
        @csrf
        <input type="hidden" name="_modal" value="modalAddAccount">
        <div class="form-grid">
          <div class="field full"><label>Nama</label><input name="name" placeholder="Masukkan nama lengkap" value="{{ old('_modal') === 'modalAddAccount' ? old('name') : '' }}" required></div>
          <div class="field"><label>Username</label><input name="username" placeholder="Masukkan username" value="{{ old('_modal') === 'modalAddAccount' ? old('username') : '' }}" required></div>
          <div class="field"><label>Email</label><input type="email" name="email" placeholder="Masukkan email" value="{{ old('_modal') === 'modalAddAccount' ? old('email') : '' }}" required></div>
          <div class="field full">
            <label>Password</label>
            <div class="password-field">
              <input type="password" name="password" id="passwordAdd" placeholder="Masukkan password" required minlength="6">
              <button type="button" class="eye-toggle" data-toggle-password="passwordAdd" aria-label="Tampilkan password">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.7"/></svg>
              </button>
            </div>
          </div>
          <div class="field"><label>Role</label>
            <select name="role" id="roleAdd" required>
              <option value="">Pilih Role</option>
              @foreach ($roleList as $value => $label)
                <option value="{{ $value }}" {{ '+G+' && old('role') === $value ? 'selected' : '' }}>{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div class="field"><label>Status</label>
            <select name="status">
              @foreach ($statusList as $s)
                <option {{ '+G+' && old('status') === $s ? 'selected' : '' }}>{{ $s }}</option>
              @endforeach
            </select>
          </div>
          <div class="field full" id="kelasFieldAdd" style="display:none;">
            <label>Kelas</label>
            <select name="kelas_id" id="kelasSelectAdd">
              <option value="">Pilih Kelas</option>
              @foreach ($kelasList as $kl)
                @php $dipakai = $kl->punyaWaliAktif(); @endphp
                <option value="{{ $kl->id }}" {{ $dipakai ? 'disabled' : '' }} {{ (string) old('kelas_id') === (string) $kl->id && old('_modal') === 'modalAddAccount' ? 'selected' : '' }}>{{ $kl->nama }}{{ $dipakai ? ' — sudah ada wali: ' . $kl->wali->name : '' }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="modal-foot">
          <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
          <button type="submit" class="btn btn-primary">Simpan Akun</button>
        </div>
      </form>
    </div>
  </div>

  @foreach ($accounts as $a)
    <div class="modal-backdrop" id="modalEditAccount{{ $a->id }}">
      <div class="modal">
        <div class="modal-head"><h3>Edit Akun</h3><button type="button" class="modal-close" data-close-modal>&times;</button></div>
        <form method="POST" action="{{ route('akun.update', $a) }}">
          @csrf @method('PUT')
          <input type="hidden" name="_modal" value="modalEditAccount{{ $a->id }}">
          <div class="form-grid">
            <div class="field full"><label>Nama</label><input name="name" value="{{ $a->name }}" required></div>
            <div class="field"><label>Username</label><input name="username" value="{{ $a->username }}" required></div>
            <div class="field"><label>Email</label><input type="email" name="email" value="{{ $a->email }}" required></div>
            <div class="field full">
              <label>Password Baru (opsional)</label>
              <div class="password-field">
                <input type="password" name="password" id="passwordEdit{{ $a->id }}" placeholder="Kosongkan jika tidak ingin mengubah password" minlength="6">
                <button type="button" class="eye-toggle" data-toggle-password="passwordEdit{{ $a->id }}" aria-label="Tampilkan password">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.7"/></svg>
                </button>
              </div>
            </div>
            <div class="field"><label>Role</label>
              <select name="role" id="roleEdit{{ $a->id }}" required>
                @foreach ($roleList as $value => $label)
                  <option value="{{ $value }}" {{ $a->role === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <div class="field"><label>Status</label>
              <select name="status">
                @foreach ($statusList as $s)
                  <option {{ $a->status === $s ? 'selected' : '' }}>{{ $s }}</option>
                @endforeach
              </select>
            </div>
            <div class="field full" id="kelasFieldEdit{{ $a->id }}" style="{{ $a->role === 'wali_murid' ? '' : 'display:none;' }}">
              <label>Kelas</label>
              <select name="kelas_id" id="kelasSelectEdit{{ $a->id }}">
                <option value="">Pilih Kelas</option>
                @foreach ($kelasList as $kl)
                  @php
                    $milikSendiri = (int) $kl->wali_user_id === (int) $a->id;
                    $dipakai = $kl->punyaWaliAktif() && ! $milikSendiri;
                    $dipilih = old('_modal') === 'modalEditAccount' . $a->id ? (string) old('kelas_id') === (string) $kl->id : $milikSendiri;
                  @endphp
                  <option value="{{ $kl->id }}" {{ $dipakai ? 'disabled' : '' }} {{ $dipilih ? 'selected' : '' }}>{{ $kl->nama }}{{ $dipakai ? ' — sudah ada wali: ' . $kl->wali->name : '' }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="modal-foot">
            <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
            <button type="submit" class="btn btn-primary">Simpan</button>
          </div>
        </form>
      </div>
    </div>

    <div class="modal-backdrop" id="modalDeleteAccount{{ $a->id }}">
      <div class="modal" style="max-width:420px;">
        <div class="modal-head"><h3>Hapus Akun?</h3><button type="button" class="modal-close" data-close-modal>&times;</button></div>
        <div style="padding:4px 0 20px;font-size:13.5px;color:var(--secondary-text, #71847C);">
          Apakah Anda yakin ingin menghapus akun <strong style="color:var(--text-color,#174C3A);">{{ $a->name }}</strong>? Tindakan ini tidak dapat dibatalkan.
        </div>
        <form method="POST" action="{{ route('akun.destroy', $a) }}">
          @csrf @method('DELETE')
          <div class="modal-foot">
            <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
            <button type="submit" class="btn btn-primary" style="background:#C23F3F;">Hapus</button>
          </div>
        </form>
      </div>
    </div>
  @endforeach

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      document.querySelectorAll('[data-open-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const modal = document.getElementById(btn.getAttribute('data-open-modal'));
          if (modal) modal.classList.add('show');
        });
      });

      document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const backdrop = btn.closest('.modal-backdrop');
          if (backdrop) backdrop.classList.remove('show');
        });
      });

      document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
        backdrop.addEventListener('click', (e) => {
          if (e.target === backdrop) backdrop.classList.remove('show');
        });
      });

      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
          document.querySelectorAll('.modal-backdrop.show').forEach((b) => b.classList.remove('show'));
        }
      });

      document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const input = document.getElementById(btn.getAttribute('data-toggle-password'));
          if (!input) return;
          const isHidden = input.type === 'password';
          input.type = isHidden ? 'text' : 'password';
          btn.classList.toggle('active', isHidden);
        });
      });

      // Tampilkan field Kelas hanya kalau Role yang dipilih adalah Wali Murid
      // Kelas wajib (tepat satu) bila role Wali Kelas & status Aktif; disembunyikan untuk role lain.
      function setupKelasToggle(roleSelectId, kelasFieldId, kelasSelectId) {
        const roleSelect = document.getElementById(roleSelectId);
        const kelasField = document.getElementById(kelasFieldId);
        const kelasSelect = document.getElementById(kelasSelectId);
        if (!roleSelect || !kelasField) return;
        const statusSelect = roleSelect.closest('form').querySelector('select[name="status"]');

        function toggle() {
          const wali = roleSelect.value === 'wali_murid';
          kelasField.style.display = wali ? 'block' : 'none';
          if (kelasSelect) {
            kelasSelect.required = wali && (!statusSelect || statusSelect.value === 'Aktif');
            if (!wali) kelasSelect.value = '';
          }
        }

        roleSelect.addEventListener('change', toggle);
        if (statusSelect) statusSelect.addEventListener('change', toggle);
        toggle();
      }

      setupKelasToggle('roleAdd', 'kelasFieldAdd', 'kelasSelectAdd');
      @foreach ($accounts as $a)
        setupKelasToggle('roleEdit{{ $a->id }}', 'kelasFieldEdit{{ $a->id }}', 'kelasSelectEdit{{ $a->id }}');
      @endforeach

      // Bila validasi server gagal, buka kembali modal yang sedang diisi.
      @if ($errors->any() && old('_modal'))
        const balik = document.getElementById(@json(old('_modal')));
        if (balik) balik.classList.add('show');
      @endif
    });
  </script>
@endsection
