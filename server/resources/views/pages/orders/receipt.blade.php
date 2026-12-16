<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk {{ $order->order_number }}</title>
    <style>
        body { color: #1e293b; font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        h1, h2, p { margin: 0; }
        .header { border-bottom: 2px solid #cc0808; margin-bottom: 20px; padding-bottom: 14px; }
        .brand { color: #cc0808; font-size: 23px; font-weight: bold; }
        .muted { color: #64748b; }
        .section { margin-top: 18px; }
        .section-title { font-size: 13px; font-weight: bold; margin-bottom: 8px; }
        .row { margin: 4px 0; }
        table { border-collapse: collapse; margin-top: 8px; width: 100%; }
        th, td { border-bottom: 1px solid #e2e8f0; padding: 8px 4px; text-align: left; }
        th:last-child, td:last-child { text-align: right; }
        .total { border-top: 2px solid #cbd5e1; font-size: 15px; font-weight: bold; margin-top: 10px; padding-top: 10px; }
        .paid { color: #047857; font-weight: bold; }
        .footer { border-top: 1px solid #e2e8f0; color: #64748b; margin-top: 28px; padding-top: 12px; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <p class="brand">Grosiria</p>
        <p class="muted">Struk pembayaran resmi</p>
    </div>

    <div class="section">
        <p class="row"><strong>Nomor pesanan:</strong> {{ $order->order_number }}</p>
        <p class="row"><strong>Tanggal pesanan:</strong> {{ $order->created_at->format('d M Y, H:i') }}</p>
        <p class="row"><strong>Status pembayaran:</strong> <span class="paid">LUNAS</span></p>
        @if ($order->payment?->paid_at)
            <p class="row"><strong>Tanggal pembayaran:</strong> {{ $order->payment->paid_at->format('d M Y, H:i') }}</p>
        @endif
    </div>

    <div class="section">
        <h2 class="section-title">Pelanggan & pemenuhan</h2>
        <p class="row"><strong>Nama:</strong> {{ $order->user->name }}</p>
        <p class="row"><strong>Metode:</strong> {{ $order->fulfillment_method === 'pickup' ? 'Pickup' : 'Delivery' }}</p>
        @if ($order->fulfillment_method === 'delivery' && $order->address)
            <p class="row"><strong>Penerima:</strong> {{ $order->address->recipient_name }}</p>
            <p class="row"><strong>Alamat:</strong> {{ $order->address->full_address }}</p>
            <p class="row"><strong>Telepon:</strong> {{ $order->address->phone }}</p>
        @elseif ($order->fulfillment_method === 'pickup' && $order->pickup_code)
            <p class="row"><strong>Kode pickup:</strong> {{ $order->pickup_code }}</p>
        @endif
    </div>

    <div class="section">
        <h2 class="section-title">Rincian produk</h2>
        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Qty</th>
                    <th>Harga</th>
                    <th>Jumlah</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>{{ $item->product_name_snapshot }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>Rp {{ number_format((float) $item->unit_price_snapshot, 0, ',', '.') }}</td>
                        <td>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <p class="row">Subtotal: Rp {{ number_format((float) $order->subtotal_amount, 0, ',', '.') }}</p>
        <p class="row">Ongkos kirim: Rp {{ number_format((float) $order->shipping_cost, 0, ',', '.') }}</p>
        <p class="row">Diskon: Rp {{ number_format((float) ($order->voucher_discount_amount + $order->points_discount_amount), 0, ',', '.') }}</p>
        <p class="total">Total dibayar: Rp {{ number_format((float) $order->grand_total, 0, ',', '.') }}</p>
        @if ($order->points_earned > 0)
            <p class="row" style="margin-top: 8px;">G-Poin diperoleh: {{ number_format($order->points_earned, 0, ',', '.') }} poin</p>
        @endif
    </div>

    <div class="footer">
        <p>Terima kasih telah berbelanja di Grosiria.</p>
        <p>Simpan struk ini sebagai bukti pembayaran.</p>
    </div>
</body>
</html>
