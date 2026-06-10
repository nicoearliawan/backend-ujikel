<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>E-Ticket - {{ $ticket->ticket_code }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f3f4f6;
            color: #1f2937;
        }
        .ticket-container {
            width: 600px;
            margin: 30px auto;
            background-color: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border: 1px solid #e5e7eb;
        }
        .ticket-header {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: #ffffff;
            padding: 25px;
            text-align: center;
            position: relative;
        }
        .ticket-header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .ticket-header p {
            margin: 5px 0 0 0;
            font-size: 14px;
            opacity: 0.9;
        }
        .ticket-body {
            padding: 30px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        .info-table td {
            padding: 8px 0;
            vertical-align: top;
        }
        .label {
            font-size: 11px;
            text-transform: uppercase;
            color: #6b7280;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        .value {
            font-size: 15px;
            color: #111827;
            font-weight: 700;
            margin-top: 3px;
        }
        .qr-section {
            text-align: center;
            border-top: 2px dashed #e5e7eb;
            padding-top: 25px;
            margin-top: 20px;
        }
        .qr-code {
            margin-bottom: 15px;
        }
        .qr-code img {
            width: 150px;
            height: 150px;
        }
        .ticket-code-display {
            font-family: 'Courier New', Courier, monospace;
            font-size: 18px;
            font-weight: bold;
            color: #4f46e5;
            letter-spacing: 2px;
        }
        .footer-note {
            font-size: 11px;
            color: #9ca3af;
            text-align: center;
            margin-top: 15px;
        }
    </style>
</head>
<body>

<div class="ticket-container">
    <div class="ticket-header">
        <h1>CONCERT E-TICKET</h1>
        <p>Tunjukkan QR Code ini pada petugas gerbang masuk konser</p>
    </div>
    
    <div class="ticket-body">
        <table class="info-table">
            <tr>
                <td width="50%">
                    <div class="label">Konser</div>
                    <div class="value">{{ $concert->title }}</div>
                </td>
                <td width="50%">
                    <div class="label">Artis</div>
                    <div class="value">{{ $concert->artist }}</div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="label">Tanggal & Waktu</div>
                    <div class="value">{{ \Carbon\Carbon::parse($concert->concert_date)->format('d M Y') }} - {{ $concert->concert_time }}</div>
                </td>
                <td>
                    <div class="label">Lokasi / Venue</div>
                    <div class="value">{{ $concert->venue }}</div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="label">Nama Pemesan</div>
                    <div class="value">{{ $customer->name }}</div>
                </td>
                <td>
                    <div class="label">Kategori Tiket</div>
                    <div class="value">{{ $ticketType->name }}</div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="label">Harga Tiket</div>
                    <div class="value">Rp {{ number_format($ticketType->price, 0, ',', '.') }}</div>
                </td>
                <td>
                    <div class="label">Status Tiket</div>
                    <div class="value" style="color: {{ $ticket->is_used ? '#ef4444' : '#10b981' }}">
                        {{ $ticket->is_used ? 'Sudah Digunakan (Checked In)' : 'Aktif (Belum Digunakan)' }}
                    </div>
                </td>
            </tr>
        </table>
        
        <div class="qr-section">
            <div class="qr-code">
                <img src="data:image/png;base64,{{ $qrcode }}" alt="Ticket QR Code">
            </div>
            <div class="ticket-code-display">{{ $ticket->ticket_code }}</div>
            <div class="footer-note">
                Harap membawa kartu identitas fisik resmi yang sesuai dengan nama pemesan tiket saat penukaran/pemeriksaan.
            </div>
        </div>
    </div>
</div>

</body>
</html>
