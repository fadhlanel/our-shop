<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $sale->invoice_number }} — {{ $store->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 28px 16px 96px;
            background: #f1f5f9;
            color: #0f172a;
            font-family: "Courier New", ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 12px;
            line-height: 1.5;
        }
        .receipt {
            width: 300px;
            max-width: 100%;
            margin: 0 auto;
            padding: 20px 18px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            box-shadow: 0 8px 24px rgb(15 23 42 / 0.08);
        }
        .center { text-align: center; }
        .store-name { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; font-size: 16px; font-weight: 700; line-height: 1.3; }
        .store-meta { margin: 4px 0 0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; font-size: 11px; color: #475569; }
        .divider { border: 0; border-top: 1px dashed #94a3b8; margin: 12px 0; }
        .meta { display: flex; justify-content: space-between; gap: 8px; font-size: 11px; }
        .meta dt { color: #475569; }
        .meta dd { margin: 0; text-align: right; }
        .items { list-style: none; margin: 0; padding: 0; }
        .items li { margin-bottom: 8px; }
        .items li:last-child { margin-bottom: 0; }
        .item-name { font-weight: 700; word-break: break-word; }
        .item-line { display: flex; justify-content: space-between; gap: 8px; }
        .totals { margin: 0; }
        .totals div { display: flex; justify-content: space-between; gap: 8px; margin-bottom: 3px; }
        .totals dt { margin: 0; }
        .totals dd { margin: 0; text-align: right; white-space: nowrap; }
        .totals .grand { margin-top: 6px; padding-top: 6px; border-top: 1px dashed #94a3b8; font-size: 14px; font-weight: 700; }
        .footer { margin: 12px 0 0; text-align: center; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; font-size: 11px; color: #334155; }
        .actions { position: fixed; left: 0; right: 0; bottom: 20px; display: flex; justify-content: center; gap: 8px; padding: 0 16px; }
        .actions button, .actions a {
            display: inline-flex; align-items: center; justify-content: center;
            min-height: 44px; padding: 0 18px; border-radius: 8px;
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif; font-size: 13px; font-weight: 600;
            text-decoration: none; cursor: pointer;
        }
        .actions .print { border: 0; background: #1e40af; color: #fff; }
        .actions .close { border: 1px solid #cbd5e1; background: #fff; color: #334155; }
        @page { margin: 4mm; }
        @media print {
            body { padding: 0; background: #fff; }
            .receipt { width: 58mm; max-width: 58mm; margin: 0; padding: 0; border: 0; border-radius: 0; box-shadow: none; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <article class="receipt" aria-label="Struk transaksi {{ $sale->invoice_number }}">
        <header class="center">
            <h1 class="store-name">{{ $store->name }}</h1>
            @if($store->address_contact)
                <p class="store-meta">{{ $store->address_contact }}</p>
            @endif
        </header>

        <hr class="divider">

        <dl class="meta">
            <dt>No. Transaksi</dt>
            <dd>{{ $sale->invoice_number }}</dd>
        </dl>
        <dl class="meta">
            <dt>Waktu</dt>
            <dd>{{ $sale->created_at?->format('d/m/Y H:i') }} WIB</dd>
        </dl>
        <dl class="meta">
            <dt>Pemilik</dt>
            <dd>{{ $sale->user?->name ?? '-' }}</dd>
        </dl>
        <dl class="meta">
            <dt>Pembayaran</dt>
            <dd>{{ \App\Support\Format::paymentLabel($sale->payment_method) }}</dd>
        </dl>

        <hr class="divider">

        <ul class="items">
            @foreach($sale->items as $item)
                <li>
                    <div class="item-name">{{ $item->product_name }}</div>
                    <div class="item-line">
                        @php
                            $qtyLabel = rtrim(rtrim(number_format((float) $item->quantity, 3, ',', ''), '0'), ',');
                        @endphp
                        <span>{{ $qtyLabel }} {{ $item->unit_name ?: ($item->product?->unit ?? 'pcs') }} × Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</span>
                        <span>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</span>
                    </div>
                </li>
            @endforeach
        </ul>

        <hr class="divider">

        <dl class="totals">
            @if((float) $sale->discount > 0)
                <div>
                    <dt>Subtotal</dt>
                    <dd>Rp {{ number_format((float) $sale->subtotal, 0, ',', '.') }}</dd>
                </div>
                <div>
                    <dt>Diskon</dt>
                    <dd>− Rp {{ number_format((float) $sale->discount, 0, ',', '.') }}</dd>
                </div>
            @endif
            <div class="grand">
                <dt>TOTAL</dt>
                <dd>Rp {{ number_format((float) $sale->total, 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt>Dibayar</dt>
                <dd>Rp {{ number_format((float) $sale->paid, 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt>Kembalian</dt>
                <dd>Rp {{ number_format((float) $sale->change, 0, ',', '.') }}</dd>
            </div>
        </dl>

        <hr class="divider">

        @if($store->receipt_footer)
            <p class="footer">{{ $store->receipt_footer }}</p>
        @endif
        <p class="footer">Terima kasih sudah berbelanja.</p>
    </article>

    <div class="actions">
        <button type="button" class="print" onclick="window.print()">Cetak Struk</button>
        <button type="button" class="close" onclick="window.close()">Tutup</button>
    </div>

    <script>
        window.addEventListener('load', () => {
            if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                setTimeout(() => window.print(), 350);
            }
        });
    </script>
</body>
</html>
