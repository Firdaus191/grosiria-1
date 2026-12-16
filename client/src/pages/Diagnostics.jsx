import React, { useEffect, useState } from 'react';
import { api, errorMessage } from '../api.js';

export default function Diagnostics() {
    const [result, setResult] = useState(null);
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        api.get('/api/v1/users')
            .then((response) => setResult(response.data))
            .catch((requestError) => setError(errorMessage(requestError)))
            .finally(() => setLoading(false));
    }, []);

    return (
        <main className="mx-auto max-w-7xl px-4 py-10">
            <h1 className="text-2xl font-extrabold text-slate-900">Diagnostik API Users (UTS T08)</h1>
            <p className="mt-2 text-sm text-slate-500">Pemeriksaan endpoint GET /api/v1/users.</p>
            {loading && <p className="mt-6 text-sm text-slate-500">Memeriksa API...</p>}
            {error && <div role="alert" className="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{error}</div>}
            {result && <pre className="mt-6 overflow-x-auto rounded-xl bg-slate-900 p-5 text-xs text-green-200">{JSON.stringify(result, null, 2)}</pre>}
        </main>
    );
}
