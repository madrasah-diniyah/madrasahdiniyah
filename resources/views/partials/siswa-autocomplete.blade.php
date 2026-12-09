{{-- Autocomplete nama siswa. Parameter: $kelasSelector (opsional), $pilihLabel, $siswaId, $nama --}}
@once
  @push('head')<link rel="stylesheet" href="{{ asset('css/siswa-autocomplete.css') }}">@endpush
@endonce
<div class="ac-wrap" data-siswa-ac data-url="{{ route('siswa.cari') }}" data-kelas="{{ $kelasSelector ?? '' }}">
  <div class="ac-row">
    <input type="text" data-ac-input autocomplete="off" placeholder="Ketik sebagian nama siswa, contoh: na" value="{{ $nama ?? '' }}">
    <input type="hidden" name="siswa_id" data-ac-id value="{{ $siswaId ?? '' }}">
    <button type="button" class="btn btn-outline" data-ac-pick>{{ $pilihLabel ?? 'Pilih Siswa' }}</button>
  </div>
  <div class="ac-list" data-ac-list></div>
  <div class="ac-selected" data-ac-info></div>
</div>
