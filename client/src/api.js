import axios from 'axios';

const baseURL = (import.meta.env.VITE_API_URL || '').replace(/\/$/, '');

export function apiUrl(path) {
    return `${baseURL}${path}`;
}

export const api = axios.create({
    baseURL,
    withCredentials: true,
    withXSRFToken: true,
    headers: {
        Accept: 'application/json',
    },
});

export async function apiRequest(method, path, data, config) {
    if (['post', 'put', 'patch', 'delete'].includes(method.toLowerCase())) {
        await api.get('/sanctum/csrf-cookie');
    }

    return api.request({
        method,
        url: path,
        data,
        ...config,
    });
}

export function errorMessage(error) {
    const response = error?.response?.data;
    const status = error?.response?.status;

    if (status >= 500) {
        return 'Layanan sedang mengalami gangguan. Silakan coba beberapa saat lagi.';
    }

    if (response?.errors) {
        const firstError = Object.values(response.errors).flat()[0];

        if (firstError) {
            return firstError;
        }
    }

    if (status === 401) {
        return 'Sesi Anda telah berakhir. Silakan masuk kembali.';
    }

    return response?.message || 'Tidak dapat menghubungi server. Silakan coba lagi.';
}

export function formatRupiah(value) {
    return `Rp ${new Intl.NumberFormat('id-ID').format(Number(value) || 0)}`;
}

export function formatDate(value, options = {}) {
    if (!value) {
        return '-';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        ...options,
    }).format(new Date(value));
}
