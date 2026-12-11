<footer class="bg-white border-t border-slate-200 mt-12">

    <div class="max-w-7xl mx-auto px-4 py-10">

        <div class="grid grid-cols-2 md:grid-cols-4 gap-8">

            <div>
                <h3 class="font-bold text-red-600 text-xl mb-3">
                    Grosiria
                </h3>

                <p class="text-sm text-slate-500 leading-relaxed">
                    Belanja kebutuhan harian lebih mudah,
                    hemat, dan praktis bersama Grosiria.
                </p>
            </div>

            <div>
                <h4 class="font-bold mb-3">Layanan Pelanggan</h4>

                <ul class="space-y-2 text-sm text-slate-500">
                    <li><a href="{{ route('catalog') }}">Cara Belanja</a></li>
                    <li><a href="{{ route('loyalty') }}">G-Poin</a></li>
                    <li><a href="{{ route('checkout') }}">Pickup Toko</a></li>
                    <li><a href="{{ route('orders') }}">Lacak Pesanan</a></li>
                </ul>
            </div>

            <div>
                <h4 class="font-bold mb-3">Jelajahi Grosiria</h4>

                <ul class="space-y-2 text-sm text-slate-500">
                    <li><a href="{{ route('home') }}">Beranda</a></li>
                    <li><a href="{{ route('catalog') }}">Katalog Produk</a></li>
                    <li><a href="{{ route('loyalty') }}">Voucher</a></li>
                </ul>
            </div>

            <div>
                <h4 class="font-bold mb-3">Hubungi Kami</h4>

                <p class="text-sm text-slate-500">
                    cs@grosiria.co.id
                </p>

                <p class="text-sm text-slate-500 mt-2">
                    Semarang, Indonesia
                </p>
            </div>

        </div>

    </div>

    <div class="border-t border-slate-100 py-4 text-center text-xs text-slate-400">
        &copy; 2026 PT Grosiria Ritel Nusantara.
        All Rights Reserved.
    </div>

</footer>
