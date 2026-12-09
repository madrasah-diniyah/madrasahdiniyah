@extends('layouts.app')

@section('title', 'Kelas')
@section('greet-title', 'Kelas')
@section('greet-sub', 'Kelola kelas Madrasah Diniyah (A = putra, B = putri).')

@section('content')
  <div class="page-header">
    <div><h2>Kelas</h2><p>Daftar kelas I sampai VIII Diniyah, kelompok A (putra) dan B (putri).</p></div>
    <button class="btn btn-primary" type="button" data-open-modal="modalAddKelas">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>Tambah Kelas
    </button>
  </div>

  @if ($errors->any())
    <div class="panel pad-all" style="border-color:#e0a4a4;margin-bottom:14px;">
      @foreach ($errors->all() as $e)<div style="color:#b42318;font-size:13.4px;">{{ $e }}</div>@endforeach
    </div>
  @endif

  <div class="panel">
    <table>
      <thead><tr><th>Nama Kelas</th><th>Tingkat</th><th>Kelompok</th><th>Jenis Kelamin</th><th>Jumlah Siswa</th><th style="text-align:right;">Aksi</th></tr></thead>
      <tbody>
        @forelse ($kelasList as $k)
          <tr>
            <td class="student-name">{{ $k->nama }}</td>
            <td>{{ $k->tingkat }}</td>
            <td>{{ $k->rombel }}</td>
            <td>{{ $k->jenis_kelamin }}</td>
            <td>{{ $k->siswas_count }}</td>
            <td>
              <div class="row-actions">
                <button type="button" title="Edit" data-open-modal="modalEditKelas{{ $k->id }}">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/></svg>
                </button>
                <form method="POST" action="{{ route('kelas.destroy', $k) }}" data-confirm-delete="Hapus kelas {{ $k->nama }}?">
                  @csrf @method('DELETE')
                  <button type="submit" class="danger" title="Hapus">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7h14"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/><path d="M6.5 7 7.3 19a2 2 0 0 0 2 1.8h5.4a2 2 0 0 0 2-1.8L17.5 7"/></svg>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="6"><div class="empty-state"><p>Belum ada kelas</p></div></td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
@endsection

@section('modals')
  @foreach ([null, ...$kelasList->all()] as $k)
    @php $isNew = $k === null; $id = $isNew ? 'modalAddKelas' : 'modalEditKelas'.$k->id; @endphp
    <div class="modal-backdrop" id="{{ $id }}">
      <div class="modal">
        <div class="modal-head"><h3>{{ $isNew ? 'Tambah Kelas' : 'Edit Kelas' }}</h3><button type="button" class="modal-close" data-close-modal>&times;</button></div>
        <form method="POST" action="{{ $isNew ? route('kelas.store') : route('kelas.update', $k) }}" data-kelas-form>
          @csrf
          @unless ($isNew) @method('PUT') @endunless
          <div class="form-grid">
            <div class="field full"><label>Nama Kelas</label>
              <input name="nama" required value="{{ $isNew ? '' : $k->tingkat }}" placeholder="Contoh: X Diniyah">
            </div>
            <div class="field full"><label>Kelompok</label>
              <select name="rombel" required>
                @foreach ($rombelList as $r)<option value="{{ $r }}" {{ !$isNew && $k->rombel === $r ? 'selected' : '' }}>{{ $r }} ({{ $r === 'A' ? 'Putra' : 'Putri' }})</option>@endforeach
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
  @endforeach

@endsection
