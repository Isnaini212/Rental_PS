<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Nota {{ $pembayaran->no_nota }}</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10px;
            color: #0F172A;
            margin: 12px;
        }
        .header {
            text-align: center;
            border-bottom: 1px dashed #94A3B8;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .brand {
            font-size: 13px;
            font-weight: bold;
        }
        .sub {
            font-size: 9px;
            color: #475569;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        td {
            padding: 3px 0;
        }
        .label {
            color: #475569;
        }
        .val {
            text-align: right;
            font-weight: bold;
        }
        .total {
            border-top: 1px dashed #94A3B8;
            margin-top: 8px;
            padding-top: 8px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge {
            background: #DCFCE7;
            color: #15803D;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 9px;
        }
    </style>
</head>
<body>
    @php
        $res = $pembayaran->reservasi;
        $sesi = $pembayaran->sesiSewa;
        $pelanggan = $res?->pelanggan?->nama_pelanggan ?? $sesi?->pelanggan?->nama_pelanggan ?? 'Walk-in';
        $unit = $res?->unitPs?->nama_unit ?? $sesi?->unitPs?->nama_unit ?? '-';
        $durasi = $res ? ($res->durasi_jam . ' Jam') : (($sesi?->durasi_menit ?? 0) . ' Menit');
    @endphp

    <div class="header">
        <div class="brand">RENTAL PS MPOK</div>
        <div class="sub">Duri Kosambi, Cengkareng</div>
    </div>

    <table>
        <tr>
            <td class="label">No. Nota</td>
            <td class="val">{{ $pembayaran->no_nota }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal</td>
            <td class="val">{{ $pembayaran->tanggal_bayar?->locale('id')->translatedFormat('d M Y, H:i') }}</td>
        </tr>
        <tr>
            <td class="label">Kasir</td>
            <td class="val">{{ $pembayaran->user?->nama_user ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Pelanggan</td>
            <td class="val">{{ $pelanggan }}</td>
        </tr>
        <tr>
            <td class="label">Layanan</td>
            <td class="val">{{ $unit }} ({{ $durasi }})</td>
        </tr>
        <tr>
            <td class="label">Metode</td>
            <td class="val">{{ $pembayaran->metode_bayar }}</td>
        </tr>
        <tr>
            <td class="label">Status</td>
            <td class="val"><span class="badge">LUNAS</span></td>
        </tr>
    </table>

    <table class="total">
        <tr>
            <td>TOTAL BAYAR:</td>
            <td class="val">Rp {{ number_format((float) $pembayaran->jumlah_bayar, 0, ',', '.') }}</td>
        </tr>
    </table>
</body>
</html>
