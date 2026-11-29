<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>{{ $judul }}</title></head>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a">
    <div style="max-width:620px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0">
        <div style="background:#0f172a;padding:16px 22px;color:#ffffff">
            <p style="margin:0;font-size:11px;letter-spacing:1px;color:#94a3b8">PT KERETA API INDONESIA (PERSERO)</p>
            <p style="margin:4px 0 0;font-size:16px;font-weight:bold">Sistem Ticketing Sarana &amp; Prasarana</p>
        </div>
        <div style="padding:22px">
            <p style="margin:0 0 6px;font-size:12px;text-transform:uppercase;color:#f97316;font-weight:bold">{{ $tipe }}</p>
            <h1 style="margin:0 0 10px;font-size:17px">{{ $judul }}</h1>
            <p style="margin:0 0 16px;font-size:13px;line-height:1.6;color:#334155">{{ $keterangan }}</p>

            <table style="width:100%;border-collapse:collapse;font-size:13px">
                <tr>
                    <td style="padding:6px 0;color:#64748b;width:130px">Nomor tiket</td>
                    <td style="padding:6px 0;font-weight:bold">{{ $ticket->nomor_tiket }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#64748b">Aset</td>
                    <td style="padding:6px 0">{{ $ticket->aset?->kode_sarpras }} - {{ $ticket->aset?->nama_aset }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#64748b">Pelapor</td>
                    <td style="padding:6px 0">{{ $ticket->pelapor?->nama_lengkap }} (NIPP {{ $ticket->pelapor?->nipp }})</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#64748b">Teknisi</td>
                    <td style="padding:6px 0">{{ $ticket->teknisi?->nama_lengkap ?? 'Belum ditugaskan' }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#64748b">Urgensi</td>
                    <td style="padding:6px 0">{{ strtoupper($ticket->urgensi) }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#64748b">Dampak operasi</td>
                    <td style="padding:6px 0">{{ str_replace('_', ' ', $ticket->dampak_operasi) }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#64748b">Status</td>
                    <td style="padding:6px 0">{{ str_replace('_', ' ', $ticket->status_tiket) }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#64748b">Batas SLA</td>
                    <td style="padding:6px 0">{{ $ticket->batas_sla?->format('d M Y H:i') ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#64748b">Lokasi</td>
                    <td style="padding:6px 0">{{ $ticket->lokasi_temuan }}</td>
                </tr>
            </table>

            <a href="{{ route('tickets.show', $ticket) }}"
               style="display:inline-block;margin-top:18px;background:#f97316;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-size:13px;font-weight:bold">
                Buka tiket di aplikasi
            </a>
        </div>
        <div style="padding:14px 22px;background:#f8fafc;color:#94a3b8;font-size:11px">
            Email otomatis dari Sistem Ticketing Sarpras KAI. Jangan balas email ini.
        </div>
    </div>
</body>
</html>
