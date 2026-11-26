<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Jalan {{ $transaction->transaction_number }}</title>

    <style>
        @page {
            margin: 28px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #222;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #222;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }

        .company {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .document-title {
            font-size: 17px;
            font-weight: bold;
            margin-top: 15px;
            margin-bottom: 4px;
        }

        .subtitle {
            font-size: 10px;
            color: #555;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .info td {
            padding: 5px 3px;
            vertical-align: top;
        }

        .items {
            margin-top: 20px;
        }

        .items th,
        .items td {
            border: 1px solid #555;
            padding: 8px 6px;
        }

        .items th {
            background: #eee;
            text-align: center;
        }

        .center {
            text-align: center;
        }

        .right {
            text-align: right;
        }

        .notes {
            margin-top: 18px;
            border: 1px solid #aaa;
            padding: 10px;
            min-height: 35px;
        }

        .signatures {
            margin-top: 45px;
        }

        .signatures td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 5px;
        }

        .signature-space {
            height: 70px;
        }

        .footer {
            margin-top: 30px;
            font-size: 9px;
            color: #666;
            text-align: center;
        }
    </style>
</head>

<body>

    <div class="header">
        <div class="company">HOME CUSTOM INDONESIA</div>
        <div class="subtitle">
            Dokumen Administrasi Pengiriman Persediaan Barang
        </div>

        <div class="document-title">SURAT JALAN</div>
        <div>
            Nomor: {{ $transaction->transaction_number }}
        </div>
    </div>

    <table class="info">
        <tr>
            <td width="18%">Tanggal Pengiriman</td>
            <td width="32%">: {{ $transaction->transaction_date?->format('d/m/Y') }}</td>
            <td width="18%">Nomor Referensi</td>
            <td width="32%">: {{ $transaction->reference_number ?? '-' }}</td>
        </tr>

        <tr>
            <td>Lokasi Pengirim</td>
            <td>: {{ $transaction->sourceLocation?->name ?? '-' }}</td>
            <td>Lokasi Penerima</td>
            <td>: {{ $transaction->destinationLocation?->name ?? '-' }}</td>
        </tr>

        <tr>
            <td>Area Pengirim</td>
            <td>
                : {{ $transaction->sourceLocation?->area?->name
                    ?? $transaction->sourceLocation?->branch?->area?->name
                    ?? '-' }}
            </td>
            <td>Area Penerima</td>
            <td>
                : {{ $transaction->destinationLocation?->area?->name
                    ?? $transaction->destinationLocation?->branch?->area?->name
                    ?? '-' }}
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th width="7%">No.</th>
                <th width="20%">Kode Produk</th>
                <th>Nama Produk</th>
                <th width="15%">Jumlah</th>
                <th width="15%">Satuan</th>
            </tr>
        </thead>

        <tbody>
            @foreach ($transaction->items as $index => $item)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $item->product?->code ?? '-' }}</td>
                    <td>{{ $item->product?->name ?? '-' }}</td>
                    <td class="right">
                        {{ number_format($item->quantity, 0, ',', '.') }}
                    </td>
                    <td class="center">
                        {{ $item->product?->unit ?? 'pcs' }}
                    </td>
                </tr>
            @endforeach
        </tbody>

        <tfoot>
            <tr>
                <th colspan="3" class="right">Total Kuantitas</th>
                <th class="right">
                    {{ number_format($transaction->items->sum('quantity'), 0, ',', '.') }}
                </th>
                <th></th>
            </tr>
        </tfoot>
    </table>

    <div class="notes">
        <strong>Catatan Pengiriman:</strong><br>
        {{ $transaction->notes ?? '-' }}
    </div>

    <table class="signatures">
        <tr>
            <td>
                Pengirim,
                <div class="signature-space"></div>
                <strong>
                    {{ $transaction->postedBy?->name ?? '...........................' }}
                </strong>
            </td>

            <td>
                Penerima,
                <div class="signature-space"></div>
                <strong>
                    {{ $transaction->receivedBy?->name ?? '...........................' }}
                </strong>
            </td>
        </tr>
    </table>

    <div class="footer">
        Dokumen ini merupakan bukti administrasi pengiriman stok
        Home Custom Indonesia.
    </div>

</body>
</html>