@extends('layouts.app')

@section('title', 'Grosiria - Belanja Kebutuhan Harian')

@section('content')

@php
    // 6 produk terlaris yang memiliki stok
    $recommendedProducts = $products
        ->filter(fn($product) => $product->stock > 0)
        ->sortByDesc('sold_count')
        ->take(6);

    // 6 produk dengan diskon berdasarkan harga database
    $promoProducts = $products
        ->filter(fn($product) =>
            $product->discount_price > 0 &&
            $product->discount_price < $product->base_price
        )
        ->sortBy(function ($product) {
            return ($product->base_price - $product->discount_price)
                / max($product->base_price, 1);
        })
        ->take(6);
@endphp

<div class="space-y-8 pb-12">

    <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-5 space-y-7">

        {{-- 1. HERO PROMO BANNERS --}}
        <section aria-label="Promo Utama Grosiria">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                {{-- Banner pertama --}}
                <div class="rounded-2xl bg-gradient-to-br from-slate-900 via-blue-900 to-blue-700 text-white overflow-hidden shadow-md flex flex-col justify-between min-h-[210px]">

                    <div class="p-5 sm:p-6 flex-1">
                        <div class="grid grid-cols-1 sm:grid-cols-[1fr_150px] gap-4 items-center h-full">

                            {{-- Konten promo kiri --}}
                            <div class="space-y-2">
                                <span class="inline-block text-[10px] font-extrabold tracking-wider bg-white/15 px-2.5 py-1 rounded-full">
                                    PRODUK ONLINE · HARGA SUPER
                                </span>

                                <h2 class="text-xl sm:text-2xl font-extrabold leading-tight text-yellow-300">
                                    DISKON S.D 50% + BONUS G-POIN 2X LIPAT
                                </h2>

                                <p class="text-xs text-white/85 leading-relaxed">
                                    Periode 1 – 31 Oktober 2026 · Minyak Goreng,
                                    Beras Premium & Personal Care
                                </p>
                            </div>

                            {{-- Kotak harga promo kanan --}}
                            <div class="grid grid-cols-1 gap-2">

                                <div class="bg-white text-slate-900 rounded-xl px-3 py-2 border-l-4 border-red-600">
                                    <div class="text-[10px] font-bold text-slate-600">
                                        Beras Anak Raja 5kg
                                    </div>
                                    <div class="text-[10px] text-slate-400 line-through">
                                        Rp 76.500
                                    </div>
                                    <div class="text-sm font-extrabold text-red-600">
                                        Rp 72.400
                                    </div>
                                </div>

                                <div class="bg-white text-slate-900 rounded-xl px-3 py-2 border-l-4 border-red-600">
                                    <div class="text-[10px] font-bold text-slate-600">
                                        Kunci Mas 2 Liter
                                    </div>
                                    <div class="text-[10px] text-slate-400 line-through">
                                        Rp 39.900
                                    </div>
                                    <div class="text-sm font-extrabold text-red-600">
                                        Rp 34.900
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>

                    {{-- Footer banner --}}
                    <div class="bg-red-700 px-3 py-2 flex flex-wrap items-center justify-around gap-2 text-[9px] font-extrabold uppercase text-white">
                        <span>VOUCHER GAK ABIS-ABIS</span>
                        <span class="text-yellow-300">BEBAS ONGKIR / PICKUP TOKO</span>
                        <span>G-POIN NAMBAH TERUS</span>
                    </div>
                </div>

                {{-- Banner kedua --}}
                <div class="rounded-2xl bg-gradient-to-br from-green-900 via-green-800 to-green-700 text-white overflow-hidden shadow-md flex flex-col justify-between min-h-[210px]">

                    <div class="p-5 sm:p-6 flex-1">
                        <div class="grid grid-cols-1 sm:grid-cols-[1fr_150px] gap-4 items-center h-full">

                            {{-- Konten promo kiri --}}
                            <div class="space-y-2">
                                <span class="inline-block text-[10px] font-extrabold tracking-wider bg-white/15 px-2.5 py-1 rounded-full">
                                    FESTIVAL SEGAR & KEBUTUHAN HARIAN
                                </span>

                                <h2 class="text-xl sm:text-2xl font-extrabold leading-tight text-yellow-200">
                                    PROMO JSM GROSIRIA DISKON HINGGA 43%
                                </h2>

                                <p class="text-xs text-white/85 leading-relaxed">
                                    Belanja dari rumah diantar Kurir Toko atau
                                    Ambil di Toko Utama dengan PIN Pickup!
                                </p>
                            </div>

                            {{-- Kotak harga promo kanan --}}
                            <div class="grid grid-cols-1 gap-2">

                                <div class="bg-white text-slate-900 rounded-xl px-3 py-2 border-l-4 border-red-600">
                                    <div class="text-[10px] font-bold text-slate-600">
                                        Pond's Men 100g
                                    </div>
                                    <div class="text-[10px] text-slate-400 line-through">
                                        Rp 46.800
                                    </div>
                                    <div class="text-sm font-extrabold text-red-600">
                                        Rp 26.900
                                    </div>
                                </div>

                                <div class="bg-white text-slate-900 rounded-xl px-3 py-2 border-l-4 border-red-600">
                                    <div class="text-[10px] font-bold text-slate-600">
                                        Laras Tisu 2x200s
                                    </div>
                                    <div class="text-[10px] text-slate-400 line-through">
                                        Rp 20.000
                                    </div>
                                    <div class="text-sm font-extrabold text-red-600">
                                        Rp 15.900
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>

                    {{-- Footer banner --}}
                    <div class="bg-red-700 px-3 py-2 flex flex-wrap items-center justify-around gap-2 text-[9px] font-extrabold uppercase text-white">
                        <span>STOK TOKO UTAMA LENGKAP</span>
                        <span class="text-yellow-300">SAMEDAY INSTANT DELIVERY</span>
                        <span>STRUK DIGITAL PDF RESMI</span>
                    </div>
                </div>

            </div>
        </section>

        {{-- LINK LIHAT SEMUA PROMO & VOUCHER --}}
        <div class="flex justify-end -mt-4">
            <a href="{{ route('loyalty') }}"
               class="inline-flex items-center gap-1 text-xs font-bold text-red-600 hover:text-red-800 transition">
                Lihat Semua Promo & Voucher
                <i class="ph-bold ph-arrow-right"></i>
            </a>
        </div>
        
       
      {{-- 2. PENCARIAN DAN KATEGORI --}}
<section aria-label="Pencarian dan Filter Kategori">

    {{-- Kolom pencarian --}}
    <form action="{{ route('home') }}#katalog" method="GET" class="mb-4">

        @if (!empty($selectedCategory))
            <input
                type="hidden"
                name="category"
                value="{{ $selectedCategory }}"
            >
        @endif

        <div class="relative">
            <input
                type="search"
                name="search"
                value="{{ $searchTerm ?? '' }}"
                placeholder="Cari produk kebutuhan harian..."
                class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-24 text-sm text-slate-700 shadow-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100"
            >

            <i class="ph ph-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-lg text-slate-400"></i>

            <button
                type="submit"
                class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg bg-red-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-red-700">
                Cari
            </button>
        </div>
    </form>

   {{-- Tombol kategori --}}
<div class="flex items-center gap-2.5 overflow-x-auto py-2">

    {{-- Semua kategori --}}
    <a
        href="{{ route('home', request()->only('search')) }}#katalog"
        class="px-4 py-2 rounded-full border text-xs font-bold whitespace-nowrap shrink-0 transition
        {{ empty($selectedCategory) ? 'border-red-600 bg-red-600 text-white' : 'border-slate-200 bg-white text-slate-700 hover:border-red-600' }}"
    >
        Semua Kategori
    </a>

    {{-- Daftar kategori --}}
    @foreach ($categories as $category)
        <a
            href="{{ route('home', array_merge(request()->only('search'), ['category' => $category->id])) }}#katalog"
            class="px-4 py-2 rounded-full border text-xs font-medium whitespace-nowrap shrink-0 transition
            {{ (string) ($selectedCategory ?? '') === (string) $category->id
                ? 'border-red-600 bg-red-600 text-white'
                : 'border-slate-200 bg-white text-slate-700 hover:border-red-600' }}"
        >
            {{ $category->name }}
        </a>
    @endforeach

</div>

</section>

        {{-- 3. BANNER OMNICHANNEL --}}
        <section class="rounded-2xl bg-gradient-to-r from-red-800 via-red-600 to-red-800 text-white p-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-sm">

            <div class="flex items-center gap-3">
                <div class="bg-yellow-400 text-slate-900 font-extrabold text-xs px-3 py-2 rounded-xl shrink-0">
                    OMNICHANNEL RETAIL
                </div>

                <div>
                    <div class="text-sm sm:text-base font-extrabold">
                        BELANJA GROSIR & ECERAN LEBIH HEMAT
                    </div>

                    <div class="text-xs text-red-100">
                        Bisa diantar kurir atau ambil langsung di toko!
                    </div>
                </div>
            </div>

            <a href="#katalog"
               class="px-4 py-2 rounded-xl bg-yellow-400 hover:bg-amber-300 text-slate-900 font-extrabold text-xs whitespace-nowrap">
                Belanja Sekarang
            </a>
        </section>


        {{-- 4. PRODUK REKOMENDASI --}}
        <section class="space-y-3.5">

            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg sm:text-xl font-bold text-slate-800">
                        Produk Rekomendasi
                    </h2>

                    <p class="text-xs text-slate-500">
                        Produk paling laris di Toko Utama Grosiria
                    </p>
                </div>

                <span class="text-xs font-semibold text-red-600">
                    Bonus G-Poin Setiap Belanja
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3.5">
                @forelse($recommendedProducts as $product)
                  <x-product-card
    :product="$product"
    :cartQty="$cartQuantities[$product->id] ?? 0"
/>
                @empty
                    <p class="col-span-full text-sm text-slate-500">
                        Belum ada produk rekomendasi.
                    </p>
                @endforelse
            </div>
        </section>


        {{-- 5. PRODUK PROMO --}}
        <section class="space-y-3.5 pt-3 border-t border-slate-200">

            <div>
                <h2 class="text-lg sm:text-xl font-bold text-slate-800">
                    Produk dengan Diskon Spesial
                </h2>

                <p class="text-xs text-slate-500">
                    Temukan produk pilihan dengan harga lebih hemat.
                </p>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3.5">
                @forelse($promoProducts as $product)
                    <x-product-card :product="$product" />
                @empty
                    <p class="col-span-full text-sm text-slate-500">
                        Belum ada produk promo.
                    </p>
                @endforelse
            </div>
        </section>


        {{-- 6. KATALOG LENGKAP --}}
        <section id="katalog" class="space-y-3.5 pt-3 border-t border-slate-200">

            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg sm:text-xl font-bold text-slate-800">
                        Katalog Lengkap Kebutuhan Harian
                    </h2>

                    <p class="text-xs text-slate-500">
                        {{ count($products) }} produk tersedia di Grosiria
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3.5">
                @forelse($products as $product)
                    <x-product-card :product="$product" />
              @empty
    <div class="col-span-full bg-white rounded-xl border border-slate-200 p-10 text-center">
        <i class="ph ph-magnifying-glass text-4xl text-slate-300"></i>

        <h3 class="font-bold text-slate-700 mt-3">
            Produk tidak ditemukan
        </h3>

        <p class="text-sm text-slate-500 mt-2">
            Coba gunakan kata pencarian lain atau pilih kategori berbeda.
        </p>

        <a href="{{ route('home') }}#katalog"
           class="inline-block mt-4 rounded-lg bg-red-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-red-700">
            Reset Pencarian dan Kategori
        </a>
    </div>
@endforelse
            </div>
        </section>

    </div>


    {{-- 7. BANNER KEUNTUNGAN GROSIRIA --}}
    <section class="bg-gradient-to-b from-red-600 to-red-800 text-white py-12 px-4 sm:px-6">

        <div class="max-w-5xl mx-auto text-center space-y-8">

            <h2 class="text-xl sm:text-2xl font-bold">
                Yuk, belanja di Grosiria dan Dapatkan Keuntungannya!
            </h2>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">

                <div class="space-y-2">
                    <div class="text-4xl">🏪</div>
                    <h3 class="text-sm font-bold">Pickup Toko Bebas Ongkir</h3>
                    <p class="text-xs text-red-100">
                        Ambil pesanan di Toko Utama dengan Kode PIN Pickup.
                    </p>
                </div>

                <div class="space-y-2">
                    <div class="text-4xl">🚚</div>
                    <h3 class="text-sm font-bold">Sameday Kurir Toko</h3>
                    <p class="text-xs text-red-100">
                        Pesanan diantar langsung dari Toko Utama Grosiria.
                    </p>
                </div>

                <div class="space-y-2">
                    <div class="text-4xl">🏆</div>
                    <h3 class="text-sm font-bold">G-Poin Terintegrasi</h3>
                    <p class="text-xs text-red-100">
                        Kumpulkan poin dan tukarkan dengan voucher belanja.
                    </p>
                </div>

                <div class="space-y-2">
                    <div class="text-4xl">🛡️</div>
                    <h3 class="text-sm font-bold">Produk Lebih Lengkap</h3>
                    <p class="text-xs text-red-100">
                        Kebutuhan sembako, grosir, dan eceran dalam satu tempat.
                    </p>
                </div>

            </div>
        </div>
    </section>

</div>

@endsection
