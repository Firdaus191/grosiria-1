import React, { useState } from 'react';
import { apiRequest, errorMessage } from '../api.js';
import { getSafeRedirectPath } from '../safeRedirect.js';

function AuthShell({ children, title, description }) {
    return (
        <main className="flex min-h-screen items-center justify-center bg-gray-100 px-4 py-10">
            <div className="w-full max-w-md rounded-2xl bg-white p-8 shadow-lg sm:p-10">
                <div className="mb-8 text-center">
                    <a href="/" className="text-3xl font-extrabold text-red-600">Grosiria</a>
                    <h1 className="mt-6 text-2xl font-bold text-gray-900">{title}</h1>
                    <p className="mt-2 text-sm text-gray-500">{description}</p>
                </div>
                {children}
            </div>
        </main>
    );
}

export function LoginPage() {
    const [values, setValues] = useState({ email: '', password: '', remember: false });
    const [error, setError] = useState('');
    const [pending, setPending] = useState(false);
    const registered = new URLSearchParams(window.location.search).get('registered');

    async function submit(event) {
        event.preventDefault();
        setPending(true);
        setError('');

        try {
            await apiRequest('post', '/api/v1/login', values);
            const redirect = new URLSearchParams(window.location.search).get('redirect');
            window.location.assign(getSafeRedirectPath(redirect, window.location.origin));
        } catch (requestError) {
            setError(errorMessage(requestError));
        } finally {
            setPending(false);
        }
    }

    return (
        <AuthShell title="Selamat Datang!" description="Silakan login ke akun Grosiria Anda.">
            {registered && <div className="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">Akun berhasil dibuat. Silakan login.</div>}
            {error && <div role="alert" className="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{error}</div>}
            <form onSubmit={submit} className="space-y-5">
                <div>
                    <label htmlFor="email" className="mb-2 block text-sm font-semibold text-gray-700">Email</label>
                    <input id="email" type="email" value={values.email} onChange={(event) => setValues({ ...values, email: event.target.value })} placeholder="Masukkan email Anda" required autoFocus className="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100" />
                </div>
                <div>
                    <label htmlFor="password" className="mb-2 block text-sm font-semibold text-gray-700">Password</label>
                    <input id="password" type="password" value={values.password} onChange={(event) => setValues({ ...values, password: event.target.value })} placeholder="Masukkan password Anda" required className="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100" />
                </div>
                <label className="flex items-center text-sm text-gray-600">
                    <input type="checkbox" checked={values.remember} onChange={(event) => setValues({ ...values, remember: event.target.checked })} className="h-4 w-4 rounded border-gray-300 text-red-600 focus:ring-red-500" />
                    <span className="ml-2">Ingat saya</span>
                </label>
                <button type="submit" disabled={pending} className="w-full rounded-lg bg-red-600 py-3 font-bold text-white transition hover:bg-red-700 disabled:opacity-60">{pending ? 'Memproses...' : 'Login'}</button>
            </form>
            <p className="mt-7 text-center text-sm text-gray-600">
                Belum memiliki akun? <a href="/register" className="font-bold text-blue-600 hover:text-blue-700">Daftar</a>
            </p>
        </AuthShell>
    );
}

export function RegisterPage() {
    const [values, setValues] = useState({ name: '', email: '', phone: '', password: '', password_confirmation: '' });
    const [error, setError] = useState('');
    const [pending, setPending] = useState(false);

    async function submit(event) {
        event.preventDefault();
        setPending(true);
        setError('');

        try {
            await apiRequest('post', '/api/v1/register', values);
            window.location.assign('/login?registered=1');
        } catch (requestError) {
            setError(errorMessage(requestError));
        } finally {
            setPending(false);
        }
    }

    return (
        <AuthShell title="Buat Akun Baru" description="Daftar untuk mulai berbelanja di Grosiria.">
            {error && <div role="alert" className="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{error}</div>}
            <form onSubmit={submit} className="space-y-4">
                <div>
                    <label htmlFor="name" className="mb-2 block text-sm font-semibold text-gray-700">Nama Lengkap</label>
                    <input id="name" type="text" value={values.name} onChange={(event) => setValues({ ...values, name: event.target.value })} placeholder="Masukkan nama lengkap" required className="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100" />
                </div>
                <div>
                    <label htmlFor="email" className="mb-2 block text-sm font-semibold text-gray-700">Email</label>
                    <input id="email" type="email" value={values.email} onChange={(event) => setValues({ ...values, email: event.target.value })} placeholder="Masukkan email Anda" required className="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100" />
                </div>
                <div>
                    <label htmlFor="phone" className="mb-2 block text-sm font-semibold text-gray-700">Nomor HP</label>
                    <input id="phone" type="tel" value={values.phone} onChange={(event) => setValues({ ...values, phone: event.target.value })} placeholder="Contoh: 081234567890" required className="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100" />
                </div>
                <div>
                    <label htmlFor="password" className="mb-2 block text-sm font-semibold text-gray-700">Password</label>
                    <input id="password" type="password" value={values.password} onChange={(event) => setValues({ ...values, password: event.target.value })} placeholder="Minimal 8 karakter" required className="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100" />
                </div>
                <div>
                    <label htmlFor="password_confirmation" className="mb-2 block text-sm font-semibold text-gray-700">Konfirmasi Password</label>
                    <input id="password_confirmation" type="password" value={values.password_confirmation} onChange={(event) => setValues({ ...values, password_confirmation: event.target.value })} placeholder="Ulangi password Anda" required className="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100" />
                </div>
                <button type="submit" disabled={pending} className="w-full rounded-lg bg-red-600 py-3 font-bold text-white transition hover:bg-red-700 disabled:opacity-60">{pending ? 'Memproses...' : 'Daftar Sekarang'}</button>
            </form>
            <p className="mt-7 text-center text-sm text-gray-600">
                Sudah memiliki akun? <a href="/login" className="font-bold text-blue-600 hover:text-blue-700">Login</a>
            </p>
        </AuthShell>
    );
}
