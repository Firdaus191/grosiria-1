import React from 'react';
import { apiUrl, formatDate, formatRupiah } from '../api.js';
import useApiResource from '../useApiResource.js';

const orderStatuses = {
    pending_payment: ['Menunggu Pembayaran', 'bg-amber-100 text-amber-700'],
    processing: ['Pesanan Diproses', 'bg-blue-100 text-blue-700'],
    ready_for_pickup: ['Siap Diambil', 'bg-purple-100 text-purple-700'],
    on_delivery: ['Dalam Pengiriman', 'bg-indigo-100 text-indigo-700'],
    completed: ['Pesanan Selesai', 'bg-green-100 text-green-700'],
    cancelled: ['Pesanan Dibatalkan', 'bg-red-100 text-red-700'],
};

const paymentStatuses = {
    pending: 'Menunggu pembayaran',
    settlement: 'Lunas',
    capture: 'Terkonfirmasi',
    deny: 'Ditolak',
    cancel: 'Dibatalkan',
    expire: 'Kedaluwarsa',
    refund: 'Dikembalikan',
};

export default function Orders() {
    const { data: orders, error, loading } = useApiResource('/api/v1/orders');
    const createdOrder = new URLSearchParams(window.location.search).get('created');

    if (loading) return <div className="mx-auto max-w-7xl px-4 py-10 text-sm text-slate-500">Memuat pesanan...</div>;
    if (error) return <div role="alert" className="mx-auto max-w-7xl px-4 py-10 text-sm text-red-700">{error}</div>;

    return (
        <div className="mx-auto max-w-7xl px-4 py-10">
            <div className="mb-8">
                <h1 className="text-3xl font-extrabold text-slate-900">Lacak Pesanan & Struk</h1>
                <p className="mt-2 text-sm text-slate-500">Pantau status pesanan dan lihat detail transaksi Grosiria Anda.</p>
            </div>
            {createdOrder && (
                <div role="status" className="mb-6 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">
                    Pesanan {createdOrder} berhasil dibuat. Pembayaran dilakukan secara tunai.
                </div>
            )}
            {orders?.length === 0 ? (
                <div className="rounded-2xl border border-slate-200 bg-white p-10 text-center">
                    <div className="mb-4 text-5xl">🛒</div>
                    <h2 className="text-xl font-bold text-slate-800">Belum Ada Pesanan</h2>
                    <p className="mt-2 text-sm text-slate-500">Pesanan yang Anda buat akan muncul di halaman ini.</p>
                    <a href="/" className="mt-6 inline-block rounded-xl bg-[#cc0808] px-6 py-3 text-sm font-bold text-white hover:bg-red-700">Mulai Belanja</a>
                </div>
            ) : (
                <div className="space-y-6">
                    {orders?.map((order) => {
                        const [statusLabel, statusColor] = orderStatuses[order.order_status] || [
                            order.order_status.replaceAll('_', ' '),
                            'bg-slate-100 text-slate-600',
                        ];
                        const paid = ['settlement', 'capture'].includes(order.payment?.transaction_status);
                        const discount = Number(order.voucher_discount_amount || 0) + Number(order.points_discount_amount || 0);

                        return (
                            <div key={order.id} className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                                <div className="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <p className="text-xs font-semibold uppercase tracking-wider text-slate-400">Nomor Pesanan</p>
                                        <p className="mt-1 font-extrabold text-slate-900">{order.order_number}</p>
                                        <p className="mt-1 text-xs text-slate-500">{formatDate(order.created_at)}</p>
                                    </div>
                                    <span className={`inline-flex w-fit rounded-full px-4 py-2 text-xs font-bold ${statusColor}`}>{statusLabel}</span>
                                </div>

                                <div className="grid grid-cols-1 gap-6 p-5 lg:grid-cols-3">
                                    <div className="lg:col-span-2">
                                        <h3 className="mb-4 text-sm font-extrabold text-slate-800">Detail Produk</h3>
                                        <div className="space-y-4">
                                            {order.items.map((item) => (
                                                <div key={item.id} className="flex items-start justify-between gap-4 border-b border-slate-100 pb-4 last:border-0">
                                                    <div><p className="text-sm font-bold text-slate-800">{item.product_name_snapshot}</p><p className="mt-1 text-xs text-slate-500">{item.quantity} × {formatRupiah(item.unit_price_snapshot)}</p></div>
                                                    <p className="whitespace-nowrap text-sm font-bold text-slate-800">{formatRupiah(item.subtotal)}</p>
                                                </div>
                                            ))}
                                        </div>

                                        <div className="mt-5 rounded-xl bg-slate-50 p-4">
                                            <h3 className="text-sm font-extrabold text-slate-800">Informasi Pemenuhan Pesanan</h3>
                                            {order.fulfillment_method === 'delivery' ? (
                                                <>
                                                    <p className="mt-3 text-xs font-bold text-slate-500"><i className="ph ph-truck mr-1" />DELIVERY</p>
                                                    {order.address ? (
                                                        <>
                                                            <p className="mt-2 text-sm font-bold text-slate-800">{order.address.recipient_name}</p>
                                                            <p className="mt-1 text-sm text-slate-600">{order.address.phone}</p>
                                                            <p className="mt-1 text-sm text-slate-600">{order.address.full_address}</p>
                                                            {order.address.postal_code && <p className="mt-1 text-sm text-slate-600">Kode Pos: {order.address.postal_code}</p>}
                                                        </>
                                                    ) : <p className="mt-2 text-sm text-slate-500">Informasi alamat tidak tersedia.</p>}
                                                    <p className="mt-3 text-xs text-slate-500">Pembayaran tunai kepada kurir saat pesanan diterima.</p>
                                                </>
                                            ) : (
                                                <>
                                                    <p className="mt-3 text-xs font-bold text-slate-500"><i className="ph ph-storefront mr-1" />PICK UP</p>
                                                    <p className="mt-2 text-sm text-slate-600">Silakan datang ke toko Grosiria untuk mengambil pesanan dan melakukan pembayaran tunai.</p>
                                                    {paid && order.pickup_code ? (
                                                        <div className="mt-4 rounded-lg border border-dashed border-[#cc0808] bg-white p-4">
                                                            <p className="text-xs font-bold text-slate-500">KODE PENGAMBILAN</p>
                                                            <p className="mt-1 text-2xl font-extrabold tracking-widest text-[#cc0808]">{order.pickup_code}</p>
                                                        </div>
                                                    ) : (
                                                        <p className="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm font-medium text-amber-800">Kode Pickup diterbitkan setelah pembayaran dikonfirmasi oleh Admin.</p>
                                                    )}
                                                </>
                                            )}
                                        </div>
                                    </div>

                                    <div>
                                        <div className="rounded-xl border border-slate-200 p-5">
                                            <h3 className="mb-4 text-sm font-extrabold text-slate-800">Ringkasan Pesanan</h3>
                                            <div className="space-y-3 text-sm">
                                                <div className="flex justify-between gap-3"><span className="text-slate-500">Subtotal</span><span className="font-semibold text-slate-800">{formatRupiah(order.subtotal_amount)}</span></div>
                                                <div className="flex justify-between gap-3"><span className="text-slate-500">Ongkos Kirim</span><span className="font-semibold text-slate-800">{formatRupiah(order.shipping_cost)}</span></div>
                                                <div className="flex justify-between gap-3"><span className="text-slate-500">Diskon</span><span className="font-semibold text-slate-800">{formatRupiah(discount)}</span></div>
                                                <div className="border-t border-slate-200 pt-3"><div className="flex justify-between gap-3"><span className="font-extrabold text-slate-900">Total</span><span className="text-base font-extrabold text-[#cc0808]">{formatRupiah(order.grand_total)}</span></div></div>
                                            </div>
                                            <div className="mt-5 rounded-lg bg-amber-50 p-3">
                                                <p className="text-xs font-bold text-amber-800">PEMBAYARAN TUNAI</p>
                                                <p className="mt-1 text-xs text-amber-700">{order.fulfillment_method === 'delivery' ? 'Bayar kepada kurir saat pesanan diterima.' : 'Bayar tunai saat mengambil pesanan di toko.'}</p>
                                            </div>
                                            <p className="mt-4 text-xs text-slate-400">Status pembayaran: <span className="font-bold text-slate-600">{paymentStatuses[order.payment?.transaction_status] || 'Belum tersedia'}</span></p>
                                            {paid && (
                                                <>
                                                    <div role="status" aria-live="polite" className="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                                                        <p className="flex items-center gap-2 text-sm font-bold text-emerald-800"><i className="ph ph-check-circle text-lg" aria-hidden="true" />Pembayaran terkonfirmasi</p>
                                                        <p className="mt-1 text-xs text-emerald-700">{order.payment.paid_at ? `Dikonfirmasi ${formatDate(order.payment.paid_at)}.` : 'Pembayaran pesanan ini telah diterima.'} Struk PDF tersedia untuk diunduh.</p>
                                                    </div>
                                                    <a href={apiUrl(`/api/v1/orders/${order.id}/receipt`)} className="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#cc0808] px-4 py-3 text-sm font-bold text-white transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2" aria-label={`Unduh struk PDF pesanan ${order.order_number}`}>
                                                        <i className="ph ph-file-pdf text-lg" aria-hidden="true" />Unduh Struk PDF
                                                    </a>
                                                </>
                                            )}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
