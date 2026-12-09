@extends('layouts.app')

@section('title', 'Kegiatan')
@section('greet-title', 'Kegiatan')
@section('greet-sub', 'Catat kegiatan dan agenda madrasah.')

@section('content')
  <div class="page-header">
    <div><h2>Kegiatan</h2><p>Catat kegiatan dan agenda santri Madrasah Diniyah.</p></div>
    <button class="btn btn-primary" type="button" data-open-modal="modalAddKegiatan">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>Tambah Kegiatan
    </button>
  </div>

  <div class="panel">
    <table>
      <thead><tr><th>Nama Kegiatan</th><th>Tanggal</th><th>Kelas</th><th>Keterangan</th><th style="text-align:right;">Aksi</th></tr></thead>
      <tbody>
        @forelse ($kegiatans as $k)
          <tr>
            <td class="student-name">{{ $k->nama }}</td>
            <td>{{ $k->tanggal->translatedFormat('d F Y') }}</td>
            <td>{{ $k->kelas }}</td>
            <td style="color:var(--text-mid);">{{ $k->keterangan ?: '-' }}</td>
            <td>
              <div class="row-actions">
                <form method="POST" action="{{ route('kegiatan.destroy', $k) }}" data-confirm-delete="Hapus kegiatan {{ $k->nama }}?">
                  @csrf @method('DELETE')
                  <button type="submit" class="danger" title="Hapus">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7h14"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/><path d="M6.5 7 7.3 19a2 2 0 0 0 2 1.8h5.4a2 2 0 0 0 2-1.8L17.5 7"/></svg>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="5"><div class="empty-state"><p>Belum ada kegiatan</p></div></td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
@endsection

@section('modals')
  <div class="modal-backdrop" id="modalAddKegiatan">
    <div class="modal">
      <div class="modal-head"><h3>Tambah Kegiatan</h3><button type="button" class="modal-close" data-close-modal>&times;</button></div>
      <form method="POST" action="{{ route('kegiatan.store') }}">
        @csrf
        <div class="form-grid">
          <div class="field full"><label>Nama Kegiatan</label><input name="nama" placeholder="Contoh: Khataman Al-Qur'an" required></div>
          <div class="field"><label>Tanggal</label><input type="date" name="tanggal" required></div>
          <div class="field"><label>Kelas</label>
            <select name="kelas">@foreach ($kelasList as $k)<option>{{ $k }}</option>@endforeach</select>
          </div>
          <div class="field full"><label>Keterangan</label><textarea name="keterangan" placeholder="Deskripsi singkat kegiatan"></textarea></div>
        </div>
        <div class="modal-foot">
          <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
          <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </div>
  </div>
@endsection
