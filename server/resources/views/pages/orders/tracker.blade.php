@extends('layouts.app')

@section('title', 'Lacak Pesanan & Struk - Grosiria')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-10">

    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-slate-900">
            Lacak Pesanan & Struk
        </h1>
        <p class="mt-2 text-sm text-slate-500">
            Pantau status pesanan dan lihat detail transaksi Grosiria Anda.
        </p>
    </div>

    @if (session('success'))
        <div class="mb-6 rounded-xl bg-green-50 border border-green-200 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if ($orders->isEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center">
            <div class="text-5xl mb-4">🛒</div>
            <h2 class="text-xl font-bold text-slate-800">
                Belum Ada Pesanan
            </h2>
            <p class="mt-2 text-sm text-slate-500">
                Pesanan yang Anda buat akan muncul di halaman ini.
            </p>
            <a href="{{ url('/') }}"
                class="inline-block mt-6 rounded-xl bg-[#cc0808] px-6 py-3 text-sm font-bold text-white hover:bg-red-700">
                Mulai Belanja
            </a>
        </div>
    @else

        <div class="space-y-6">
            @foreach ($orders as $order)
                @php
                    $statusLabels = [
                        'pending_payment' => 'Menunggu Pembayaran',
                        'processing' => 'Pesanan Diproses',
                        'ready_for_pickup' => 'Siap Diambil',
                        'on_delivery' => 'Dalam Pengiriman',
                        'completed' => 'Pesanan Selesai',
                        'cancelled' => 'Pesanan Dibatalkan',
                    ];

                    $statusColors = [
                        'pending_payment' => 'bg-amber-100 text-amber-700',
                        'processing' => 'bg-blue-100 text-blue-700',
                        'ready_for_pickup' => 'bg-purple-100 text-purple-700',
                        'on_delivery' => 'bg-indigo-100 text-indigo-700',
                        'completed' => 'bg-green-100 text-green-700',
                        'cancelled' => 'bg-red-100 text-red-700',
                    ];

                    $status = $order->order_status;
                @endphp

                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                    {{-- Header pesanan --}}
                    <div class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                                Nomor Pesanan
                            </p>
                            <p class="mt-1 font-extrabold text-slate-900">
                                {{ $order->order_number }}
                            </p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $order->created_at->format('d M Y, H:i') }}
                            </p>
                        </div>

                        <span class="inline-flex w-fit rounded-full px-4 py-2 text-xs font-bold {{ $statusColors[$status] ?? 'bg-slate-100 text-slate-600' }}">
                            {{ $statusLabels[$status] ?? ucfirst(str_replace('_', ' ', $status)) }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 gap-6 p-5 lg:grid-cols-3">

                        {{-- Detail produk --}}
                        <div class="lg:col-span-2">
                            <h3 class="mb-4 text-sm font-extrabold text-slate-800">
                                Detail Produk
                            </h3>

                            <div class="space-y-4">
                                @foreach ($order->items as $item)
                                    <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-4 last:border-0">
                                        <div>
                                            <p class="text-sm font-bold text-slate-800">
                                                {{ $item->product_name_snapshot }}
                                            </p>
                                            <p class="mt-1 text-xs text-slate-500">
                                                {{ $item->quantity }} ×
                                                Rp {{ number_format($item->unit_price_snapshot, 0, ',', '.') }}
                                            </p>
                                        </div>

                                        <p class="whitespace-nowrap text-sm font-bold text-slate-800">
                                            Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Informasi pengiriman / pickup --}}
                            <div class="mt-5 rounded-xl bg-slate-50 p-4">
                                <h3 class="text-sm font-extrabold text-slate-800">
                                    Informasi Pemenuhan Pesanan
                                </h3>

                                @if ($order->fulfillment_method === 'delivery')
                                    <p class="mt-3 text-xs font-bold text-slate-500">
                                        <i class="ph ph-truck mr-1"></i>
                                        DELIVERY
                                    </p>

                                    @if ($order->address)
                                        <p class="mt-2 text-sm font-bold text-slate-800">
                                            {{ $order->address->recipient_name }}
                                        </p>
                                        <p class="mt-1 text-sm text-slate-600">
                                            {{ $order->address->phone }}
                                        </p>
                                        <p class="mt-1 text-sm text-slate-600">
                                            {{ $order->address->full_address }}
                                        </p>
                                        @if ($order->address->postal_code)
                                            <p class="mt-1 text-sm text-slate-600">
                                                Kode Pos: {{ $order->address->postal_code }}
                                            </p>
                                        @endif
                                    @else
                                        <p class="mt-2 text-sm text-slate-500">
                                            Informasi alamat tidak tersedia.
                                        </p>
                                    @endif

                                    <p class="mt-3 text-xs text-slate-500">
                                        Pembayaran tunai kepada kurir saat pesanan diterima.
                                    </p>
                                @else
                                    <p class="mt-3 text-xs font-bold text-slate-500">
                                        <i class="ph ph-storefront mr-1"></i>
                                        PICK UP
                                    </p>

                                    <p class="mt-2 text-sm text-slate-600">
                                        Silakan datang ke toko Grosiria untuk mengambil pesanan dan melakukan pembayaran tunai.
                                    </p>

                                    @if ($order->payment?->isPaid() && $order->pickup_code)
                                        <div class="mt-4 rounded-lg border border-dashed border-[#cc0808] bg-white p-4">
                                            <p class="text-xs font-bold text-slate-500">KODE PENGAMBILAN</p>
                                            <p class="mt-1 text-2xl font-extrabold tracking-widest text-[#cc0808]">{{ $order->pickup_code }}</p>
                                        </div>
                                    @else
                                        <p class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm font-medium text-amber-800">
                                            Kode Pickup diterbitkan setelah pembayaran dikonfirmasi oleh Admin.
                                        </p>
                                    @endif
                                @endif
                            </div>
                        </div>

                        {{-- Ringkasan pembayaran --}}
                        <div>
                            <div class="rounded-xl border border-slate-200 p-5">
                                <h3 class="mb-4 text-sm font-extrabold text-slate-800">
                                    Ringkasan Pesanan
                                </h3>

                                <div class="space-y-3 text-sm">
                                    <div class="flex justify-between gap-3">
                                        <span class="text-slate-500">Subtotal</span>
                                        <span class="font-semibold text-slate-800">
                                            Rp {{ number_format($order->subtotal_amount, 0, ',', '.') }}
                                        </span>
                                    </div>

                                    <div class="flex justify-between gap-3">
                                        <span class="text-slate-500">Ongkos Kirim</span>
                                        <span class="font-semibold text-slate-800">
                                            Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}
                                        </span>
                                    </div>

                                    <div class="flex justify-between gap-3">
                                        <span class="text-slate-500">Diskon</span>
                                        <span class="font-semibold text-slate-800">
                                            Rp {{ number_format($order->voucher_discount_amount + $order->points_discount_amount, 0, ',', '.') }}
                                        </span>
                                    </div>

                                    <div class="border-t border-slate-200 pt-3">
                                        <div class="flex justify-between gap-3">
                                            <span class="font-extrabold text-slate-900">
                                                Total
                                            </span>
                                            <span class="text-base font-extrabold text-[#cc0808]">
                                                Rp {{ number_format($order->grand_total, 0, ',', '.') }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-5 rounded-lg bg-amber-50 p-3">
                                    <p class="text-xs font-bold text-amber-800">
                                        PEMBAYARAN TUNAI
                                    </p>
                                    <p class="mt-1 text-xs text-amber-700">
                                        @if ($order->fulfillment_method === 'delivery')
                                            Bayar kepada kurir saat pesanan diterima.
                                        @else
                                            Bayar tunai saat mengambil pesanan di toko.
                                        @endif
                                    </p>
                                </div>

                                <p class="mt-4 text-xs text-slate-400">
                                    Status pembayaran:
                                    <span class="font-bold text-slate-600">
                                        @php
                                            $paymentStatus = $order->payment?->transaction_status;
                                            $paymentStatusLabel = [
                                                'pending' => 'Menunggu pembayaran',
                                                'settlement' => 'Lunas',
                                                'capture' => 'Terkonfirmasi',
                                                'deny' => 'Ditolak',
                                                'cancel' => 'Dibatalkan',
                                                'expire' => 'Kedaluwarsa',
                                                'refund' => 'Dikembalikan',
                                            ][$paymentStatus] ?? 'Belum tersedia';
                                        @endphp
                                        {{ $paymentStatusLabel }}
                                    </span>
                                </p>

                                @if ($order->payment?->isPaid())
                                    <div role="status" aria-live="polite" class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                                        <p class="flex items-center gap-2 text-sm font-bold text-emerald-800">
                                            <i class="ph ph-check-circle text-lg" aria-hidden="true"></i>
                                            Pembayaran terkonfirmasi
                                        </p>
                                        <p class="mt-1 text-xs text-emerald-700">
                                            @if ($order->payment->paid_at)
                                                Dikonfirmasi {{ $order->payment->paid_at->format('d M Y, H:i') }}.
                                            @else
                                                Pembayaran pesanan ini telah diterima.
                                            @endif
                                            Struk PDF tersedia untuk diunduh.
                                        </p>
                                    </div>

                                    <a href="{{ route('orders.receipt', $order) }}"
                                        class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#cc0808] px-4 py-3 text-sm font-bold text-white transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2"
                                        aria-label="Unduh struk PDF pesanan {{ $order->order_number }}">
                                        <i class="ph ph-file-pdf text-lg" aria-hidden="true"></i>
                                        Unduh Struk PDF
                                    </a>
                                @endif
                            </div>
                        </div>

                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
