<style>
  @font-face { font-family: 'Carlito'; font-style: normal; font-weight: normal; src: url('{{ str_replace(chr(92), '/', public_path('fonts/Carlito-Regular.ttf')) }}') format('truetype'); }
  @font-face { font-family: 'Carlito'; font-style: normal; font-weight: bold; src: url('{{ str_replace(chr(92), '/', public_path('fonts/Carlito-Bold.ttf')) }}') format('truetype'); }

  /* Margin halaman diatur oleh .page (bukan @page) supaya hasilnya sama di semua versi dompdf */
  @page { margin: 0; }
  html, body { margin: 0; padding: 0; }
  body { font-family: 'Carlito', Helvetica, Arial, sans-serif; font-size: 11pt; color: #000; }
  .page { padding: 20pt 30pt 0 30pt; }

  /* Lebar kolom ditentukan baris pengukur (.wr) di awal tiap tabel */
  table { border-collapse: collapse; width: 100%; table-layout: fixed; }
  td, th { padding: 0; margin: 0; }
  table tr.wr td { border: 0 !important; padding: 0 !important; height: 0 !important; font-size: 1pt !important; line-height: 0 !important; }

  .kop { width: 100%; display: block; }
  .judul { text-align: center; font-weight: bold; font-size: 12pt; line-height: 16pt; margin: 6pt 0 7pt 0; }

  /* line-height selalu >= 1.25 x ukuran huruf supaya tulisan tidak tertimpa garis tabel */
  .info td { font-size: 11pt; line-height: 14pt; height: 16pt; padding: 1pt 0; vertical-align: middle; }

  .grid td, .grid th { border: 0.6pt solid #000; font-size: 10pt; line-height: 13pt; height: 16pt; padding: 1pt 4pt; vertical-align: middle; }
  .grid th { background: #FFFF00; font-weight: bold; text-align: center; }
  .ctr { text-align: center; }
  .kiri { padding-left: 7pt !important; text-align: left; }
  .b { font-weight: bold; }
  /* selektor lebih kuat dari .grid td, kalau tidak ukuran 7pt ini tertimpa 10pt */
  .grid td.desk { font-size: 7pt; line-height: 9pt; text-align: left; padding: 1pt 3pt !important; }

  .gap { height: 6pt; line-height: 6pt; font-size: 1pt; }
  .sign td { font-size: 11pt; vertical-align: top; line-height: 15pt; padding: 0; }
</style>
