@extends('layouts.app')

@section('title', 'Keranjang & Omnichannel Checkout - Grosiria')

@section('content')
@if ($errors->any())
    <div class="max-w-[1280px] mx-auto px-4 pt-4">
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

@if (session('success'))
    <div class="max-w-[1280px] mx-auto px-4 pt-4">
        <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    </div>
@endif
@php
    $user = Auth::guard('customer')->user();

    $subtotalNormal = 0;
    $subtotalBelanja = 0;
    $totalItems = 0;
    $totalPoints = 0;

    foreach ($cartItems as $item) {
        $product = $item->product;

        if (!$product) continue;

        $normalPrice = (int) $product->base_price;
        $price = (int) ($product->discount_price ?? $product->base_price);

        $subtotalNormal += $normalPrice * $item->quantity;
        $subtotalBelanja += $price * $item->quantity;
        $totalItems += $item->quantity;
        $totalPoints += (int) ($product->bonus_points ?? 0) * $item->quantity;
    }

    $discountProduk = $subtotalNormal - $subtotalBelanja;
    $pointsBalance = (int) ($user?->points_balance ?? 0);
    $tier = strtoupper($user?->member_tier ?? 'REGULER');
    $memberTierService = app(\App\Services\MemberTierService::class);
    $pointMultiplier = $memberTierService->multiplierFor(strtolower($tier));
    $totalPoints = $memberTierService->pointsFor(strtolower($tier), $totalPoints);
    $shippingCost = 10000;
    $selectedUserVoucherId = (string) old('user_voucher_id', request('voucher', ''));
    $selectedWalletVoucher = $availableVouchers->first(
        fn ($item) => (string) $item->id === $selectedUserVoucherId
    );
    $checkoutVouchers = $availableVouchers
        ->filter(fn ($item) => $item->voucher)
        ->map(fn ($item) => [
            'id' => $item->id,
            'code' => $item->voucher->code,
            'title' => $item->voucher->title,
            'discount_type' => $item->voucher->discount_type,
            'discount_value' => (float) $item->voucher->discount_value,
            'max_discount_amount' => $item->voucher->max_discount_amount === null
                ? null
                : (float) $item->voucher->max_discount_amount,
            'min_purchase_amount' => (float) $item->voucher->min_purchase_amount,
        ])
        ->values();
@endphp

<div class="min-h-screen bg-[#f4f6f9] text-slate-800"
     x-data="{
        fulfillment: 'delivery',
        usePoints: false,
        shipping: {{ $shippingCost }},
        subtotal: {{ $subtotalBelanja }},
        freeShippingMinimum: 100000,
        voucherId: @js($selectedUserVoucherId),
        vouchers: @js($checkoutVouchers),

        get selectedVoucher() {
            return this.vouchers.find((voucher) => String(voucher.id) === String(this.voucherId));
        },

        get voucherDiscount() {
            const voucher = this.selectedVoucher;
            if (!voucher || this.subtotal < voucher.min_purchase_amount) return 0;
            let discount = voucher.discount_type === 'percentage'
                ? Math.round(this.subtotal * voucher.discount_value / 100)
                : voucher.discount_value;
            if (voucher.max_discount_amount !== null) {
                discount = Math.min(discount, voucher.max_discount_amount);
            }
            return Math.min(discount, this.subtotal);
        },

        get deliveryCost() {
            if (this.fulfillment === 'pickup') return 0;
            return this.subtotal >= this.freeShippingMinimum ? 0 : this.shipping;
        },

        get total() {
            return Math.max(0, this.subtotal - this.voucherDiscount + this.deliveryCost);
        },

        format(value) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
        }
     }">

    <div class="max-w-[1280px] mx-auto px-4 pt-7 pb-16">

        {{-- JUDUL --}}
        <div class="mb-6">
            <h1 class="text-xl font-extrabold tracking-tight text-slate-900">
                Keranjang & Omnichannel Checkout
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Sinkronisasi keranjang, pesanan, voucher, dan konfirmasi pembayaran tunai
            </p>
        </div>

        @if($cartItems->isEmpty())

            {{-- ====================================== --}}
            {{-- KONDISI KERANJANG KOSONG               --}}
            {{-- ====================================== --}}

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                {{-- KOLOM KIRI --}}
                <section class="lg:col-span-8 min-w-0 bg-white rounded-2xl border border-slate-200 p-10 md:p-16 text-center shadow-sm">

                    <div class="w-20 h-20 mx-auto rounded-full bg-red-50 flex items-center justify-center mb-5">
                        <i class="ph ph-shopping-cart text-4xl text-red-600"></i>
                    </div>

                    <h2 class="text-xl font-extrabold text-slate-900">
                        Keranjang Anda saat ini masih kosong
                    </h2>

                    <p class="text-sm text-slate-500 mt-3 max-w-lg mx-auto">
                        Yuk, tambahkan produk kebutuhan harian Anda dari Beranda Katalog Grosiria!
                    </p>

                    <a href="{{ route('home') }}"
                       class="inline-flex items-center gap-2 mt-7 px-8 py-3 rounded-xl bg-[#cc0808] hover:bg-red-700 text-white text-sm font-bold shadow-sm transition">
                        <i class="ph ph-shopping-bag text-lg"></i>
                        Belanja Sekarang
                    </a>
                </section>

                {{-- KOLOM KANAN --}}
                <aside class="lg:col-span-4 min-w-0">
                    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">

                        <h2 class="font-extrabold text-sm text-slate-900 mb-5">
                            Ringkasan Pesanan
                        </h2>

                        <div x-show="vouchers.length > 0" class="mb-5 space-y-2">
                            <label for="checkout-voucher" class="block text-xs font-bold text-slate-700">Gunakan voucher dari Dompet Saya</label>
                            <select id="checkout-voucher" x-model="voucherId" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:border-red-500 focus:outline-none">
                                <option value="">Tanpa voucher</option>
                                <template x-for="voucher in vouchers" :key="voucher.id">
                                    <option :value="voucher.id" x-text="`${voucher.code} — ${voucher.title}`"></option>
                                </template>
                            </select>
                            <p x-show="selectedVoucher && subtotal < selectedVoucher.min_purchase_amount" class="text-xs text-amber-700">
                                Minimum belanja voucher belum terpenuhi.
                            </p>
                        </div>

                        <div class="space-y-4 text-xs">

                            <div class="flex justify-between text-slate-500">
                                <span>Subtotal</span>
                                <span class="font-semibold text-slate-800">
                                    Rp 0
                                </span>
                            </div>

                            <div class="flex justify-between text-slate-500">
                                <span>Diskon</span>
                                <span class="font-semibold text-slate-800">
                                    Rp 0
                                </span>
                            </div>

                        </div>

                        <div class="border-t border-slate-200 my-5"></div>

                        <div class="flex justify-between items-center gap-2">
                            <span class="font-extrabold text-sm text-slate-900">
                                Total Belanja
                            </span>
                            <span class="text-lg font-extrabold text-slate-900">
                                Rp 0
                            </span>
                        </div>

                        <button type="button"
                            disabled
                            class="w-full mt-5 py-3 rounded-xl bg-slate-200 text-slate-400 text-xs font-extrabold cursor-not-allowed">
                            CHECKOUT
                        </button>

                    </section>
                </aside>

            </div>

        @else

            {{-- ====================================== --}}
            {{-- KONDISI KERANJANG BERISI PRODUK        --}}
            {{-- ====================================== --}}

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                {{-- KOLOM KIRI --}}
                <div class="lg:col-span-8 min-w-0 space-y-5">

                    {{-- METODE PEMENUHAN --}}
                    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">

                        <div class="flex items-center justify-between gap-3 mb-4">
                            <div>
                                <h2 class="font-extrabold text-sm text-slate-900">
                                    Metode Pemenuhan Pesanan (orders.fulfillment_method)
                                </h2>
                                <p class="text-[11px] text-slate-500 mt-1">
                                    Grosiria beroperasi sebagai Single-Store: pilih diantar Kurir Toko atau Ambil di Toko Utama
                                </p>
                            </div>

                            <span class="shrink-0 rounded-full bg-red-50 text-red-700 text-[10px] font-bold px-3 py-1">
                                Tanpa Pilih Cabang
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

                            {{-- DELIVERY --}}
                            <button type="button"
                                @click="fulfillment = 'delivery'"
                                :class="fulfillment === 'delivery'
                                    ? 'border-2 border-red-600 bg-red-50/20'
                                    : 'border-2 border-slate-200 bg-white'"
                                class="rounded-xl p-4 text-left flex items-center gap-3 transition min-h-[72px]">

                                <span class="w-9 h-9 shrink-0 rounded-lg bg-slate-100 flex items-center justify-center">
                                    <i class="ph ph-truck text-xl text-slate-600"></i>
                                </span>

                                <span>
                                    <span class="block text-xs font-extrabold text-slate-800">
                                        Delivery (Kirim via Kurir Toko)
                                    </span>
                                    <span class="block text-[10px] text-slate-500 mt-1">
                                        Ongkir Rp 10.000 (Gratis min. belanja Rp 100.000)
                                    </span>
                                </span>
                            </button>

                            {{-- PICKUP --}}
                            <button type="button"
                                @click="fulfillment = 'pickup'"
                                :class="fulfillment === 'pickup'
                                    ? 'border-2 border-red-600 bg-red-50/20'
                                    : 'border-2 border-slate-200 bg-white'"
                                class="rounded-xl p-4 text-left flex items-center gap-3 transition min-h-[72px]">

                                <span class="w-9 h-9 shrink-0 rounded-lg flex items-center justify-center"
                                      :class="fulfillment === 'pickup' ? 'bg-red-600 text-white' : 'bg-slate-100 text-slate-600'">
                                    <i class="ph ph-storefront text-xl"></i>
                                </span>

                                <span>
                                    <span class="block text-xs font-extrabold text-slate-800">
                                        Pickup (Ambil di Toko Utama)
                                    </span>
                                    <span class="block text-[10px] text-emerald-700 font-semibold mt-1">
                                        Bebas Ongkir (Rp 0) + Kode PIN Pickup Kasir
                                    </span>
                                </span>

                            </button>
                        </div>

                        {{-- INFORMASI PICKUP --}}
                        <div x-show="fulfillment === 'pickup'"
                             x-transition
                             class="mt-4 rounded-xl border border-amber-200 bg-amber-50/60 p-4 flex items-center justify-between gap-3">

                            <div class="flex gap-2">
                                <i class="ph ph-key text-lg text-red-600"></i>
                                <div>
                                    <h3 class="text-xs font-extrabold text-slate-800">
                                        Mekanisme Pickup di Toko Utama Grosiria
                                    </h3>
                                    <p class="text-[11px] text-slate-600 mt-1">
                                        Setelah pembayaran terverifikasi, sistem menerbitkan Kode PIN Pickup (pickup_code) untuk ditunjukkan ke kasir Toko Utama.
                                    </p>
                                </div>
                            </div>

                            <div class="shrink-0 rounded-xl border border-amber-300 bg-white px-4 py-3 text-center">
                                <p class="text-[9px] text-slate-400 font-bold">
                                    ESTIMASI PIN PICKUP
                                </p>
                                <p class="text-sm text-red-700 font-extrabold tracking-wider">
                                    Terbit setelah bayar
                                </p>
                            </div>
                        </div>

                        {{-- INFORMASI DELIVERY --}}
                        {{-- Alamat Pengiriman --}}
<div x-show="fulfillment === 'delivery'"
     x-cloak
     class="mt-4 rounded-xl border border-slate-200 bg-white p-4">

    <div class="flex items-center justify-between mb-3">
        <h3 class="text-sm font-extrabold text-slate-900">
            Alamat Pengiriman
        </h3>
        <span class="text-xs font-bold text-green-600">
            <i class="ph ph-check-circle"></i> Alamat terpilih
        </span>
    </div>

    @if ($primaryAddress)
        <div class="text-xs text-slate-600 space-y-1">
            <p class="font-bold text-slate-900">
                {{ $primaryAddress->recipient_name }}
            </p>
            <p>{{ $primaryAddress->phone }}</p>
            <p>{{ $primaryAddress->full_address }}</p>

            @if ($primaryAddress->postal_code)
                <p>Kode Pos: {{ $primaryAddress->postal_code }}</p>
            @endif
        </div>
    @else
        <p class="text-xs text-red-600">
            Anda belum memiliki alamat pengiriman. Silakan tambahkan alamat terlebih dahulu.
        </p>
    @endif
</div>
                        <div x-show="fulfillment === 'delivery'"
                             x-transition
                             class="mt-4 rounded-xl border border-blue-100 bg-blue-50/50 p-4">

                            <div class="flex items-center gap-2">
                                <i class="ph ph-truck text-lg text-blue-600"></i>
                                <p class="text-xs font-bold text-slate-800">
                                    Pengiriman oleh Kurir Toko Grosiria
                                </p>
                            </div>

                            <p class="text-[11px] text-slate-500 mt-1">
                                Ongkos kirim Rp 10.000. Gratis ongkir untuk subtotal belanja minimal Rp 100.000.
                            </p>
                        </div>

                    </section>

                    {{-- DAFTAR PRODUK --}}
                    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">

                        <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">

                            <button type="button"
                                class="inline-flex items-center gap-2 text-xs font-bold text-blue-700 border border-slate-200 rounded-lg px-3 py-2 hover:bg-blue-50">
                                <i class="ph ph-trash"></i>
                                Hapus Semua
                            </button>

                            <div class="flex items-center gap-2 text-xs font-bold text-slate-700">
                                <i class="ph ph-lightning text-red-600 text-lg"></i>
                                Siap Ambil di Toko Utama (15 Menit)
                            </div>

                        </div>

                        <div class="divide-y divide-slate-100">

                            @foreach($cartItems as $item)

                                @php
                                    $product = $item->product;

                                    if (!$product) continue;

                                    $normalPrice = (int) $product->base_price;
                                    $price = (int) ($product->discount_price ?? $product->base_price);
                                    $lineTotal = $price * $item->quantity;

                                    $discountPercent = $normalPrice > 0 && $price < $normalPrice
                                        ? round((($normalPrice - $price) / $normalPrice) * 100)
                                        : 0;

                                    $bonus = (int) ($product->bonus_points ?? 0);
                                @endphp

                                <article class="py-5 flex flex-col sm:flex-row sm:items-center gap-4">

                                    {{-- GAMBAR PRODUK --}}
                                    <div class="w-16 h-16 shrink-0 rounded-lg border border-slate-100 bg-white flex items-center justify-center overflow-hidden">

                                        @if($product->image_path)
                                            <img
                                                src="{{ asset('storage/' . $product->image_path) }}"
                                                alt="{{ $product->name }}"
                                                class="w-full h-full object-contain"
                                            >
                                        @else
                                            <i class="ph ph-package text-3xl text-slate-300"></i>
                                        @endif

                                    </div>

                                    {{-- NAMA DAN HARGA --}}
                                    <div class="flex-1 min-w-0">

                                        <h3 class="text-sm font-semibold text-slate-800 leading-snug">
                                            {{ $product->name }}
                                        </h3>

                                        @if($discountPercent > 0)
                                            <p class="text-[10px] text-slate-400 line-through mt-1">
                                                Rp {{ number_format($normalPrice, 0, ',', '.') }}
                                            </p>
                                        @endif

                                        <div class="flex flex-wrap items-center gap-2 mt-1">

                                            @if($discountPercent > 0)
                                                <span class="bg-amber-500 text-white text-[9px] font-extrabold rounded px-1.5 py-1">
                                                    {{ $discountPercent }}%
                                                </span>
                                            @endif

                                            <span class="text-sm font-extrabold text-slate-900">
                                                Rp {{ number_format($price, 0, ',', '.') }}
                                            </span>

                                            @if($bonus > 0)
                                                <span class="text-[10px] text-amber-700 bg-amber-50 rounded px-1.5 py-1 font-bold">
                                                    +{{ number_format($bonus * $item->quantity, 0, ',', '.') }} Poin
                                                </span>
                                            @endif

                                        </div>
                                    </div>

                                    {{-- JUMLAH, TOTAL, HAPUS --}}
                                    <div class="flex items-center justify-between sm:justify-end gap-3">

                                        <div class="flex items-center gap-3">

                                            <button type="button"
                                                @click="$dispatch('add-to-cart', {product_id: {{ $product->id }}, delta: -1})"
                                                class="w-7 h-7 rounded-full border border-blue-300 text-blue-700 flex items-center justify-center hover:bg-blue-50">
                                                <i class="ph ph-minus"></i>
                                            </button>

                                            <span class="text-sm font-semibold min-w-4 text-center">
                                                {{ $item->quantity }}
                                            </span>

                                            <button type="button"
                                                @click="$dispatch('add-to-cart', {product_id: {{ $product->id }}, delta: 1})"
                                                class="w-7 h-7 rounded-full border border-blue-300 text-blue-700 flex items-center justify-center hover:bg-blue-50">
                                                <i class="ph ph-plus"></i>
                                            </button>

                                        </div>

                                        <span class="text-sm font-extrabold text-red-700 min-w-[105px] text-right">
                                            Rp {{ number_format($lineTotal, 0, ',', '.') }}
                                        </span>

                                        <button type="button"
                                            @click="
                                                window.grosiriaConfirmAction({
                                                    title: 'Hapus produk dari keranjang?',
                                                    message: 'Produk ini akan dihapus dari keranjang belanja Anda.',
                                                    confirmLabel: 'Hapus produk',
                                                    onConfirm: async () => {
                                                try {
                                                    fetch('{{ route('cart.remove') }}', {
                                                        method: 'POST',
                                                        headers: {
                                                            'Content-Type': 'application/json',
                                                            'Accept': 'application/json',
                                                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                                                        },
                                                        body: JSON.stringify({
                                                            product_id: {{ $product->id }}
                                                        })
                                                    })
                                                    .then(response => response.json())
                                                    .then(result => {
                                                        if (result.success) {
                                                            window.location.reload();
                                                        } else {
                                                            window.grosiriaToast(result.message || 'Produk gagal dihapus.');
                                                        }
                                                    })
                                                    .catch(() => window.grosiriaToast('Tidak dapat menghubungi server.'));
                                                } catch (error) {
                                                    window.grosiriaToast('Tidak dapat menghubungi server.');
                                                }
                                                    }
                                                });
                                            "
                                            class="text-blue-600 text-lg hover:text-red-600 transition"
                                            title="Hapus produk">
                                            <i class="ph ph-trash"></i>
                                        </button>

                                    </div>
                                </article>

                            @endforeach

                        </div>
                    </section>

                </div>

                {{-- ====================================== --}}
                {{-- KOLOM KANAN: RINGKASAN PESANAN         --}}
                {{-- ====================================== --}}

                <aside class="lg:col-span-4 min-w-0">

                    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm lg:sticky lg:top-5">

                        <h2 class="font-extrabold text-sm text-slate-900 mb-5">
                            Ringkasan Pesanan
                        </h2>

                        <div class="space-y-4 text-xs">

                            <div class="flex justify-between gap-3 text-slate-500">
                                <span>Subtotal</span>
                                <span class="font-semibold text-slate-800 whitespace-nowrap">
                                    Rp {{ number_format($subtotalNormal, 0, ',', '.') }}
                                </span>
                            </div>

                            <div class="flex justify-between gap-3 text-slate-500">
                                <span>Diskon</span>
                                <span class="font-semibold text-emerald-700 whitespace-nowrap">
                                    - Rp {{ number_format($discountProduk, 0, ',', '.') }}
                                </span>
                            </div>

                            <div x-show="voucherDiscount > 0" class="flex justify-between gap-3 text-slate-500">
                                <span>Potongan voucher</span>
                                <span class="font-semibold text-emerald-700 whitespace-nowrap" x-text="`- ${format(voucherDiscount)}`"></span>
                            </div>

                            <div class="flex justify-between gap-3 text-slate-500">
                                <span>Ongkos Kirim</span>
                                <span class="font-semibold text-slate-800 whitespace-nowrap"
                                      x-text="format(deliveryCost)">
                                </span>
                            </div>

                        </div>

                        <div class="border-t border-slate-200 my-5"></div>

                        <div class="flex justify-between items-center gap-3">

                            <span class="font-extrabold text-sm text-slate-900">
                                Total Belanja
                            </span>

                            <span class="text-xl font-extrabold text-red-700 whitespace-nowrap"
                                  x-text="format(total)">
                            </span>

                        </div>

                        <div class="mt-3 rounded-lg bg-amber-50 px-3 py-2 flex justify-between gap-2 text-[10px] text-amber-800">
                            <span>
                                Estimasi Perolehan G-Poin (Tier {{ $tier }} ×{{ $pointMultiplier }}):
                            </span>
                            <strong>
                                +{{ number_format($totalPoints, 0, ',', '.') }} Poin
                            </strong>
                        </div>

                        <form action="{{ route('checkout.process') }}" method="POST"
                            onsubmit="return window.grosiriaConfirm(this)"
                            data-confirm-title="Konfirmasi pesanan"
                            data-confirm-message="Pastikan metode pengiriman dan ringkasan belanja sudah benar sebelum membuat pesanan."
                            data-confirm-label="Buat pesanan"
                            class="w-full mt-5">
    @csrf

    <input
        type="hidden"
        name="fulfillment_method"
        :value="fulfillment"
    >
    <input type="hidden" name="user_voucher_id" :value="voucherId">

    <button type="submit"
        class="w-full py-3 rounded-xl bg-[#cc0808] hover:bg-red-700 text-white text-xs font-extrabold transition">
        CHECKOUT
    </button>
</form>
                    </section>

                </aside>

            </div>

        @endif

    </div>
</div>
@endsection
