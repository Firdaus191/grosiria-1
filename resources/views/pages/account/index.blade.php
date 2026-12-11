
@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-10">

    <div class="mb-8">
        <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900">
            Akun Saya
        </h1>
        <p class="text-sm text-slate-500 mt-2">
            Kelola informasi akun dan keanggotaan Grosiria Anda.
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

        <!-- Informasi Profil -->
        <div class="md:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-6">

            <div class="flex items-center gap-4 mb-6">
                <div class="w-16 h-16 rounded-full bg-red-100 flex items-center justify-center">
                    <i class="ph-fill ph-user text-3xl text-red-600"></i>
                </div>

                <div>
                    <h2 class="text-lg font-bold text-slate-900">
                        {{ $user->name }}
                    </h2>
                    <p class="text-sm text-slate-500">
                        Member Grosiria
                    </p>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-5 space-y-5">

                <div>
                    <p class="text-xs text-slate-500 mb-1">Nama Lengkap</p>
                    <p class="font-semibold text-slate-800">
                        {{ $user->name }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-500 mb-1">Email</p>
                    <p class="font-semibold text-slate-800">
                        {{ $user->email }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-500 mb-1">Nomor HP</p>
                    <p class="font-semibold text-slate-800">
                        {{ $user->phone ?: '-' }}
                    </p>
                </div>

            </div>
        </div>

        <!-- Informasi Member -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">

            <h2 class="font-bold text-slate-900 mb-5">
                Keanggotaan Saya
            </h2>

            <div class="bg-amber-50 border border-amber-200 rounded-xl p-5 mb-5">

                <p class="text-xs font-semibold text-amber-700 uppercase mb-2">
                    Member Tier
                </p>

                <p class="text-2xl font-extrabold text-amber-800 capitalize">
                    {{ $user->member_tier }}
                </p>

                <div class="mt-5">
                    <p class="text-xs text-amber-700 mb-1">
                        Saldo Poin
                    </p>

                    <p class="text-2xl font-extrabold text-slate-900">
                        {{ number_format($user->points_balance, 0, ',', '.') }}
                        <span class="text-sm font-semibold">Poin</span>
                    </p>
                </div>
            </div>

            <a href="{{ route('loyalty') }}"
                class="block text-center w-full bg-red-600 hover:bg-red-700 text-white font-bold py-3 rounded-lg transition">
                Lihat G-Poin
            </a>

        </div>

    </div>


    {{-- Alamat Pengiriman --}}
    @php
        $address = $user->addresses()->first();
    @endphp

    <div class="mt-8 bg-white rounded-2xl border border-slate-200 shadow-sm p-6">

        <div class="mb-5">
            <h2 class="text-lg font-extrabold text-slate-900">
                Alamat Pengiriman
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Kelola satu alamat utama untuk kebutuhan checkout Delivery.
            </p>
        </div>

        @if (session('success'))
            <div class="mb-5 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <p class="font-bold mb-1">Alamat belum berhasil disimpan:</p>
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($address)
            <div class="mb-6 rounded-xl border border-green-200 bg-green-50 p-4">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-bold text-green-800">
                        <i class="ph-fill ph-map-pin mr-1"></i>
                        Alamat utama tersimpan
                    </p>
                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-700">
                        Utama
                    </span>
                </div>

                <p class="mt-3 text-sm font-bold text-slate-800">
                    {{ $address->recipient_name }}
                </p>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $address->phone }}
                </p>
                <p class="mt-2 text-sm text-slate-600">
                    {{ $address->full_address }}
                </p>

                @if ($address->postal_code)
                    <p class="mt-1 text-sm text-slate-600">
                        Kode Pos: {{ $address->postal_code }}
                    </p>
                @endif
            </div>
        @else
            <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                Anda belum memiliki alamat pengiriman. Silakan tambahkan alamat terlebih dahulu.
            </div>
        @endif

        <form action="{{ route('account.address.store') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label class="mb-2 block text-sm font-bold text-slate-700">
                    Nama Penerima
                </label>
                <input
                    type="text"
                    name="recipient_name"
                    value="{{ old('recipient_name', $address?->recipient_name) }}"
                    required
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-red-500 focus:outline-none"
                    placeholder="Nama penerima pesanan">
            </div>

            <div>
                <label class="mb-2 block text-sm font-bold text-slate-700">
                    Nomor HP
                </label>
                <input
                    type="text"
                    name="phone"
                    value="{{ old('phone', $address?->phone) }}"
                    required
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-red-500 focus:outline-none"
                    placeholder="Contoh: 081234567890">
            </div>

            <div>
                <label class="mb-2 block text-sm font-bold text-slate-700">
                    Alamat Lengkap
                </label>
                <textarea
                    name="full_address"
                    rows="4"
                    required
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-red-500 focus:outline-none"
                    placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota">{{ old('full_address', $address?->full_address) }}</textarea>
            </div>

            <div>
                <label class="mb-2 block text-sm font-bold text-slate-700">
                    Kode Pos (Opsional)
                </label>
                <input
                    type="text"
                    name="postal_code"
                    value="{{ old('postal_code', $address?->postal_code) }}"
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-red-500 focus:outline-none"
                    placeholder="Contoh: 50123">
            </div>

            <button
                type="submit"
                class="w-full rounded-xl bg-[#cc0808] px-5 py-3 text-sm font-bold text-white transition hover:bg-red-700">
                <i class="ph-bold ph-floppy-disk mr-1"></i>
                {{ $address ? 'Perbarui Alamat' : 'Simpan Alamat' }}
            </button>
        </form>
    </div>

    <!-- Logout -->
    <div class="mt-8 bg-white rounded-2xl border border-slate-200 p-6 flex items-center justify-between gap-4">

        <div>
            <h3 class="font-bold text-slate-900">
                Keluar dari Akun
            </h3>
            <p class="text-sm text-slate-500 mt-1">
                Anda dapat login kembali kapan saja.
            </p>
        </div>

        <form action="{{ route('logout') }}" method="POST">
            @csrf

            <button type="submit"
                class="px-5 py-3 rounded-lg border border-red-200 text-red-600 hover:bg-red-50 font-bold text-sm transition">
                <i class="ph-bold ph-sign-out mr-1"></i>
                Logout
            </button>
        </form>

    </div>

</div>
@endsection
