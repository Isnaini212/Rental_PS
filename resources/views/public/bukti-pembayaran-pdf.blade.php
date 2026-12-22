<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti Pembayaran {{ $reservasi->kode_reservasi }}</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 12px;
            color: #0F172A;
            margin: 24px;
        }
        .header {
            background-color: #2563EB;
            color: #FFFFFF;
            padding: 14px 18px;
            border-radius: 8px 8px 0 0;
        }
        .header table {
            width: 100%;
            border-collapse: collapse;
        }
        .title {
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .code {
            text-align: right;
            font-weight: bold;
            font-size: 13px;
        }
        .card {
            border: 1px solid #CBD5E1;
            border-top: none;
            border-radius: 0 0 8px 8px;
            padding: 18px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 7px 0;
            border-bottom: 1px solid #E2E8F0;
        }
        .label {
            color: #475569;
            width: 45%;
        }
        .value {
            text-align: right;
            font-weight: bold;
            color: #0F172A;
        }
        .total-box {
            margin-top: 14px;
            background-color: #F8FAFC;
            border: 1px solid #CBD5E1;
            padding: 12px 14px;
            border-radius: 6px;
        }
        .total-box table {
            width: 100%;
            border-collapse: collapse;
        }
        .total-amount {
            text-align: right;
            font-size: 16px;
            font-weight: bold;
            color: #2563EB;
        }
        .note-box {
            margin-top: 14px;
            padding: 12px;
            border-radius: 6px;
            background-color: #FEF3C7;
            border: 1px solid #FDE68A;
            font-size: 11px;
            color: #78350F;
        }
        .footer {
            margin-top: 18px;
            font-size: 10px;
            color: #64748B;
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        $endTime = $reservasi->jadwal_mulai->copy()->addHours($reservasi->durasi_jam);
        $graceDeadline = $reservasi->jadwal_mulai->copy()->addMinutes(20);
        $isCash = ($pembayaran?->metode_bayar ?? 'Cash') === 'Cash';
    @endphp

    <div class="header">
        <table>
            <tr>
                <td class="title">RENTAL PS MPOK &mdash; BUKTI RESERVASI &amp; PEMBAYARAN</td>
                <td class="code">{{ $reservasi->kode_reservasi }}</td>
            </tr>
        </table>
    </div>

    <div class="card">
        <table class="info-table">
            <tr>
                <td class="label">ID Pembayaran</td>
                <td class="value">{{ $pembayaran?->kode_pembayaran ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Nama Pelanggan</td>
                <td class="value">{{ $reservasi->pelanggan->nama_pelanggan ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">No. WhatsApp</td>
                <td class="value">{{ $reservasi->pelanggan->no_whatsapp ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Unit PS3</td>
                <td class="value">{{ $reservasi->unitPs->nama_unit ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Tanggal Booking</td>
                <td class="value">{{ $reservasi->tanggal_booking->locale('id')->translatedFormat('d F Y') }}</td>
            </tr>
            <tr>
                <td class="label">Jadwal &amp; Durasi</td>
                <td class="value">{{ $reservasi->jadwal_mulai->format('H:i') }} - {{ $endTime->format('H:i') }} WIB ({{ $reservasi->durasi_jam }} Jam)</td>
            </tr>
            <tr>
                <td class="label">Status Reservasi</td>
                <td class="value">{{ $reservasi->status_reservasi }}</td>
            </tr>
            <tr>
                <td class="label">Metode Pembayaran</td>
                <td class="value">{{ strtoupper($pembayaran?->metode_bayar ?? 'Cash') }}</td>
            </tr>
            <tr>
                <td class="label">Status Pembayaran</td>
                <td class="value">{{ $pembayaran?->status_pembayaran ?? 'Belum Bayar' }}</td>
            </tr>
        </table>

        <div class="total-box">
            <table>
                <tr>
                    <td style="font-weight: bold;">Total Biaya</td>
                    <td class="total-amount">Rp {{ number_format((float) ($pembayaran?->jumlah_bayar ?? 0), 0, ',', '.') }}</td>
                </tr>
            </table>
        </div>

        @if ($isCash)
            <div class="note-box">
                <strong>GRACE PERIOD CASH:</strong> Maksimal check-in 20 menit dari jam mulai ({{ $graceDeadline->format('H:i') }} WIB) sebelum dibatalkan otomatis.
            </div>
        @else
            <div class="note-box" style="background-color: #EFF6FF; border-color: #BFDBFE; color: #1E3A8A;">
                <strong>PEMBAYARAN QRIS:</strong> Status pembayaran: {{ $pembayaran?->status_pembayaran ?? 'Menunggu Verifikasi' }}.
            </div>
        @endif

        <div class="footer">
            Rental PS Mpok &bull; Jl. Raya Swadana No.147, RT.15/RW.1, Duri Kosambi, Cengkareng, Jakarta Barat 11750 &bull; Operasional 09.00 - 17.00 WIB
        </div>
    </div>
</body>
</html>
