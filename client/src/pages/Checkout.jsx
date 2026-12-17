import React, { useMemo, useState } from 'react';
import { apiRequest, errorMessage, formatRupiah } from '../api.js';
import { useFeedback } from '../components/FeedbackProvider.jsx';
import useApiResource from '../useApiResource.js';

function cartTotals(items) {
    return items.reduce((totals, item) => {
        const product = item.product;

        if (!product) {
            return totals;
        }

        const quantity = Number(item.quantity);
        const normal = Number(product.base_price) || 0;
        const price = Number(product.discount_price ?? product.base_price) || 0;

        totals.subtotalNormal += normal * quantity;
        totals.subtotalDiscounted += price * quantity;
        totals.totalItems += quantity;
        totals.points += (Number(product.bonus_points) || 0) * quantity;
        return totals;
    }, { subtotalNormal: 0, subtotalDiscounted: 0, totalItems: 0, points: 0 });
}

export default function Checkout({ onCartCountChange }) {
    const cartResource = useApiResource('/api/v1/cart');
    const accountResource = useApiResource('/api/v1/account');
    const [fulfillment, setFulfillment] = useState('delivery');
    const [error, setError] = useState('');
    const [pending, setPending] = useState(false);
    const [selectedUserVoucherId, setSelectedUserVoucherId] = useState(
        new URLSearchParams(window.location.search).get('voucher') || '',
    );
    const { confirm } = useFeedback();
    const items = cartResource.data?.items || [];
    const totals = useMemo(() => cartTotals(items), [items]);
    const address = accountResource.data?.addresses?.[0] || null;
    const shippingCost = fulfillment === 'pickup' || totals.subtotalDiscounted >= 100000 ? 0 : 10000;
    const availableVouchers = accountResource.data?.available_vouchers || [];
    const selectedUserVoucher = availableVouchers.find((item) => String(item.id) === selectedUserVoucherId);
    const selectedVoucher = selectedUserVoucher?.voucher;
    const voucherMinimumMet = selectedVoucher
        ? totals.subtotalDiscounted >= Number(selectedVoucher.min_purchase_amount)
        : true;
    let voucherDiscount = 0;
    if (selectedVoucher && voucherMinimumMet) {
        voucherDiscount = selectedVoucher.discount_type === 'percentage'
            ? Math.round(totals.subtotalDiscounted * Number(selectedVoucher.discount_value) / 100)
            : Number(selectedVoucher.discount_value);
        if (selectedVoucher.max_discount_amount !== null) {
            voucherDiscount = Math.min(voucherDiscount, Number(selectedVoucher.max_discount_amount));
        }
        voucherDiscount = Math.min(voucherDiscount, totals.subtotalDiscounted);
    }
    const grandTotal = Math.max(0, totals.subtotalDiscounted - voucherDiscount) + shippingCost;
    const pointMultiplier = Number(accountResource.data?.user?.point_multiplier) || 1;
    const pointsEstimate = Math.round(totals.points * pointMultiplier);

    function updateLocalCart(productId, quantity) {
        cartResource.setData((current) => {
            if (!current) return current;
            const items = quantity <= 0
                ? current.items.filter((item) => item.product_id !== productId)
                : current.items.map((item) => item.product_id === productId ? { ...item, quantity } : item);
            const nextTotals = cartTotals(items);

            return {
                ...current,
                items,
                cart_count: nextTotals.totalItems,
                subtotal_normal: nextTotals.subtotalNormal,
                subtotal_discounted: nextTotals.subtotalDiscounted,
                product_discount: nextTotals.subtotalNormal - nextTotals.subtotalDiscounted,
                points_estimate: nextTotals.points,
            };
        });
    }

    async function changeQuantity(productId, delta) {
        setError('');

        try {
            const response = await apiRequest('post', '/api/v1/cart/update', {
                product_id: productId,
                delta,
            });
            updateLocalCart(productId, response.data.quantity);
            onCartCountChange(response.data.cart_count);
        } catch (requestError) {
            setError(errorMessage(requestError));
        }
    }

    async function removeItem(productId) {
        confirm({
            title: 'Hapus produk dari keranjang?',
            message: 'Produk ini akan dihapus dari keranjang belanja Anda.',
            confirmLabel: 'Hapus produk',
            onConfirm: async () => {
                setError('');

                try {
                    const response = await apiRequest('delete', '/api/v1/cart/items', { product_id: productId });
                    updateLocalCart(productId, 0);
                    onCartCountChange(response.data.cart_count);
                } catch (requestError) {
                    setError(errorMessage(requestError));
                }
            },
        });
    }

    async function submitCheckout() {
        if (!voucherMinimumMet) {
            setError(`Minimum belanja voucher adalah ${formatRupiah(selectedVoucher.min_purchase_amount)}.`);
            return;
        }

        confirm({
            title: 'Konfirmasi pesanan',
            message: 'Pastikan metode pengiriman dan ringkasan belanja sudah benar sebelum membuat pesanan.',
            confirmLabel: 'Buat pesanan',
            onConfirm: async () => {
                setPending(true);
                setError('');

                try {
                    const response = await apiRequest('post', '/api/v1/checkout', {
                        fulfillment_method: fulfillment,
                        user_voucher_id: selectedUserVoucherId || null,
                    });
                    onCartCountChange(0);
                    window.location.assign(`/orders?created=${encodeURIComponent(response.data.data.order_number)}`);
                } catch (requestError) {
                    setError(errorMessage(requestError));
                    setPending(false);
                }
            },
        });
    }

    if (cartResource.loading || accountResource.loading) {
        return <div className="mx-auto max-w-[1280px] px-4 py-10 text-sm text-slate-500">Memuat keranjang...</div>;
    }

    if (cartResource.error || accountResource.error) {
        return <div role="alert" className="mx-auto max-w-[1280px] px-4 py-10 text-sm text-red-700">{cartResource.error || accountResource.error}</div>;
    }

    return (
        <div className="min-h-screen bg-[#f4f6f9] text-slate-800">
            <div className="mx-auto max-w-[1280px] px-4 pb-16 pt-7">
                <div className="mb-6">
                    <h1 className="text-xl font-extrabold tracking-tight text-slate-900">Keranjang & Omnichannel Checkout</h1>
                    <p className="mt-1 text-xs text-slate-500">Sinkronisasi keranjang, pesanan, voucher, dan konfirmasi pembayaran tunai</p>
                </div>
                {error && <div role="alert" className="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{error}</div>}

                {items.length === 0 ? (
                    <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                        <section className="min-w-0 rounded-2xl border border-slate-200 bg-white p-10 text-center shadow-sm lg:col-span-8 md:p-16">
                            <div className="mx-auto mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-red-50"><i className="ph ph-shopping-cart text-4xl text-red-600" /></div>
                            <h2 className="text-xl font-extrabold text-slate-900">Keranjang Anda saat ini masih kosong</h2>
                            <p className="mx-auto mt-3 max-w-lg text-sm text-slate-500">Yuk, tambahkan produk kebutuhan harian Anda dari Beranda Katalog Grosiria!</p>
                            <a href="/" className="mt-7 inline-flex items-center gap-2 rounded-xl bg-[#cc0808] px-8 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-red-700"><i className="ph ph-shopping-bag text-lg" />Belanja Sekarang</a>
                        </section>
                        <aside className="min-w-0 lg:col-span-4">
                            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                <h2 className="mb-5 text-sm font-extrabold text-slate-900">Ringkasan Pesanan</h2>
                                <div className="space-y-4 text-xs">
                                    <div className="flex justify-between text-slate-500"><span>Subtotal</span><span className="font-semibold text-slate-800">Rp 0</span></div>
                                    <div className="flex justify-between text-slate-500"><span>Diskon</span><span className="font-semibold text-slate-800">Rp 0</span></div>
                                </div>
                                <div className="my-5 border-t border-slate-200" />
                                <div className="flex items-center justify-between gap-2"><span className="text-sm font-extrabold text-slate-900">Total Belanja</span><span className="text-lg font-extrabold text-slate-900">Rp 0</span></div>
                                <button type="button" disabled className="mt-5 w-full cursor-not-allowed rounded-xl bg-slate-200 py-3 text-xs font-extrabold text-slate-400">CHECKOUT</button>
                            </section>
                        </aside>
                    </div>
                ) : (
                    <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                        <div className="min-w-0 space-y-5 lg:col-span-8">
                            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                <div className="mb-4 flex items-center justify-between gap-3">
                                    <div>
                                        <h2 className="text-sm font-extrabold text-slate-900">Metode Pemenuhan Pesanan (orders.fulfillment_method)</h2>
                                        <p className="mt-1 text-[11px] text-slate-500">Grosiria beroperasi sebagai Single-Store: pilih diantar Kurir Toko atau Ambil di Toko Utama</p>
                                    </div>
                                    <span className="shrink-0 rounded-full bg-red-50 px-3 py-1 text-[10px] font-bold text-red-700">Tanpa Pilih Cabang</span>
                                </div>
                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <button type="button" onClick={() => setFulfillment('delivery')} className={`flex min-h-[72px] items-center gap-3 rounded-xl border-2 p-4 text-left transition ${fulfillment === 'delivery' ? 'border-red-600 bg-red-50/20' : 'border-slate-200 bg-white'}`}>
                                        <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100"><i className="ph ph-truck text-xl text-slate-600" /></span>
                                        <span><span className="block text-xs font-extrabold text-slate-800">Delivery (Kirim via Kurir Toko)</span><span className="mt-1 block text-[10px] text-slate-500">Ongkir Rp 10.000 (Gratis min. belanja Rp 100.000)</span></span>
                                    </button>
                                    <button type="button" onClick={() => setFulfillment('pickup')} className={`flex min-h-[72px] items-center gap-3 rounded-xl border-2 p-4 text-left transition ${fulfillment === 'pickup' ? 'border-red-600 bg-red-50/20' : 'border-slate-200 bg-white'}`}>
                                        <span className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-lg ${fulfillment === 'pickup' ? 'bg-red-600 text-white' : 'bg-slate-100 text-slate-600'}`}><i className="ph ph-storefront text-xl" /></span>
                                        <span><span className="block text-xs font-extrabold text-slate-800">Pickup (Ambil di Toko Utama)</span><span className="mt-1 block text-[10px] font-semibold text-emerald-700">Bebas Ongkir (Rp 0) + Kode PIN Pickup Kasir</span></span>
                                    </button>
                                </div>
                                {fulfillment === 'pickup' && (
                                    <div className="mt-4 flex items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50/60 p-4">
                                        <div className="flex gap-2"><i className="ph ph-key text-lg text-red-600" /><div><h3 className="text-xs font-extrabold text-slate-800">Mekanisme Pickup di Toko Utama Grosiria</h3><p className="mt-1 text-[11px] text-slate-600">Setelah pembayaran terverifikasi, sistem menerbitkan Kode PIN Pickup (pickup_code) untuk ditunjukkan ke kasir Toko Utama.</p></div></div>
                                        <div className="shrink-0 rounded-xl border border-amber-300 bg-white px-4 py-3 text-center"><p className="text-[9px] font-bold text-slate-400">ESTIMASI PIN PICKUP</p><p className="text-sm font-extrabold tracking-wider text-red-700">Terbit setelah bayar</p></div>
                                    </div>
                                )}
                                {fulfillment === 'delivery' && (
                                    <>
                                        <div className="mt-4 rounded-xl border border-slate-200 bg-white p-4">
                                            <div className="mb-3 flex items-center justify-between"><h3 className="text-sm font-extrabold text-slate-900">Alamat Pengiriman</h3><span className="text-xs font-bold text-green-600"><i className="ph ph-check-circle" /> Alamat terpilih</span></div>
                                            {address ? (
                                                <div className="space-y-1 text-xs text-slate-600"><p className="font-bold text-slate-900">{address.recipient_name}</p><p>{address.phone}</p><p>{address.full_address}</p>{address.postal_code && <p>Kode Pos: {address.postal_code}</p>}</div>
                                            ) : (
                                                <p className="text-xs text-red-600">Anda belum memiliki alamat pengiriman. Silakan tambahkan alamat terlebih dahulu. <a href="/account" className="font-bold underline">Kelola alamat</a></p>
                                            )}
                                        </div>
                                        <div className="mt-4 rounded-xl border border-blue-100 bg-blue-50/50 p-4">
                                            <div className="flex items-center gap-2"><i className="ph ph-truck text-lg text-blue-600" /><p className="text-xs font-bold text-slate-800">Pengiriman oleh Kurir Toko Grosiria</p></div>
                                            <p className="mt-1 text-[11px] text-slate-500">Ongkos kirim Rp 10.000. Gratis ongkir untuk subtotal belanja minimal Rp 100.000.</p>
                                        </div>
                                    </>
                                )}
                            </section>

                            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                <div className="flex items-center justify-between gap-3 border-b border-slate-100 pb-4">
                                    <button type="button" className="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-blue-700 hover:bg-blue-50"><i className="ph ph-trash" />Hapus Semua</button>
                                    <div className="flex items-center gap-2 text-xs font-bold text-slate-700"><i className="ph ph-lightning text-lg text-red-600" />Siap Ambil di Toko Utama (15 Menit)</div>
                                </div>
                                <div className="divide-y divide-slate-100">
                                    {items.map((item) => {
                                        const product = item.product;
                                        if (!product) return null;
                                        const normalPrice = Number(product.base_price) || 0;
                                        const price = Number(product.discount_price ?? product.base_price) || 0;
                                        const discount = normalPrice > 0 && price < normalPrice ? Math.round(((normalPrice - price) / normalPrice) * 100) : 0;
                                        return (
                                            <article key={item.id} className="flex flex-col gap-4 py-5 sm:flex-row sm:items-center">
                                                <div className="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-100 bg-white">
                                                    {product.image_path ? <img src={`/storage/${product.image_path}`} alt={product.name} className="h-full w-full object-contain" /> : <i className="ph ph-package text-3xl text-slate-300" />}
                                                </div>
                                                <div className="min-w-0 flex-1">
                                                    <h3 className="text-sm font-semibold leading-snug text-slate-800">{product.name}</h3>
                                                    {discount > 0 && <p className="mt-1 text-[10px] text-slate-400 line-through">{formatRupiah(normalPrice)}</p>}
                                                    <div className="mt-1 flex flex-wrap items-center gap-2">
                                                        {discount > 0 && <span className="rounded bg-amber-500 px-1.5 py-1 text-[9px] font-extrabold text-white">{discount}%</span>}
                                                        <span className="text-sm font-extrabold text-slate-900">{formatRupiah(price)}</span>
                                                        {product.bonus_points > 0 && <span className="rounded bg-amber-50 px-1.5 py-1 text-[10px] font-bold text-amber-700">+{new Intl.NumberFormat('id-ID').format(product.bonus_points * item.quantity)} Poin</span>}
                                                    </div>
                                                </div>
                                                <div className="flex items-center justify-between gap-3 sm:justify-end">
                                                    <div className="flex items-center gap-3">
                                                        <button type="button" onClick={() => changeQuantity(product.id, -1)} className="flex h-7 w-7 items-center justify-center rounded-full border border-blue-300 text-blue-700 hover:bg-blue-50"><i className="ph ph-minus" /></button>
                                                        <span className="min-w-4 text-center text-sm font-semibold">{item.quantity}</span>
                                                        <button type="button" onClick={() => changeQuantity(product.id, 1)} className="flex h-7 w-7 items-center justify-center rounded-full border border-blue-300 text-blue-700 hover:bg-blue-50"><i className="ph ph-plus" /></button>
                                                    </div>
                                                    <span className="min-w-[105px] whitespace-nowrap text-right text-sm font-extrabold text-red-700">{formatRupiah(price * item.quantity)}</span>
                                                    <button type="button" onClick={() => removeItem(product.id)} className="text-lg text-blue-600 transition hover:text-red-600" title="Hapus produk"><i className="ph ph-trash" /></button>
                                                </div>
                                            </article>
                                        );
                                    })}
                                </div>
                            </section>
                        </div>

                        <aside className="min-w-0 lg:col-span-4">
                            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:sticky lg:top-5">
                                <h2 className="mb-5 text-sm font-extrabold text-slate-900">Ringkasan Pesanan</h2>
                                <div className="space-y-4 text-xs">
                                    <div className="flex justify-between gap-3 text-slate-500"><span>Subtotal</span><span className="whitespace-nowrap font-semibold text-slate-800">{formatRupiah(totals.subtotalNormal)}</span></div>
                                    <div className="flex justify-between gap-3 text-slate-500"><span>Diskon</span><span className="whitespace-nowrap font-semibold text-emerald-700">- {formatRupiah(totals.subtotalNormal - totals.subtotalDiscounted)}</span></div>
                                    {availableVouchers.length > 0 && (
                                        <div className="space-y-2 border-t border-slate-100 pt-4">
                                            <label htmlFor="checkout-voucher" className="font-bold text-slate-700">Voucher Saya</label>
                                            <select id="checkout-voucher" value={selectedUserVoucherId} onChange={(event) => setSelectedUserVoucherId(event.target.value)} className="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:border-red-500 focus:outline-none">
                                                <option value="">Tanpa voucher</option>
                                                {availableVouchers.map((item) => (
                                                    <option key={item.id} value={item.id}>{item.voucher.code} — {item.voucher.title}</option>
                                                ))}
                                            </select>
                                            {selectedVoucher && (
                                                <p className={voucherMinimumMet ? 'text-emerald-700' : 'text-amber-700'}>
                                                    {voucherMinimumMet
                                                        ? `Potongan voucher: ${formatRupiah(voucherDiscount)}`
                                                        : `Minimum belanja ${formatRupiah(selectedVoucher.min_purchase_amount)} belum terpenuhi.`}
                                                </p>
                                            )}
                                        </div>
                                    )}
                                    {voucherDiscount > 0 && <div className="flex justify-between gap-3 text-slate-500"><span>Potongan voucher</span><span className="whitespace-nowrap font-semibold text-emerald-700">- {formatRupiah(voucherDiscount)}</span></div>}
                                    <div className="flex justify-between gap-3 text-slate-500"><span>Ongkos Kirim</span><span className="whitespace-nowrap font-semibold text-slate-800">{formatRupiah(shippingCost)}</span></div>
                                </div>
                                <div className="my-5 border-t border-slate-200" />
                                <div className="flex items-center justify-between gap-3"><span className="text-sm font-extrabold text-slate-900">Total Belanja</span><span className="whitespace-nowrap text-xl font-extrabold text-red-700">{formatRupiah(grandTotal)}</span></div>
                                <div className="mt-3 flex justify-between gap-2 rounded-lg bg-amber-50 px-3 py-2 text-[10px] text-amber-800"><span>Estimasi G-Poin ({(accountResource.data?.user?.member_tier || 'reguler').toUpperCase()} ×{pointMultiplier}):</span><strong>+{new Intl.NumberFormat('id-ID').format(pointsEstimate)} Poin</strong></div>
                                <button type="button" disabled={pending} onClick={submitCheckout} className="mt-5 w-full rounded-xl bg-[#cc0808] py-3 text-xs font-extrabold text-white transition hover:bg-red-700 disabled:opacity-60">{pending ? 'MEMPROSES...' : 'CHECKOUT'}</button>
                            </section>
                        </aside>
                    </div>
                )}
            </div>
        </div>
    );
}
