<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>{{ $jenis }} — {{ $kelasJudul }}</title>
@include('cetak._style')
</head>
<body>
@foreach ($halaman as $data)
  @include('cetak._raport', array_merge($data, ['pageBreak' => ! $loop->last]))
@endforeach
</body>
</html>
