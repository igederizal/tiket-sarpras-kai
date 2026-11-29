<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Eksekutif Sarana & Prasarana</title>
    <style>
        @page { margin: 22mm 16mm 18mm 16mm; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5px; color: #0f172a; }
        .kop { border-bottom: 3px double #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .kop table { width: 100%; border-collapse: collapse; }
        .kop td { vertical-align: middle; }
        .logo { width: 54px; height: 54px; background: #f97316; color: #fff; text-align: center; font-weight: bold; font-size: 20px; line-height: 54px; border-radius: 8px; }
        .kop h1 { margin: 0; font-size: 14px; letter-spacing: .5px; }
        .kop h2 { margin: 2px 0 0; font-size: 11px; font-weight: normal; color: #475569; }
        .title { text-align: center; margin: 14px 0 4px; }
        .title h3 { margin: 0; font-size: 13px; text-transform: uppercase; text-decoration: underline; }
        .title p { margin: 3px 0 0; font-size: 9px; color: #64748b; }
        h4 { font-size: 10px; text-transform: uppercase; background: #0f172a; color: #fff; padding: 4px 6px; margin: 14px 0 6px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 3px 5px; font-size: 8.5px; }
        table.data th { background: #f1f5f9; text-align: left; }
        .stats { width: 100%; border-collapse: collapse; margin-top: 4px; }
        .stats td { width: 25%; padding: 5px; border: 1px solid #cbd5e1; }
        .stats .label { font-size: 8px; text-transform: uppercase; color: #64748b; }
        .stats .value { font-size: 14px; font-weight: bold; }
        .muted { color: #64748b; font-size: 8px; }
        .sign { margin-top: 26px; width: 100%; }
        .sign table { width: 100%; border-collapse: collapse; }
        .sign td { width: 50%; text-align: center; font-size: 9px; padding-top: 4px; }
        .sign .space { height: 52px; }
        .sign .name { font-weight: bold; text-decoration: underline; }
        .page-break { page-break-before: always; }
        .footer { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7.5px; color: #94a3b8; text-align: center; }
    </style>
</head>
<body>
    <div class="footer">
        Dokumen internal PT Kereta Api Indonesia (Persero) - Dibuat {{ $generatedAt }}
    </div>

    <div class="kop">
        <table>
            <tr>
                <td style="width:64px"><div class="logo">KAI</div></td>
                <td>
                    <h1>PT KERETA API INDONESIA (PERSERO)</h1>
                    <h2>Sistem Ticketing Pemeliharaan Sarana dan Prasarana</h2>
                    <h2 style="font-size:9px">Unit: {{ $user->unitKerja?->nama_unit ?? 'Seluruh Unit' }} Â· {{ $user->unitKerja?->wilayah_daop ?? 'Nasional' }}</h2>
                </td>
            </tr>
        </table>
    </div>

    <div class="title">
        <h3>Laporan Eksekutif Pemeliharaan Sarpras</h3>
        <p>Periode {{ $summary['periode'] }} Â· Disusun oleh {{ $user->nama_lengkap }} (NIPP {{ $user->nipp }})</p>
    </div>

    <h4>1. Ringkasan Statistik</h4>
    <table class="stats">
        <tr>
            <td><div class="label">Total Aset</div><div class="value">{{ $summary['total_aset'] }}</div></td>
            <td><div class="label">Kesiapan Operasi</div><div class="value">{{ $summary['kesiapan_total'] }}%</div></td>
            <td><div class="label">Aset Perlu Perbaikan</div><div class="value">{{ $summary['aset_perlu'] }}</div></td>
            <td><div class="label">Aset Afkir</div><div class="value">{{ $summary['aset_afkir'] }}</div></td>
        </tr>
        <tr>
            <td><div class="label">Tiket Aktif</div><div class="value">{{ $summary['tiket_aktif'] }}</div></td>
            <td><div class="label">Critical Aktif</div><div class="value">{{ $summary['tiket_critical_aktif'] }}</div></td>
            <td><div class="label">Tiket Eskalasi</div><div class="value">{{ $summary['tiket_eskalasi'] }}</div></td>
            <td><div class="label">SLA Terlampaui</div><div class="value">{{ $summary['sla_terlampaui'] }}</div></td>
        </tr>
    </table>

    <h4>2. Kesiapan Operasi per Kategori</h4>
    <table class="data">
        <thead>
            <tr><th>Kategori</th><th>Total</th><th>Bagus</th><th>Perlu Perbaikan</th><th>Afkir</th><th>Kesiapan</th></tr>
        </thead>
        <tbody>
            @forelse ($readinessKategori as $row)
                <tr>
                    <td>{{ $row['nama'] }}</td>
                    <td>{{ $row['total'] }}</td>
                    <td>{{ $row['bagus'] }}</td>
                    <td>{{ $row['perlu'] }}</td>
                    <td>{{ $row['afkir'] }}</td>
                    <td>{{ $row['kesiapan'] }}%</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">Belum ada data aset.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if (! empty($readinessRangkaian))
        <h4>3. Kesiapan Operasi per Rangkaian</h4>
        <table class="data">
            <thead>
                <tr><th>Kode Rangkaian</th><th>Total Aset</th><th>Bagus</th><th>Kesiapan</th></tr>
            </thead>
            <tbody>
                @foreach ($readinessRangkaian as $row)
                    <tr>
                        <td>{{ $row['rangkaian'] }}</td>
                        <td>{{ $row['total'] }}</td>
                        <td>{{ $row['bagus'] }}</td>
                        <td>{{ $row['kesiapan'] }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h4>4. Kinerja Teknisi (MTTR)</h4>
    <table class="stats">
        <tr>
            <td><div class="label">MTTR rata-rata</div><div class="value">{{ $mttr['akhir'] }} jam</div></td>
            <td><div class="label">Rata-rata dari laporan</div><div class="value">{{ $mttr['dari_lapor'] }} jam</div></td>
            <td><div class="label">Tercepat</div><div class="value">{{ $mttr['tercepat_jam'] }} jam</div></td>
            <td><div class="label">Sampel tiket selesai</div><div class="value">{{ $mttr['sampel'] }}</div></td>
        </tr>
    </table>

    @if (! empty($topAssets))
        <h4>5. Top 10 Aset Paling Sering Bermasalah</h4>
        <table class="data">
            <thead><tr><th>#</th><th>Kode Sarpras</th><th>Nama Aset</th><th>Rangkaian</th><th>Jumlah Tiket</th><th>Aktif</th></tr></thead>
            <tbody>
                @foreach ($topAssets as $index => $asset)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $asset['kode'] }}</td>
                        <td>{{ $asset['nama'] }}</td>
                        <td>{{ $asset['rangkaian'] ?? '-' }}</td>
                        <td>{{ $asset['jumlah'] }}</td>
                        <td>{{ $asset['aktif'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="page-break"></div>

    <h4>6. Temuan Critical & Eskalasi Aktif</h4>
    <table class="data">
        <thead>
            <tr><th>No. Tiket</th><th>Aset</th><th>Judul</th><th>Urgensi</th><th>Dampak</th><th>Status</th><th>Teknisi</th><th>Batas SLA</th></tr>
        </thead>
        <tbody>
            @forelse ($criticalTickets as $ticket)
                <tr>
                    <td>{{ $ticket->nomor_tiket }}</td>
                    <td>{{ $ticket->aset?->kode_sarpras }}</td>
                    <td>{{ $ticket->judul_keluhan }}</td>
                    <td>{{ $ticket->urgensi }}{{ $ticket->is_escalated ? ' (Eskalasi)' : '' }}</td>
                    <td>{{ str_replace('_', ' ', $ticket->dampak_operasi) }}</td>
                    <td>{{ str_replace('_', ' ', $ticket->status_tiket) }}</td>
                    <td>{{ $ticket->teknisi?->nama_lengkap ?? '-' }}</td>
                    <td>{{ $ticket->batas_sla?->format('d M Y H:i') ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted">Tidak ada temuan critical aktif pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="sign">
        <table>
            <tr>
                <td>
                    Disusun oleh,
                    <div class="space"></div>
                    <div class="name">{{ $user->nama_lengkap }}</div>
                    <div>NIPP {{ $user->nipp }}</div>
                    <div class="muted">{{ strtoupper($user->role) }}</div>
                </td>
                <td>
                    Disahkan oleh,
                    <div class="space"></div>
                    <div class="name">{{ $signer?->nama_lengkap ?? '................................' }}</div>
                    <div>NIPP {{ $signer?->nipp ?? '................' }}</div>
                    <div class="muted">Manajemen / Kepala Unit</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>


