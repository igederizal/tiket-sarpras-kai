<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Label QR Aset</title>
    <style>
        @page { margin: 12mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #1e293b; font-size: 9px; }
        .header { margin-bottom: 6px; }
        .header .brand { font-size: 12px; font-weight: bold; color: #252271; }
        .header .meta { font-size: 8px; color: #64748b; }
        table.grid { width: 100%; border-collapse: collapse; }
        table.grid td { width: 33.33%; padding: 4px; vertical-align: top; }
        .label {
            border: 1px dashed #94a3b8;
            border-radius: 6px;
            padding: 6px 5px;
            text-align: center;
            page-break-inside: avoid;
        }
        .label .kode { font-family: DejaVu Sans Mono, monospace; font-size: 10px; font-weight: bold; color: #111827; }
        .label .nama { font-size: 8px; color: #334155; margin-top: 1px; }
        .label .unit { font-size: 7px; color: #64748b; margin-top: 1px; }
        .label img { width: 110px; height: 110px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">PT KERETA API INDONESIA (PERSERO) &middot; Label QR Sarpras</div>
        <div class="meta">Dicetak oleh {{ $printedBy }} &middot; {{ $printedAt }} &middot; {{ $labels->count() }} label</div>
    </div>

    <table class="grid">
        @foreach ($labels->chunk(3) as $row)
            <tr>
                @foreach ($row as $label)
                    <td>
                        <div class="label">
                            <img src="data:image/svg+xml;base64,{{ $label['qr'] }}" alt="QR {{ $label['kode_sarpras'] }}">
                            <div class="kode">{{ $label['kode_sarpras'] }}</div>
                            <div class="nama">{{ $label['nama_aset'] }}</div>
                            <div class="unit">{{ $label['unit'] ?? '-' }}</div>
                        </div>
                    </td>
                @endforeach
                @for ($i = $row->count(); $i < 3; $i++)
                    <td></td>
                @endfor
            </tr>
        @endforeach
    </table>
</body>
</html>
