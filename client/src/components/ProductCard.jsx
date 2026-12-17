import React, { useEffect, useState } from 'react';
import { apiRequest, errorMessage, formatRupiah } from '../api.js';
import { useFeedback } from './FeedbackProvider.jsx';
import ProductArtwork from './ProductArtwork.jsx';

export default function ProductCard({ product, cartQty = 0, onCartChange }) {
    const [quantity, setQuantity] = useState(cartQty);
    const [pending, setPending] = useState(false);
    const { notify } = useFeedback();
    const basePrice = Number(product.base_price) || 0;
    const price = Number(product.discount_price ?? product.base_price) || 0;
    const stock = Number(product.stock) || 0;
    const discount = basePrice > 0 && price < basePrice
        ? Math.round(((basePrice - price) / basePrice) * 100)
        : 0;

    useEffect(() => setQuantity(cartQty), [cartQty]);

    async function updateCart(delta) {
        if (pending) {
            return;
        }

        setPending(true);

        try {
            const response = await apiRequest('post', '/api/v1/cart/update', {
                product_id: product.id,
                delta,
            });
            setQuantity(response.data.quantity);
            onCartChange(product.id, response.data.quantity, response.data.cart_count);
        } catch (error) {
            if (error.response?.status === 401) {
                window.location.assign('/login');
                return;
            }

            notify(errorMessage(error));
        } finally {
            setPending(false);
        }
    }

    return (
        <div className="group relative flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition-all hover:shadow-md">
            {discount > 0 && (
                <div className="absolute right-0 top-0 z-10 rounded-bl-xl bg-amber-500 px-2.5 py-1 text-xs font-extrabold text-white">{discount}%</div>
            )}
            <div className="absolute left-2 top-2 z-10">
                <span className="rounded bg-red-700 px-1.5 py-0.5 text-[9px] font-extrabold text-white">+{product.bonus_points || 0} Poin</span>
            </div>
            <div className="flex-1 cursor-pointer p-3 pb-2">
                <ProductArtwork product={product} />
                <h3 className="mt-2.5 min-h-[36px] line-clamp-2 text-xs font-medium text-slate-800 group-hover:text-red-700 sm:text-sm">{product.name || 'Produk Grosiria'}</h3>
                <div className="mt-2 flex min-h-[42px] flex-col justify-end">
                    {stock <= 0 ? (
                        <div className="rounded-md border border-red-200 bg-red-50 px-2 py-1 text-[10px] text-red-700">Stok produk sedang habis</div>
                    ) : (
                        <>
                            {discount > 0
                                ? <div className="text-[11px] text-slate-400 line-through">{formatRupiah(basePrice)}</div>
                                : <div className="h-[11px]" />}
                            <div className="text-sm font-extrabold text-red-700 sm:text-base">{formatRupiah(price)}</div>
                        </>
                    )}
                </div>
                <div className="mt-2 flex items-center justify-between gap-1 border-t border-slate-100 pt-2 text-[10px]">
                    <span className="font-semibold text-amber-600">◷ Kurir / Pickup</span>
                    <span className="text-slate-400">{new Intl.NumberFormat('id-ID').format(product.sold_count || 0)} terjual</span>
                </div>
            </div>
            <div className="p-3 pt-0">
                {stock <= 0 ? (
                    <button type="button" disabled className="w-full cursor-not-allowed rounded-lg bg-slate-200 py-2 text-xs font-bold text-slate-500">Tidak Tersedia</button>
                ) : quantity <= 0 ? (
                    <button type="button" disabled={pending} onClick={() => updateCart(1)} className="w-full rounded-lg bg-red-700 py-2 text-xs font-bold text-white transition hover:bg-red-800">Beli</button>
                ) : (
                    <div className="flex items-center justify-between rounded-lg border border-red-700 bg-red-50 p-1">
                        <button type="button" disabled={pending} onClick={() => updateCart(-1)} className="h-7 w-7 rounded-md bg-white font-bold text-red-700">−</button>
                        <span className="text-xs font-extrabold text-red-700">{quantity} {product.unit || 'pcs'}</span>
                        <button type="button" disabled={pending} onClick={() => updateCart(1)} className="h-7 w-7 rounded-md bg-red-700 font-bold text-white">+</button>
                    </div>
                )}
            </div>
        </div>
    );
}
