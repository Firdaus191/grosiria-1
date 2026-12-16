import React, { useEffect, useState } from 'react';
import { apiRequest, errorMessage, formatRupiah } from '../api.js';
import useApiResource from '../useApiResource.js';

export default function Account() {
    const { data, setData, error, loading } = useApiResource('/api/v1/account');
    const [values, setValues] = useState(null);
    const [message, setMessage] = useState('');
    const [saveError, setSaveError] = useState('');
    const [pending, setPending] = useState(false);
    const [logoutError, setLogoutError] = useState('');
    const address = data?.addresses?.[0] || null;

    useEffect(() => {
        if (data && !values) {
            setValues({
                recipient_name: address?.recipient_name || '',
                phone: address?.phone || '',
                full_address: address?.full_address || '',
                postal_code: address?.postal_code || '',
            });
        }
    }, [address, data, values]);

    async function saveAddress(event) {
        event.preventDefault();
        setPending(true);
        setMessage('');
        setSaveError('');

        try {
            const response = await apiRequest('put', '/api/v1/account/address', values);
            setMessage(response.data.message);
            setData((current) => ({
                ...current,
                addresses: [response.data.data],
            }));
        } catch (requestError) {
            setSaveError(errorMessage(requestError));
        } finally {
            setPending(false);
        }
    }

    async function logout() {
        setLogoutError('');

        try {
            await apiRequest('post', '/api/v1/logout');
            window.location.assign('/');
        } catch (requestError) {
            setLogoutError(errorMessage(requestError));
        }
    }

    if (loading) return <div className="mx-auto max-w-7xl px-4 py-10 text-sm text-slate-500">Memuat akun...</div>;
    if (error) return <div role="alert" className="mx-auto max-w-7xl px-4 py-10 text-sm text-red-700">{error}</div>;
    if (!data || !values) return null;

    const user = data.user;

    return (
        <div className="mx-auto max-w-7xl px-4 py-10">
            <div className="mb-8">
                <h1 className="text-2xl font-extrabold text-slate-900 md:text-3xl">Akun Saya</h1>
                <p className="mt-2 text-sm text-slate-500">Kelola informasi akun dan keanggotaan Grosiria Anda.</p>
            </div>
            <div className="grid grid-cols-1 gap-6 md:grid-cols-3">
                <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:col-span-2">
                    <div className="mb-6 flex items-center gap-4">
                        <div className="flex h-16 w-16 items-center justify-center rounded-full bg-red-100"><i className="ph-fill ph-user text-3xl text-red-600" /></div>
                        <div><h2 className="text-lg font-bold text-slate-900">{user.name}</h2><p className="text-sm text-slate-500">Member Grosiria</p></div>
                    </div>
                    <div className="space-y-5 border-t border-slate-100 pt-5">
                        <div><p className="mb-1 text-xs text-slate-500">Nama Lengkap</p><p className="font-semibold text-slate-800">{user.name}</p></div>
                        <div><p className="mb-1 text-xs text-slate-500">Email</p><p className="font-semibold text-slate-800">{user.email}</p></div>
                        <div><p className="mb-1 text-xs text-slate-500">Nomor HP</p><p className="font-semibold text-slate-800">{user.phone || '-'}</p></div>
                    </div>
                </div>
                <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 className="mb-5 font-bold text-slate-900">Keanggotaan Saya</h2>
                    <div className="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-5">
                        <p className="mb-2 text-xs font-semibold uppercase text-amber-700">Member Tier</p>
                        <p className="text-2xl font-extrabold capitalize text-amber-800">{user.member_tier}</p>
                        <div className="mt-5">
                            <p className="mb-1 text-xs text-amber-700">Saldo Poin</p>
                            <p className="text-2xl font-extrabold text-slate-900">{new Intl.NumberFormat('id-ID').format(user.points_balance)} <span className="text-sm font-semibold">Poin</span></p>
                        </div>
                    </div>
                    <a href="/loyalty" className="block w-full rounded-lg bg-red-600 py-3 text-center font-bold text-white transition hover:bg-red-700">Lihat G-Poin</a>
                </div>
            </div>

            <div className="mt-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div className="mb-5">
                    <h2 className="text-lg font-extrabold text-slate-900">Alamat Pengiriman</h2>
                    <p className="mt-1 text-sm text-slate-500">Kelola satu alamat utama untuk kebutuhan checkout Delivery.</p>
                </div>
                {message && <div role="status" className="mb-5 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">{message}</div>}
                {saveError && <div role="alert" className="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{saveError}</div>}
                {address ? (
                    <div className="mb-6 rounded-xl border border-green-200 bg-green-50 p-4">
                        <div className="flex items-center justify-between gap-3">
                            <p className="text-sm font-bold text-green-800"><i className="ph-fill ph-map-pin mr-1" />Alamat utama tersimpan</p>
                            <span className="rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-700">Utama</span>
                        </div>
                        <p className="mt-3 text-sm font-bold text-slate-800">{address.recipient_name}</p>
                        <p className="mt-1 text-sm text-slate-600">{address.phone}</p>
                        <p className="mt-2 text-sm text-slate-600">{address.full_address}</p>
                        {address.postal_code && <p className="mt-1 text-sm text-slate-600">Kode Pos: {address.postal_code}</p>}
                    </div>
                ) : (
                    <div className="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">Anda belum memiliki alamat pengiriman. Silakan tambahkan alamat terlebih dahulu.</div>
                )}
                <form onSubmit={saveAddress} className="space-y-4">
                    <div><label className="mb-2 block text-sm font-bold text-slate-700">Nama Penerima</label><input value={values.recipient_name} onChange={(event) => setValues({ ...values, recipient_name: event.target.value })} required className="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-red-500 focus:outline-none" placeholder="Nama penerima pesanan" /></div>
                    <div><label className="mb-2 block text-sm font-bold text-slate-700">Nomor HP</label><input value={values.phone} onChange={(event) => setValues({ ...values, phone: event.target.value })} required className="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-red-500 focus:outline-none" placeholder="Contoh: 081234567890" /></div>
                    <div><label className="mb-2 block text-sm font-bold text-slate-700">Alamat Lengkap</label><textarea value={values.full_address} onChange={(event) => setValues({ ...values, full_address: event.target.value })} rows="4" required className="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-red-500 focus:outline-none" placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota" /></div>
                    <div><label className="mb-2 block text-sm font-bold text-slate-700">Kode Pos (Opsional)</label><input value={values.postal_code} onChange={(event) => setValues({ ...values, postal_code: event.target.value })} className="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-red-500 focus:outline-none" placeholder="Contoh: 50123" /></div>
                    <button type="submit" disabled={pending} className="w-full rounded-xl bg-[#cc0808] px-5 py-3 text-sm font-bold text-white transition hover:bg-red-700 disabled:opacity-60"><i className="ph-bold ph-floppy-disk mr-1" />{pending ? 'Menyimpan...' : address ? 'Perbarui Alamat' : 'Simpan Alamat'}</button>
                </form>
            </div>

            <div className="mt-8 flex items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-6">
                <div><h3 className="font-bold text-slate-900">Keluar dari Akun</h3><p className="mt-1 text-sm text-slate-500">Anda dapat login kembali kapan saja.</p>{logoutError && <p role="alert" className="mt-2 text-sm text-red-600">{logoutError}</p>}</div>
                <button type="button" onClick={logout} className="rounded-lg border border-red-200 px-5 py-3 text-sm font-bold text-red-600 transition hover:bg-red-50"><i className="ph-bold ph-sign-out mr-1" />Logout</button>
            </div>
        </div>
    );
}
