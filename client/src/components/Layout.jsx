import React, { useState } from 'react';

export function Navbar({ user, cartCount, categories = [], simulatedTier = null }) {
    const [menuOpen, setMenuOpen] = useState(false);
    const [search, setSearch] = useState(
        new URLSearchParams(window.location.search).get('search') || '',
    );

    const points = new Intl.NumberFormat('id-ID').format(user?.points_balance || 0);
    const tier = (simulatedTier || user?.member_tier || 'reguler').toUpperCase();

    return (
        <header className="sticky top-0 z-50 border-b border-slate-200 bg-white shadow-sm">
            <div className="border-b border-slate-200 bg-slate-50">
                <div className="mx-auto flex h-9 max-w-7xl items-center justify-between px-4 text-xs">
                    <div className="text-slate-600">
                        <i className="ph-fill ph-map-pin text-red-600" /> Kirim ke: <strong>Semarang</strong>
                    </div>
                    <div className="hidden gap-5 text-slate-500 md:flex">
                        <a href="/loyalty">G-Poin & Member Tier</a>
                        <a href="/orders">Lacak Pesanan</a>
                    </div>
                </div>
            </div>

            <div className="mx-auto flex h-20 max-w-7xl items-center justify-between gap-5 px-4">
                <a href="/" className="flex shrink-0 items-center gap-2">
                    <div className="flex h-11 w-11 items-center justify-center rounded-xl bg-red-600 text-2xl font-extrabold text-white">G</div>
                    <span className="text-2xl font-extrabold text-red-600">Grosir<span className="text-blue-900">ia</span></span>
                </a>

                <button
                    type="button"
                    onClick={() => setMenuOpen(!menuOpen)}
                    className="hidden items-center gap-2 rounded-lg px-3 py-2 hover:bg-slate-100 md:flex"
                >
                    <i className="ph-bold ph-squares-four text-xl text-red-600" />
                    <span className="text-sm font-semibold">Kategori</span>
                </button>

                <form action="/" method="GET" className="flex max-w-xl flex-1">
                    <input
                        type="text"
                        name="search"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="Temukan produk favoritmu di sini..."
                        className="h-11 w-full rounded-l-lg border border-slate-200 bg-slate-50 px-4 text-sm outline-none focus:border-red-600"
                    />
                    <button type="submit" className="rounded-r-lg bg-red-600 px-5 text-white hover:bg-red-700">
                        <i className="ph-bold ph-magnifying-glass text-lg" />
                    </button>
                </form>

                <div className="flex items-center gap-4">
                    <a href="/loyalty" className="group hidden items-center gap-2 rounded-lg border border-amber-400 px-3 py-1.5 transition-all duration-200 hover:bg-amber-50 sm:flex">
                        <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-500 text-lg font-extrabold text-white">G</div>
                        <div className="flex flex-col justify-center leading-tight">
                            <span className="text-[11px] font-extrabold uppercase text-slate-700">{tier}</span>
                            <span className="text-xs font-bold text-slate-900">{points} Poin</span>
                        </div>
                    </a>

                    <a href="/checkout" className="relative p-2 text-slate-700 transition hover:text-red-600" title="Keranjang Belanja">
                        <i className="ph-bold ph-shopping-cart text-2xl" />
                        {cartCount > 0 && (
                            <span id="navbar-cart-count" className="absolute -right-0.5 -top-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-extrabold text-white">
                                {cartCount}
                            </span>
                        )}
                    </a>

                    <a href="/account" className="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-700 transition hover:bg-red-50 hover:text-red-600" title="Akun Saya">
                        <i className="ph-bold ph-user text-2xl" />
                    </a>
                </div>
            </div>

            {menuOpen && (
                <div className="absolute left-0 right-0 border-t bg-white p-6 shadow-lg">
                    <div className="mx-auto max-w-7xl">
                        <h3 className="mb-4 font-bold">Kategori Produk</h3>
                        <div className="grid grid-cols-2 gap-4 text-sm md:grid-cols-4">
                            {categories.map((category) => (
                                <a
                                    key={category.id}
                                    href={`/?${new URLSearchParams({ ...(search ? { search } : {}), category: category.id })}#katalog`}
                                    onClick={() => setMenuOpen(false)}
                                    className="transition hover:text-red-600"
                                >
                                    {category.name}
                                </a>
                            ))}
                        </div>
                    </div>
                </div>
            )}
        </header>
    );
}

export function Footer() {
    return (
        <footer className="mt-12 border-t border-slate-200 bg-white">
            <div className="mx-auto max-w-7xl px-4 py-10">
                <div className="grid grid-cols-2 gap-8 md:grid-cols-4">
                    <div>
                        <h3 className="mb-3 text-xl font-bold text-red-600">Grosiria</h3>
                        <p className="text-sm leading-relaxed text-slate-500">Belanja kebutuhan harian lebih mudah, hemat, dan praktis bersama Grosiria.</p>
                    </div>
                    <div>
                        <h4 className="mb-3 font-bold">Layanan Pelanggan</h4>
                        <ul className="space-y-2 text-sm text-slate-500">
                            <li><a href="/catalog">Cara Belanja</a></li>
                            <li><a href="/loyalty">G-Poin</a></li>
                            <li><a href="/checkout">Pickup Toko</a></li>
                            <li><a href="/orders">Lacak Pesanan</a></li>
                        </ul>
                    </div>
                    <div>
                        <h4 className="mb-3 font-bold">Jelajahi Grosiria</h4>
                        <ul className="space-y-2 text-sm text-slate-500">
                            <li><a href="/">Beranda</a></li>
                            <li><a href="/catalog">Katalog Produk</a></li>
                            <li><a href="/loyalty">Voucher</a></li>
                        </ul>
                    </div>
                    <div>
                        <h4 className="mb-3 font-bold">Hubungi Kami</h4>
                        <p className="text-sm text-slate-500">cs@grosiria.co.id</p>
                        <p className="mt-2 text-sm text-slate-500">Semarang, Indonesia</p>
                    </div>
                </div>
            </div>
            <div className="border-t border-slate-100 py-4 text-center text-xs text-slate-400">
                &copy; 2026 PT Grosiria Ritel Nusantara. All Rights Reserved.
            </div>
        </footer>
    );
}
