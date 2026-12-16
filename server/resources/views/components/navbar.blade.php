
<header
    x-data="{
        menuOpen: false,
        simulatedTier: null
    }"
    @grosiria-tier-simulation.window="simulatedTier = $event.detail.tier"
    class="sticky top-0 z-50 bg-white shadow-sm border-b border-slate-200">

    @php
        $navbarUser = Auth::guard('customer')->user();

        $navbarTier = strtoupper($navbarUser?->member_tier ?? 'REGULER');
        $navbarPoints = number_format($navbarUser?->points_balance ?? 0, 0, ',', '.');

        $navbarCartCount = $navbarUser
            ? (int) $navbarUser->cart()->with('items')->first()?->items->sum('quantity')
            : 0;

        $navbarCategories = \App\Models\Category::where('is_active', true)
            ->orderBy('name')
            ->get();
    @endphp

    <!-- Top Utility Bar -->
    <div class="bg-slate-50 border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 h-9 flex items-center justify-between text-xs">
            <div class="text-slate-600">
                <i class="ph-fill ph-map-pin text-red-600"></i>
                Kirim ke: <strong>Semarang</strong>
            </div>

            <div class="hidden md:flex gap-5 text-slate-500">
                <a href="{{ route('loyalty') }}">G-Poin & Member Tier</a>
                <a href="{{ route('orders') }}">Lacak Pesanan</a>
            </div>
        </div>
    </div>

    <!-- Main Navbar -->
    <div class="max-w-7xl mx-auto px-4 h-20 flex items-center justify-between gap-5">

        <!-- Logo -->
        <a href="{{ route('home') }}" class="flex items-center gap-2 shrink-0">
            <div class="w-11 h-11 bg-red-600 rounded-xl flex items-center justify-center text-white font-extrabold text-2xl">
                G
            </div>

            <span class="text-2xl font-extrabold text-red-600">
                Grosir<span class="text-blue-900">ia</span>
            </span>
        </a>

        <!-- Category Button -->
        <button
            type="button"
            @click="menuOpen = !menuOpen"
            class="hidden md:flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-slate-100">

            <i class="ph-bold ph-squares-four text-red-600 text-xl"></i>
            <span class="font-semibold text-sm">Kategori</span>
        </button>

        <!-- Search -->
        <form action="{{ route('home') }}#katalog" method="GET"
            class="flex-1 max-w-xl flex">

            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Temukan produk favoritmu di sini..."
                class="w-full h-11 px-4 rounded-l-lg border border-slate-200 bg-slate-50 outline-none focus:border-red-600 text-sm">

            <button type="submit"
                class="bg-red-600 text-white px-5 rounded-r-lg hover:bg-red-700">

                <i class="ph-bold ph-magnifying-glass text-lg"></i>
            </button>
        </form>

        <!-- Actions -->
        <div class="flex items-center gap-4">

            <!-- G-Poin -->
            <a href="{{ route('loyalty') }}"
                class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-lg border border-amber-400 bg-transparent hover:bg-amber-50 transition-all duration-200 group">

                <div class="w-9 h-9 shrink-0 rounded-full bg-amber-500 flex items-center justify-center text-white font-extrabold text-lg">
                    G
                </div>

                <div class="flex flex-col justify-center leading-tight">
                    <span
                        class="text-[11px] font-extrabold text-slate-700 uppercase"
                        x-text="simulatedTier ? simulatedTier.toUpperCase() : @js($navbarTier)">
                        {{ $navbarTier }}
                    </span>

                    <span class="text-xs font-bold text-slate-900">
                        {{ $navbarPoints }} Poin
                    </span>
                </div>
            </a>

            <!-- Keranjang -->
            <a href="{{ route('checkout') }}"
                class="relative p-2 text-slate-700 hover:text-red-600 transition"
                title="Keranjang Belanja">

                <i class="ph-bold ph-shopping-cart text-2xl"></i>

                @if($navbarCartCount > 0)
                    <span
                        id="navbar-cart-count"
                        class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-red-600 text-white text-[10px] font-extrabold flex items-center justify-center">
                        {{ $navbarCartCount }}
                    </span>
                @else
                    <span
                        id="navbar-cart-count"
                        class="hidden absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-red-600 text-white text-[10px] font-extrabold items-center justify-center">
                    </span>
                @endif
            </a>

            <!-- Profil Akun -->
            <a href="{{ route('account') }}"
                class="flex items-center justify-center w-10 h-10 rounded-full bg-slate-100 text-slate-700 hover:bg-red-50 hover:text-red-600 transition"
                title="Akun Saya">

                <i class="ph-bold ph-user text-2xl"></i>
            </a>

        </div>
    </div>

    <!-- Category Dropdown -->
    <div
        x-show="menuOpen"
        x-cloak
        @click.outside="menuOpen = false"
        class="absolute left-0 right-0 bg-white shadow-lg border-t p-6">

        <div class="max-w-7xl mx-auto">

            <h3 class="font-bold mb-4">Kategori Produk</h3>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">

                @foreach($navbarCategories as $category)
                    <a
                        href="{{ route('home', array_merge(request()->only('search'), ['category' => $category->id])) }}#katalog"
                        @click="menuOpen = false"
                        class="hover:text-red-600 transition
                        {{ (string) request('category') === (string) $category->id ? 'text-red-600 font-bold' : 'text-slate-700' }}">

                        {{ $category->name }}
                    </a>
                @endforeach

            </div>
        </div>
    </div>

</header>
