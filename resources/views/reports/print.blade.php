<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Penjualan — {{ $store->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #0f172a; margin: 0; padding: 32px; background: #f8fafc; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 32px; }
        h1 { font-size: 22px; margin: 0 0 4px; }
        h2 { font-size: 15px; margin: 28px 0 10px; }
        .muted { color: #475569; font-size: 13px; margin: 0; }
        .stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-top: 20px; }
        .stat { border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px; }
        .stat span { display: block; font-size: 12px; color: #475569; }
        .stat strong { display: block; font-size: 20px; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; font-variant-numeric: tabular-nums; }
        tr { break-inside: avoid; }
        th, td { text-align: left; padding: 9px 10px; border: 1px solid #cbd5e1; }
        th { background: #f1f5f9; font-size: 12px; color: #334155; border-bottom-color: #94a3b8; }
        tbody tr:nth-child(even) { background: #f8fafc; }
        .right { text-align: right; white-space: nowrap; }
        .print-btn { position: fixed; right: 24px; bottom: 24px; background: #1e40af; color: #fff; border: 0; border-radius: 8px; padding: 12px 18px; font-weight: 600; cursor: pointer; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { border: 0; padding: 0; max-width: none; }
            th, td { border-color: #94a3b8; }
            .print-btn { display: none; }
        }
    </style>
</head>
<body>
<div class="sheet">
    <h1>{{ $store->name }}</h1>
    <p class="muted">Laporan Penjualan &amp; Pengeluaran • Periode {{ $report['periodLabel'] }}</p>
    @if($store->address_contact)
        <p class="muted">{{ $store->address_contact }}</p>
    @endif

    <div class="stats">
        <div class="stat"><span>Total Omzet Penjualan</span><strong>Rp {{ number_format($report['omzet'], 0, ',', '.') }}</strong></div>
        <div class="stat"><span>Harga Pokok Penjualan (HPP)</span><strong>Rp {{ number_format($report['hpp'], 0, ',', '.') }}</strong></div>
        <div class="stat"><span>Estimasi Keuntungan Kotor</span><strong>Rp {{ number_format($report['grossProfit'], 0, ',', '.') }}</strong></div>
        <div class="stat"><span>Total Pembelian Stok</span><strong>Rp {{ number_format($report['purchasesTotal'], 0, ',', '.') }}</strong></div>
        <div class="stat"><span>Nilai Stok Tersisa</span><strong>Rp {{ number_format($report['stockValue'], 0, ',', '.') }}</strong></div>
        <div class="stat"><span>Total Pengeluaran Operasional</span><strong>Rp {{ number_format($report['expensesTotal'], 0, ',', '.') }}</strong></div>
    </div>
    <p class="muted" style="margin-top:10px">Estimasi margin rata-rata {{ number_format($report['margin'], 1, ',', '.') }}% • {{ $report['expensesCount'] }} catatan pengeluaran</p>

    <h2>Produk Paling Laris</h2>
    @if(count($report['topProducts']) === 0)
        <p class="muted">Belum ada penjualan pada periode ini.</p>
    @else
        <table>
            <thead><tr><th>Produk</th><th class="right">Terjual</th><th class="right">Omzet</th></tr></thead>
            <tbody>
            @foreach($report['topProducts'] as $product)
                <tr>
                    <td>{{ $product['name'] }}</td>
                    <td class="right">{{ $product['quantity'] }} {{ $product['unit'] }}</td>
                    <td class="right">Rp {{ number_format($product['omzet'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif

    <h2>Pengeluaran Operasional</h2>
    @if(count($report['expenses']) === 0)
        <p class="muted">Belum ada pengeluaran pada periode ini.</p>
    @else
        <table>
            <thead><tr><th>Tanggal</th><th>Jenis</th><th>Keterangan</th><th class="right">Nominal</th></tr></thead>
            <tbody>
            @foreach($report['expenses'] as $expense)
                <tr>
                    <td>{{ $expense['spent_at'] }}</td>
                    <td>{{ $expense['category'] }}</td>
                    <td>{{ $expense['description'] }}</td>
                    <td class="right">Rp {{ number_format($expense['amount'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif

    <p class="muted" style="margin-top:24px">Dicetak {{ now()->format('d/m/Y H:i') }}</p>
</div>
<button class="print-btn" onclick="window.print()">Cetak / Simpan PDF</button>
</body>
</html>
