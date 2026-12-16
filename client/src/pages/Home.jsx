import React, { useEffect, useState } from 'react';
import { api, errorMessage } from '../api.js';
import ProductCard from '../components/ProductCard.jsx';

function ProductGrid({ products, quantities, onCartChange, emptyMessage }) {
    if (!products.length) {
        return <p className="col-span-full text-sm text-slate-500">{emptyMessage}</p>;
    }

    return products.map((product) => (
        <ProductCard
            key={product.id}
            product={product}
            cartQty={quantities[product.id] || 0}
            onCartChange={onCartChange}
        />
    ));
}

export default function Home({ onCartCountChange }) {
    const [catalog, setCatalog] = useState(null);
    const [error, setError] = useState('');
    const params = new URLSearchParams(window.location.search);
    const searchTerm = params.get('search') || '';
    const selectedCategory = params.get('category') || '';

    useEffect(() => {
        let active = true;

        api.get('/api/v1/catalog', {
            params: {
                ...(searchTerm ? { search: searchTerm } : {}),
                ...(selectedCategory ? { category: selectedCategory } : {}),
            },
        })
            .then(({ data }) => {
                if (active) {
                    setCatalog(data.data);
                }
            })
            .catch((requestError) => {
                if (active) {
                    setError(errorMessage(requestError));
                }
            });

        return () => { active = false; };
    }, [searchTerm, selectedCategory]);

    function updateCart(productId, quantity, cartCount) {
        setCatalog((current) => current && ({
            ...current,
            cart_quantities: {
                ...current.cart_quantities,
                [productId]: quantity,
            },
        }));
        onCartCountChange(cartCount);
    }

    if (error) {
        return <div className="mx-auto max-w-7xl px-4 py-10"><div role="alert" className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{error}</div></div>;
    }

    if (!catalog) {
        return <div className="mx-auto max-w-7xl px-4 py-16 text-center text-sm text-slate-500">Memuat katalog Grosiria...</div>;
    }

    const { categories, products, cart_quantities: quantities } = catalog;
    const recommended = [...products].filter((product) => product.stock > 0).sort((a, b) => b.sold_count - a.sold_count).slice(0, 6);
    const promos = [...products]
        .filter((product) => Number(product.discount_price) > 0 && Number(product.discount_price) < Number(product.base_price))
        .sort((a, b) => ((a.base_price - a.discount_price) / Math.max(a.base_price, 1)) - ((b.base_price - b.discount_price) / Math.max(b.base_price, 1)))
        .slice(0, 6);

    return (
        <div className="space-y-8 pb-12">
            <div className="mx-auto max-w-7xl space-y-7 px-4 pt-5 sm:px-6">
                <section aria-label="Promo Utama Grosiria">
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div className="flex min-h-[210px] flex-col justify-between overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-blue-900 to-blue-700 text-white shadow-md">
                            <div className="flex-1 p-5 sm:p-6">
                                <div className="grid h-full grid-cols-1 items-center gap-4 sm:grid-cols-[1fr_150px]">
                                    <div className="space-y-2">
                                        <span className="inline-block rounded-full bg-white/15 px-2.5 py-1 text-[10px] font-extrabold tracking-wider">PRODUK ONLINE · HARGA SUPER</span>
                                        <h2 className="text-xl font-extrabold leading-tight text-yellow-300 sm:text-2xl">DISKON S.D 50% + BONUS G-POIN 2X LIPAT</h2>
                                        <p className="text-xs leading-relaxed text-white/85">Periode 1 – 31 Oktober 2026 · Minyak Goreng, Beras Premium & Personal Care</p>
                                    </div>
                                    <div className="grid grid-cols-1 gap-2">
                                        <div className="rounded-xl border-l-4 border-red-600 bg-white px-3 py-2 text-slate-900">
                                            <div className="text-[10px] font-bold text-slate-600">Beras Anak Raja 5kg</div>
                                            <div className="text-[10px] text-slate-400 line-through">Rp 76.500</div>
                                            <div className="text-sm font-extrabold text-red-600">Rp 72.400</div>
                                        </div>
                                        <div className="rounded-xl border-l-4 border-red-600 bg-white px-3 py-2 text-slate-900">
                                            <div className="text-[10px] font-bold text-slate-600">Kunci Mas 2 Liter</div>
                                            <div className="text-[10px] text-slate-400 line-through">Rp 39.900</div>
                                            <div className="text-sm font-extrabold text-red-600">Rp 34.900</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div className="flex flex-wrap items-center justify-around gap-2 bg-red-700 px-3 py-2 text-[9px] font-extrabold uppercase text-white">
                                <span>VOUCHER GAK ABIS-ABIS</span><span className="text-yellow-300">BEBAS ONGKIR / PICKUP TOKO</span><span>G-POIN NAMBAH TERUS</span>
                            </div>
                        </div>
                        <div className="flex min-h-[210px] flex-col justify-between overflow-hidden rounded-2xl bg-gradient-to-br from-green-900 via-green-800 to-green-700 text-white shadow-md">
                            <div className="flex-1 p-5 sm:p-6">
                                <div className="grid h-full grid-cols-1 items-center gap-4 sm:grid-cols-[1fr_150px]">
                                    <div className="space-y-2">
                                        <span className="inline-block rounded-full bg-white/15 px-2.5 py-1 text-[10px] font-extrabold tracking-wider">FESTIVAL SEGAR & KEBUTUHAN HARIAN</span>
                                        <h2 className="text-xl font-extrabold leading-tight text-yellow-200 sm:text-2xl">PROMO JSM GROSIRIA DISKON HINGGA 43%</h2>
                                        <p className="text-xs leading-relaxed text-white/85">Belanja dari rumah diantar Kurir Toko atau Ambil di Toko Utama dengan PIN Pickup!</p>
                                    </div>
                                    <div className="grid grid-cols-1 gap-2">
                                        <div className="rounded-xl border-l-4 border-red-600 bg-white px-3 py-2 text-slate-900">
                                            <div className="text-[10px] font-bold text-slate-600">Pond&apos;s Men 100g</div>
                                            <div className="text-[10px] text-slate-400 line-through">Rp 46.800</div>
                                            <div className="text-sm font-extrabold text-red-600">Rp 26.900</div>
                                        </div>
                                        <div className="rounded-xl border-l-4 border-red-600 bg-white px-3 py-2 text-slate-900">
                                            <div className="text-[10px] font-bold text-slate-600">Laras Tisu 2x200s</div>
                                            <div className="text-[10px] text-slate-400 line-through">Rp 20.000</div>
                                            <div className="text-sm font-extrabold text-red-600">Rp 15.900</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div className="flex flex-wrap items-center justify-around gap-2 bg-red-700 px-3 py-2 text-[9px] font-extrabold uppercase text-white">
                                <span>STOK TOKO UTAMA LENGKAP</span><span className="text-yellow-300">SAMEDAY INSTANT DELIVERY</span><span>STRUK DIGITAL PDF RESMI</span>
                            </div>
                        </div>
                    </div>
                </section>

                <div className="-mt-4 flex justify-end">
                    <a href="/loyalty" className="inline-flex items-center gap-1 text-xs font-bold text-red-600 transition hover:text-red-800">Lihat Semua Promo & Voucher <i className="ph-bold ph-arrow-right" /></a>
                </div>

                <section aria-label="Pencarian dan Filter Kategori">
                    <form action="/" method="GET" className="mb-4">
                        {selectedCategory && <input type="hidden" name="category" value={selectedCategory} />}
                        <div className="relative">
                            <input type="search" name="search" defaultValue={searchTerm} placeholder="Cari produk kebutuhan harian..." className="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-24 text-sm text-slate-700 shadow-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100" />
                            <i className="ph ph-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-lg text-slate-400" />
                            <button type="submit" className="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg bg-red-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-red-700">Cari</button>
                        </div>
                    </form>
                    <div className="flex items-center gap-2.5 overflow-x-auto py-2">
                        <a href={`/${searchTerm ? `?search=${encodeURIComponent(searchTerm)}` : ''}#katalog`} className={`shrink-0 whitespace-nowrap rounded-full border px-4 py-2 text-xs font-bold transition ${selectedCategory ? 'border-slate-200 bg-white text-slate-700 hover:border-red-600' : 'border-red-600 bg-red-600 text-white'}`}>Semua Kategori</a>
                        {categories.map((category) => (
                            <a key={category.id} href={`/?${new URLSearchParams({ ...(searchTerm ? { search: searchTerm } : {}), category: category.id })}#katalog`} className={`shrink-0 whitespace-nowrap rounded-full border px-4 py-2 text-xs font-medium transition ${String(selectedCategory) === String(category.id) ? 'border-red-600 bg-red-600 text-white' : 'border-slate-200 bg-white text-slate-700 hover:border-red-600'}`}>{category.name}</a>
                        ))}
                    </div>
                </section>

                <section className="flex flex-col items-center justify-between gap-4 rounded-2xl bg-gradient-to-r from-red-800 via-red-600 to-red-800 p-4 text-white shadow-sm sm:flex-row sm:px-6">
                    <div className="flex items-center gap-3">
                        <div className="shrink-0 rounded-xl bg-yellow-400 px-3 py-2 text-xs font-extrabold text-slate-900">OMNICHANNEL RETAIL</div>
                        <div><div className="text-sm font-extrabold sm:text-base">BELANJA GROSIR & ECERAN LEBIH HEMAT</div><div className="text-xs text-red-100">Bisa diantar kurir atau ambil langsung di toko!</div></div>
                    </div>
                    <a href="#katalog" className="whitespace-nowrap rounded-xl bg-yellow-400 px-4 py-2 text-xs font-extrabold text-slate-900 hover:bg-amber-300">Belanja Sekarang</a>
                </section>

                <section className="space-y-3.5">
                    <div className="flex items-center justify-between gap-2">
                        <div><h2 className="text-lg font-bold text-slate-800 sm:text-xl">Produk Rekomendasi</h2><p className="text-xs text-slate-500">Produk paling laris di Toko Utama Grosiria</p></div>
                        <span className="text-xs font-semibold text-red-600">Bonus G-Poin Setiap Belanja</span>
                    </div>
                    <div className="grid grid-cols-2 gap-3.5 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
                        <ProductGrid products={recommended} quantities={quantities} onCartChange={updateCart} emptyMessage="Belum ada produk rekomendasi." />
                    </div>
                </section>

                <section className="space-y-3.5 border-t border-slate-200 pt-3">
                    <div><h2 className="text-lg font-bold text-slate-800 sm:text-xl">Produk dengan Diskon Spesial</h2><p className="text-xs text-slate-500">Temukan produk pilihan dengan harga lebih hemat.</p></div>
                    <div className="grid grid-cols-2 gap-3.5 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
                        <ProductGrid products={promos} quantities={quantities} onCartChange={updateCart} emptyMessage="Belum ada produk promo." />
                    </div>
                </section>

                <section id="katalog" className="space-y-3.5 border-t border-slate-200 pt-3">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <div><h2 className="text-lg font-bold text-slate-800 sm:text-xl">Katalog Lengkap Kebutuhan Harian</h2><p className="text-xs text-slate-500">{products.length} produk tersedia di Grosiria</p></div>
                    </div>
                    <div className="grid grid-cols-2 gap-3.5 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
                        {products.length ? <ProductGrid products={products} quantities={quantities} onCartChange={updateCart} /> : (
                            <div className="col-span-full rounded-xl border border-slate-200 bg-white p-10 text-center">
                                <i className="ph ph-magnifying-glass text-4xl text-slate-300" />
                                <h3 className="mt-3 font-bold text-slate-700">Produk tidak ditemukan</h3>
                                <p className="mt-2 text-sm text-slate-500">Coba gunakan kata pencarian lain atau pilih kategori berbeda.</p>
                                <a href="/#katalog" className="mt-4 inline-block rounded-lg bg-red-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-red-700">Reset Pencarian dan Kategori</a>
                            </div>
                        )}
                    </div>
                </section>
            </div>

            <section className="bg-gradient-to-b from-red-600 to-red-800 px-4 py-12 text-white sm:px-6">
                <div className="mx-auto max-w-5xl space-y-8 text-center">
                    <h2 className="text-xl font-bold sm:text-2xl">Yuk, belanja di Grosiria dan Dapatkan Keuntungannya!</h2>
                    <div className="grid grid-cols-2 gap-6 md:grid-cols-4">
                        <div className="space-y-2"><div className="text-4xl">🏪</div><h3 className="text-sm font-bold">Pickup Toko Bebas Ongkir</h3><p className="text-xs text-red-100">Ambil pesanan di Toko Utama dengan Kode PIN Pickup.</p></div>
                        <div className="space-y-2"><div className="text-4xl">🚚</div><h3 className="text-sm font-bold">Sameday Kurir Toko</h3><p className="text-xs text-red-100">Pesanan diantar langsung dari Toko Utama Grosiria.</p></div>
                        <div className="space-y-2"><div className="text-4xl">🏆</div><h3 className="text-sm font-bold">G-Poin Terintegrasi</h3><p className="text-xs text-red-100">Kumpulkan poin dan tukarkan dengan voucher belanja.</p></div>
                        <div className="space-y-2"><div className="text-4xl">🛡️</div><h3 className="text-sm font-bold">Produk Lebih Lengkap</h3><p className="text-xs text-red-100">Kebutuhan sembako, grosir, dan eceran dalam satu tempat.</p></div>
                    </div>
                </div>
            </section>
        </div>
    );
}
