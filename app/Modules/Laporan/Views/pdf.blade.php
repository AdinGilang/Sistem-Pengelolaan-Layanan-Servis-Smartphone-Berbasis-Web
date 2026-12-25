<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  /* Pengaturan "*" di atas ikut menghapus margin halaman DomPDF. */
  html { margin: 10mm; }
  body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; color: #1a1f36; background: #fff; }

  .header { background: #1a1f36; color: #fff; padding: 18px 24px; margin-bottom: 20px; border-radius: 8px; }
  .header h1 { font-size: 18px; font-weight: 700; letter-spacing: -0.5px; }
  .header p  { font-size: 12px; color: rgba(255,255,255,0.65); margin-top: 3px; }
  .header .badge {
    display: inline-block;
    background: #3049b8;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 6px;
    margin-top: 6px;
  }

  /* DomPDF tidak mengenal flexbox, jadi keempat kotak disejajarkan sebagai
     sel tabel. */
  .stats { display: table; width: 100%; table-layout: fixed; border-collapse: separate; border-spacing: 12px 0; margin-bottom: 20px; }
  .stat-box {
    display: table-cell;
    border: 1.5px solid #e8eaf0;
    border-radius: 8px;
    padding: 12px 14px;
    text-align: center;
  }
  .stat-box .label { font-size: 11px; font-weight: 700; color: #5c6580; }
  .stat-box .value { font-size: 26px; font-weight: 700; color: #1a1f36; margin-top: 2px; }
  .stat-box .sub   { font-size: 11px; color: #5c6580; margin-top: 2px; }

  /* Lebar kolom dikunci supaya nama tanpa spasi tidak mendorong kolom
     biaya dan total keluar dari kertas. */
  table { width: 100%; table-layout: fixed; border-collapse: collapse; font-size: 11px; }
  th, td { word-wrap: break-word; }
  thead tr { background: #1a1f36; color: #fff; }
  thead th { padding: 9px 10px; text-align: left; font-size: 11px; font-weight: 700; }
  thead th.right { text-align: right; }

  tbody tr:nth-child(even) { background: #f7f8fc; }
  tbody tr { border-bottom: 1px solid #f0f2f7; }
  tbody td { padding: 9px 10px; color: #1a1f36; }
  tbody td.right { text-align: right; }
  tbody td.muted { color: #5c6580; }

  .badge-status {
    display: inline-block;
    font-size: 11px;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 20px;
  }
  .badge-menunggu { background: #f6ebe3; color: #92400e; }
  .badge-proses   { background: #ede6fb; color: #6d28d9; }
  .badge-selesai  { background: #e4f0e9;  color: #166534; }

  tfoot tr { background: #f0f2f7; }
  tfoot td { padding: 10px; font-weight: 700; font-size: 12px; }
  tfoot td.right { text-align: right; color: #166534; }

  .footer { margin-top: 20px; text-align: right; font-size: 11px; color: #5c6580; }
</style>
</head>
<body>

  {{-- HEADER --}}
  <div class="header">
    <h1>Laporan Servis</h1>
    <p>Phone Repair, dicetak {{ now()->translatedFormat('d F Y, H:i') }}</p>
    <span class="badge">{{ $namaBulan }} {{ $tahun }}</span>
  </div>

  {{-- STAT BOXES --}}
  <div class="stats">
    <div class="stat-box">
      <div class="label">Total Servis</div>
      <div class="value">{{ $totalServis }}</div>
      <div class="sub">{{ $namaBulan }} {{ $tahun }}</div>
    </div>
    <div class="stat-box">
      <div class="label">Menunggu</div>
      <div class="value">{{ $totalMenunggu }}</div>
      <div class="sub">Belum ditangani</div>
    </div>
    <div class="stat-box">
      <div class="label">Proses</div>
      <div class="value">{{ $totalProses }}</div>
      <div class="sub">Sedang dikerjakan</div>
    </div>
    <div class="stat-box">
      <div class="label">Pendapatan</div>
      <div class="value" style="font-size:16px;">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</div>
      <div class="sub">Dari servis selesai</div>
    </div>
  </div>

  {{-- TABLE --}}
  @if($data->isEmpty())
    <p style="text-align:center;color:#5c6580;padding:32px 0;">Tidak ada data untuk periode ini.</p>
  @else
    <table>
      <thead>
        <tr>
          <th style="width:4%;">No</th>
          <th style="width:15%;">Kode</th>
          <th style="width:20%;">Pelanggan</th>
          <th style="width:26%;">Kerusakan</th>
          <th style="width:11%;">Status</th>
          <th class="right" style="width:14%;">Biaya</th>
          <th style="width:10%;">Tanggal</th>
        </tr>
      </thead>
      <tbody>
        @foreach($data as $i => $item)
          @php
            $badgeClass = match($item->status) {
              'Menunggu' => 'badge-menunggu',
              'Proses'   => 'badge-proses',
              'Selesai'  => 'badge-selesai',
              default    => '',
            };
          @endphp
          <tr>
            <td class="muted">{{ $i + 1 }}</td>
            <td><span style="font-weight:700;color:#3049b8;">{{ $item->kode_unik }}</span></td>
            <td style="font-weight:700;">{{ $item->pelanggan }}</td>
            <td class="muted">{{ Str::limit($item->kerusakan, 35) }}</td>
            <td><span class="badge-status {{ $badgeClass }}">{{ $item->status }}</span></td>
            <td class="right">
              @if($item->biaya !== null)
                Rp {{ number_format($item->biaya, 0, ',', '.') }}
              @else
                -
              @endif
            </td>
            <td class="muted">{{ $item->created_at->format('d/m/Y') }}</td>
          </tr>
        @endforeach
      </tbody>
      <tfoot>
        <tr>
          <td colspan="5">Total pendapatan dari servis selesai</td>
          <td class="right">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</td>
          <td></td>
        </tr>
      </tfoot>
    </table>
  @endif

  <div class="footer">
    Phone Repair, laporan {{ $namaBulan }} {{ $tahun }}, {{ now()->format('d/m/Y H:i') }}
  </div>

</body>
</html>