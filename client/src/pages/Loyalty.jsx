import React, { useMemo, useState } from 'react';
import { apiRequest, errorMessage, formatDate, formatRupiah } from '../api.js';
import { useFeedback } from '../components/FeedbackProvider.jsx';
import useApiResource from '../useApiResource.js';

const tiers = {
    reguler: { name: 'Reguler', multiplier: '1.0x', minimum: 0, gradient: 'from-slate-600 via-slate-700 to-slate-950', badge: 'bg-slate-200 text-slate-800' },
    silver: { name: 'Silver', multiplier: '1.2x', minimum: 1000000, gradient: 'from-slate-400 via-slate-500 to-slate-800', badge: 'bg-slate-200 text-slate-800' },
    gold: { name: 'Gold', multiplier: '1.5x', minimum: 2000000, gradient: 'from-amber-500 via-orange-600 to-amber-950', badge: 'bg-yellow-300 text-amber-950' },
    platinum: { name: 'Platinum', multiplier: '2.0x', minimum: 5000000, gradient: 'from-indigo-800 via-indigo-950 to-slate-950', badge: 'bg-amber-300 text-amber-950' },
};

const ledgerFilters = [
    ['all', 'Semua'],
    ['earn', 'Earn'],
    ['redeem', 'Redeem'],
    ['adjust', 'Adjust'],
    ['expire', 'Expire'],
];

export default function Loyalty() {
    const { data, error, loading, refresh } = useApiResource('/api/v1/loyalty');
    const [ledgerFilter, setLedgerFilter] = useState('all');
    const [claimingVoucherId, setClaimingVoucherId] = useState(null);
    const { confirm, notify } = useFeedback();

    const filteredLedgers = useMemo(() => (
        (data?.point_ledgers || []).filter((entry) => ledgerFilter === 'all' || entry.transaction_type === ledgerFilter)
    ), [data, ledgerFilter]);

    if (loading) return <div className="mx-auto max-w-7xl px-4 py-10 text-sm text-slate-500">Memuat G-Poin...</div>;
    if (error) return <div role="alert" className="mx-auto max-w-7xl px-4 py-10 text-sm text-red-700">{error}</div>;
    if (!data) return null;

    const { user, total_spent: totalSpent, user_vouchers: userVouchers, vouchers } = data;
    const currentTier = user.member_tier || 'reguler';
    const tier = tiers[currentTier] || tiers.reguler;
    const currentIndex = Object.keys(tiers).indexOf(currentTier);
    const nextTier = currentIndex >= 0 ? Object.keys(tiers)[currentIndex + 1] : null;
    const currentMinimum = tiers[currentTier]?.minimum || 0;
    const nextMinimum = nextTier ? tiers[nextTier].minimum : null;
    const progress = nextMinimum
        ? Math.min(100, Math.max(0, ((totalSpent - currentMinimum) / (nextMinimum - currentMinimum)) * 100))
        : 100;
    const wallet = userVouchers.filter((voucher) => voucher.status === 'available' && voucher.voucher);

    async function claimVoucher(voucher) {
        setClaimingVoucherId(voucher.id);

        try {
            const response = await apiRequest('post', `/api/v1/vouchers/${voucher.id}/claim`, {});
            notify(response.data.message, 'success');
            await refresh();
        } catch (requestError) {
            if (requestError.response?.status === 401) {
                const redirect = encodeURIComponent(`${window.location.pathname}${window.location.search}`);
                window.location.assign(`/login?redirect=${redirect}`);
                return;
            }

            notify(errorMessage(requestError));
        } finally {
            setClaimingVoucherId(null);
        }
    }

    function requestVoucherClaim(voucher) {
        const pointsCost = Number(voucher.points_cost);
        confirm({
            title: pointsCost > 0 ? 'Tukar G-Poin dengan voucher?' : 'Klaim voucher gratis?',
            message: pointsCost > 0
                ? `${new Intl.NumberFormat('id-ID').format(pointsCost)} G-Poin akan dipotong dari saldo Anda.`
                : 'Voucher ini akan ditambahkan ke Dompet Voucher Anda.',
            confirmLabel: pointsCost > 0 ? 'Tukar poin' : 'Klaim voucher',
            onConfirm: () => claimVoucher(voucher),
        });
    }

    return (
        <div className="mx-auto max-w-7xl space-y-8 px-4 py-8">
            <div>
                <div className="mb-2 flex items-center gap-2 text-sm text-slate-500"><a href="/" className="hover:text-red-600">Beranda</a><span>/</span><span className="font-semibold text-slate-800">G-Poin</span></div>
                <h1 className="text-2xl font-extrabold text-slate-900 md:text-3xl">G-Poin & Member Loyalty</h1>
                <p className="mt-2 text-sm text-slate-500">Nikmati keuntungan member dan tukarkan poin Anda dengan voucher menarik.</p>
            </div>

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <div className="lg:col-span-5">
                    <div className={`relative min-h-[312px] overflow-hidden rounded-2xl bg-gradient-to-br p-6 text-white shadow-xl transition-all duration-500 ${tier.gradient}`}>
                        <div className="absolute -right-16 -top-16 h-56 w-56 rounded-full border-[25px] border-white/5" />
                        <div className="absolute -bottom-24 -right-5 h-64 w-64 rounded-full border-[30px] border-white/5" />
                        <div className="relative z-10 flex items-start justify-between">
                            <div>
                                <span className={`inline-flex rounded-full px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider ${tier.badge}`}>{currentTier === 'platinum' ? 'PLATINUM VIP' : `${currentTier.toUpperCase()} MEMBER`}</span>
                                <h2 className="mt-3 text-lg font-extrabold leading-tight">{user.name}</h2>
                                <p className="mt-1 text-xs text-white/70">ID Member: GRS-2026-{String(user.id).padStart(4, '0')} · {user.phone || '-'}</p>
                            </div>
                            <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-white/10 bg-white/10"><i className="ph-fill ph-medal text-2xl text-yellow-300" /></div>
                        </div>
                        <div className="relative z-10 mt-7 border-t border-white/20 pt-4">
                            <div className="flex items-end justify-between gap-3">
                                <div className="min-w-0">
                                    <p className="text-xs text-white/65">Saldo G-Poin Aktif</p>
                                    <p className="mt-1 text-3xl font-extrabold leading-none text-yellow-300">{new Intl.NumberFormat('id-ID').format(user.points_balance)} <span className="text-base text-white">Poin</span></p>
                                    <p className="mt-2 text-[11px] text-white/65">Setara potongan {formatRupiah(user.points_balance)} saat Checkout</p>
                                </div>
                                <div className="shrink-0 text-right">
                                    <p className="text-xs text-white/65">Multiplier</p>
                                    <p className="mt-1 text-2xl font-extrabold">{Number(user.point_multiplier || 1).toFixed(1)}x</p>
                                    <p className="text-[10px] text-white/65">Perolehan Poin</p>
                                </div>
                            </div>
                        </div>
                        <div className="relative z-10 mt-7">
                            <div className="mb-2 flex items-end justify-between gap-3">
                                <div><p className="text-[11px] text-white/65">Total Belanja</p><p className="mt-1 text-sm font-extrabold">{formatRupiah(totalSpent)}</p></div>
                                <div className="text-right"><p className="text-[11px] text-white/65">Target Level Berikutnya</p><p className="text-xs font-bold">{nextMinimum ? formatRupiah(nextMinimum) : 'Level tertinggi'}</p></div>
                            </div>
                            <div className="h-2 overflow-hidden rounded-full bg-black/20">
                                <div className="h-full rounded-full bg-yellow-400 transition-all duration-500" style={{ width: `${progress}%` }} />
                            </div>
                        </div>
                    </div>
                </div>

                <div className="space-y-5 lg:col-span-7">
                    <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div className="mb-4">
                            <h2 className="font-extrabold text-slate-900">Level Member Anda</h2>
                            <p className="mt-1 text-xs text-slate-500">Level diperbarui otomatis berdasarkan total pembayaran yang telah dikonfirmasi.</p>
                        </div>
                        <div className="space-y-2">
                            {Object.entries(tiers).map(([key, memberTier]) => (
                                <div key={key} className={`flex items-center justify-between rounded-xl border p-3 ${currentTier === key ? 'border-red-200 bg-red-50' : 'border-slate-100 bg-slate-50'}`}>
                                    <div className="flex items-center gap-3">
                                        <span className={`flex h-8 w-8 items-center justify-center rounded-full ${currentTier === key ? 'bg-red-700 text-white' : 'bg-white text-slate-500'}`}><i className="ph-fill ph-medal" aria-hidden="true" /></span>
                                        <div><p className="text-sm font-bold text-slate-800">{memberTier.name}</p><p className="text-[11px] text-slate-500">Belanja terbayar {memberTier.minimum === 0 ? 'mulai Rp 0' : `mulai ${formatRupiah(memberTier.minimum)}`}</p></div>
                                    </div>
                                    <span className={`text-xs font-extrabold ${currentTier === key ? 'text-red-700' : 'text-slate-500'}`}>{memberTier.multiplier}</span>
                                </div>
                            ))}
                        </div>
                        <p className="mt-3 text-xs text-slate-500">Multiplier poin aktual: <strong>{Number(user.point_multiplier || 1).toFixed(1)}x</strong>. Level ini juga tercatat di akun pelanggan pada Admin.</p>
                    </div>

                    <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div className="mb-4 flex items-center justify-between">
                            <div><h2 className="font-extrabold text-slate-900">Dompet Voucher Saya</h2><p className="mt-1 text-xs text-slate-500">Voucher yang sudah Anda klaim.</p></div>
                            <span className="rounded-full bg-green-50 px-3 py-1 text-xs font-bold text-green-700">{wallet.length} Tersedia</span>
                        </div>
                        <div className="space-y-3">
                            {wallet.length ? wallet.map((item) => (
                                <div key={item.id} className="flex flex-col justify-between gap-3 rounded-xl border border-dashed border-slate-300 p-4 sm:flex-row sm:items-center">
                                    <div><p className="text-sm font-extrabold text-slate-900">{item.voucher.code}</p><p className="mt-1 text-xs text-slate-500">{item.voucher.title}</p><p className="mt-1 text-[11px] text-slate-400">Diklaim: {formatDate(item.claimed_at)}</p></div>
                                    <a href={`/checkout?voucher=${item.id}`} className="rounded-lg bg-red-600 px-4 py-2 text-center text-xs font-bold text-white hover:bg-red-700">Pakai</a>
                                </div>
                            )) : <div className="py-8 text-center text-sm text-slate-400">Belum ada voucher yang tersedia di dompet Anda.</div>}
                        </div>
                    </div>
                </div>
            </div>

            <section>
                <div className="mb-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                    <div><h2 className="text-xl font-extrabold text-slate-900">Katalog Voucher & Tebus G-Poin</h2><p className="mt-1 text-sm text-slate-500">Klaim voucher gratis atau tukarkan G-Poin Anda.</p></div>
                    <div className="text-sm font-bold text-amber-700">Saldo: {new Intl.NumberFormat('id-ID').format(user.points_balance)} G-Poin</div>
                </div>
                <div className="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                    {vouchers.length ? vouchers.map((voucher) => {
                        const claimed = userVouchers.some((item) => item.voucher_id === voucher.id);
                        const remaining = Math.max(0, voucher.quota - voucher.used_count);
                        const isFree = Number(voucher.points_cost) === 0;
                        const insufficientPoints = Number(voucher.points_cost) > user.points_balance;
                        const disabled = claimed || remaining <= 0 || insufficientPoints || claimingVoucherId !== null;
                        let buttonLabel = isFree ? 'Klaim Gratis' : `Tebus ${new Intl.NumberFormat('id-ID').format(voucher.points_cost)} Poin`;
                        if (claimed) buttonLabel = 'Sudah Diklaim';
                        else if (remaining <= 0) buttonLabel = 'Kuota Habis';
                        else if (insufficientPoints) buttonLabel = 'Poin Tidak Cukup';
                        else if (claimingVoucherId === voucher.id) buttonLabel = 'Memproses...';

                        return (
                            <div key={voucher.id} className="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                                <div className={`h-2 ${isFree ? 'bg-green-500' : 'bg-amber-500'}`} />
                                <div className="flex-1 p-5">
                                    <div className="mb-4 flex items-center justify-between gap-2">
                                        <span className={`rounded-full px-3 py-1 text-[10px] font-extrabold tracking-wide ${isFree ? 'bg-green-50 text-green-700' : 'bg-amber-50 text-amber-700'}`}>{isFree ? 'KLAIM GRATIS' : `TEBUS ${new Intl.NumberFormat('id-ID').format(voucher.points_cost)} G-POIN`}</span>
                                        <span className="text-xs text-slate-400">Sisa kuota: {remaining}</span>
                                    </div>
                                    <h3 className="text-lg font-extrabold text-slate-900">{voucher.title}</h3>
                                    <p className="mt-2 min-h-12 text-sm text-slate-500">{voucher.description}</p>
                                    <div className="mt-4 rounded-xl bg-slate-50 p-3"><p className="text-xs text-slate-400">Kode Voucher</p><p className="font-extrabold tracking-wider text-slate-800">{voucher.code}</p></div>
                                    <div className="mt-4 flex justify-between text-xs text-slate-500"><span>Min. belanja {formatRupiah(voucher.min_purchase_amount)}</span><span>s/d {formatDate(voucher.end_date, { hour: undefined, minute: undefined })}</span></div>
                                </div>
                                <div className="p-5 pt-0">
                                    <button type="button" disabled={disabled} onClick={() => requestVoucherClaim(voucher)} className={`w-full rounded-xl py-3 text-sm font-bold transition focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 ${disabled ? 'cursor-not-allowed bg-slate-100 text-slate-400' : 'bg-red-700 text-white hover:bg-red-800'}`}>{buttonLabel}</button>
                                </div>
                            </div>
                        );
                    }) : <div className="col-span-full rounded-2xl border border-slate-200 bg-white p-10 text-center text-slate-400">Belum ada voucher aktif saat ini.</div>}
                </div>
            </section>

            <section>
                <div className="mb-5"><h2 className="text-xl font-extrabold text-slate-900">Buku Besar Riwayat Mutasi G-Poin</h2><p className="mt-1 text-sm text-slate-500">Catatan seluruh perolehan dan penggunaan poin Anda.</p></div>
                <div className="mb-4 flex flex-wrap gap-2">
                    {ledgerFilters.map(([key, label]) => (
                        <button key={key} type="button" onClick={() => setLedgerFilter(key)} className={`rounded-full border px-4 py-2 text-xs font-bold ${ledgerFilter === key ? 'border-red-600 bg-red-600 text-white' : 'border-slate-200 bg-white text-slate-600'}`}>{label}</button>
                    ))}
                </div>
                <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[850px] text-left text-sm">
                            <thead className="bg-slate-50 text-xs uppercase text-slate-500"><tr><th className="px-5 py-4">Waktu Transaksi</th><th className="px-5 py-4">Tipe Mutasi</th><th className="px-5 py-4">Kode Referensi</th><th className="px-5 py-4">Keterangan</th><th className="px-5 py-4 text-right">Mutasi Poin</th><th className="px-5 py-4 text-right">Saldo Akhir</th></tr></thead>
                            <tbody className="divide-y divide-slate-100">
                                {filteredLedgers.length ? filteredLedgers.map((entry) => (
                                    <tr key={entry.id}>
                                        <td className="whitespace-nowrap px-5 py-4 text-slate-500">{formatDate(entry.created_at)}</td>
                                        <td className="px-5 py-4"><span className={`text-xs font-extrabold uppercase ${entry.transaction_type === 'earn' ? 'text-green-600' : ['redeem', 'expire'].includes(entry.transaction_type) ? 'text-red-600' : 'text-blue-600'}`}>{entry.transaction_type}</span></td>
                                        <td className="px-5 py-4 font-semibold text-slate-700">{entry.order?.order_number || '-'}</td>
                                        <td className="max-w-xs px-5 py-4 text-slate-600">{entry.description}</td>
                                        <td className={`whitespace-nowrap px-5 py-4 text-right font-extrabold ${entry.points_amount >= 0 ? 'text-green-600' : 'text-red-600'}`}>{entry.points_amount > 0 ? '+' : ''}{new Intl.NumberFormat('id-ID').format(entry.points_amount)}</td>
                                        <td className="whitespace-nowrap px-5 py-4 text-right font-bold text-slate-800">{new Intl.NumberFormat('id-ID').format(entry.balance_after)}</td>
                                    </tr>
                                )) : (
                                    <tr><td colSpan="6" className="px-5 py-10 text-center text-slate-400">Belum ada riwayat mutasi G-Poin.</td></tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    );
}
