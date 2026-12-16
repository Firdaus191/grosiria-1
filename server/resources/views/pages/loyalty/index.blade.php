@extends('layouts.app')

@section('title', 'G-Poin & Member Loyalty - Grosiria')

@php
    $tiers = [
        'reguler' => [
            'name' => 'Reguler Member',
            'multiplier' => '1.0x',
            'minimum' => 0,
            'next' => 'Silver',
            'gradient' => 'from-slate-700 via-slate-800 to-slate-950',
            'badge' => 'bg-slate-200 text-slate-800',
        ],
        'silver' => [
            'name' => 'Silver Member',
            'multiplier' => '1.2x',
            'minimum' => 1000000,
            'next' => 'Gold',
            'gradient' => 'from-slate-500 via-slate-600 to-slate-800',
            'badge' => 'bg-slate-200 text-slate-800',
        ],
        'gold' => [
            'name' => 'Gold Member',
            'multiplier' => '1.5x',
            'minimum' => 2000000,
            'next' => 'Platinum',
            'gradient' => 'from-amber-700 via-amber-600 to-amber-900',
            'badge' => 'bg-yellow-300 text-amber-950',
        ],
        'platinum' => [
            'name' => 'Platinum VIP',
            'multiplier' => '2.0x',
            'minimum' => 5000000,
            'next' => null,
            'gradient' => 'from-indigo-950 via-indigo-900 to-slate-950',
            'badge' => 'bg-amber-300 text-amber-950',
        ],
    ];

    $currentTier = $user->member_tier ?? 'reguler';
    $tier = $tiers[$currentTier] ?? $tiers['reguler'];

    $tierOrder = ['reguler', 'silver', 'gold', 'platinum'];
    $currentIndex = array_search($currentTier, $tierOrder);
    $nextTier = $currentIndex !== false && $currentIndex < 3
        ? $tierOrder[$currentIndex + 1]
        : null;

    $nextMinimum = $nextTier ? $tiers[$nextTier]['minimum'] : null;

    $progress = $nextMinimum
        ? min(100, ($totalSpent / $nextMinimum) * 100)
        : 100;

    $availableWallet = $userVouchers->where('status', 'available');

    $rupiah = fn ($amount) => 'Rp ' . number_format((float) $amount, 0, ',', '.');
@endphp

@section('content')

<div
    x-data="{
        selectedTier: @js($currentTier),

       tierStyles: {
    reguler: {
        name: 'Reguler Member',
        multiplier: '1.0x',
        gradient: 'from-slate-600 via-slate-700 to-slate-950',
        badge: 'bg-slate-200 text-slate-800',
        minimum: 0,
        nextMinimum: 1000000,
        next: 'Silver'
    },
    silver: {
        name: 'Silver Member',
        multiplier: '1.2x',
        gradient: 'from-slate-400 via-slate-500 to-slate-800',
        badge: 'bg-slate-200 text-slate-800',
        minimum: 1000000,
        nextMinimum: 2000000,
        next: 'Gold'
    },
    gold: {
        name: 'Gold Member',
        multiplier: '1.5x',
        gradient: 'from-amber-500 via-orange-600 to-amber-950',
        badge: 'bg-yellow-300 text-amber-950',
        minimum: 2000000,
        nextMinimum: 5000000,
        next: 'Platinum'
    },
    platinum: {
        name: 'Platinum VIP',
        multiplier: '2.0x',
        gradient: 'from-indigo-800 via-indigo-950 to-slate-950',
        badge: 'bg-amber-300 text-amber-950',
        minimum: 5000000,
        nextMinimum: 5000000,
        next: null
    }
},

        chooseTier(tier) {
            this.selectedTier = tier;

            window.dispatchEvent(new CustomEvent('grosiria-tier-simulation', {
                detail: { tier: tier }
            }));
        },

        get simulatedTier() {
            return this.tierStyles[this.selectedTier];
        }
    }"
    class="max-w-7xl mx-auto px-4 py-8 space-y-8"
>

    {{-- Feedback --}}
    @if(session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-5 py-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- Header --}}
    <div>
        <div class="flex items-center gap-2 text-sm text-slate-500 mb-2">
            <a href="{{ route('home') }}" class="hover:text-red-600">Beranda</a>
            <span>/</span>
            <span class="text-slate-800 font-semibold">G-Poin</span>
        </div>

        <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900">
            G-Poin & Member Loyalty
        </h1>

        <p class="text-sm text-slate-500 mt-2">
            Nikmati keuntungan member dan tukarkan poin Anda dengan voucher menarik.
        </p>
    </div>

    {{-- Kartu Member dan Panel Kanan --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

      
{{-- Digital Member Card --}}
<div class="lg:col-span-5">

    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-br p-6 text-white shadow-xl min-h-[312px] transition-all duration-500"
        :class="simulatedTier.gradient"
    >

        {{-- Dekorasi latar --}}
        <div class="absolute -right-16 -top-16 w-56 h-56 rounded-full border-[25px] border-white/5"></div>
        <div class="absolute -right-5 -bottom-24 w-64 h-64 rounded-full border-[30px] border-white/5"></div>

        {{-- Header kartu --}}
        <div class="relative z-10 flex items-start justify-between">

            <div>
                <span
                    class="inline-flex px-3 py-1 rounded-full text-[10px] font-extrabold tracking-wider uppercase transition-all duration-300"
                    :class="simulatedTier.badge"
                    x-text="selectedTier === 'platinum' ? 'PLATINUM VIP' : selectedTier.toUpperCase() + ' MEMBER'"
                >
                    {{ strtoupper($currentTier) }} MEMBER
                </span>

                <h2 class="text-lg font-extrabold mt-3 leading-tight">
                    {{ $user->name }}
                </h2>

                <p class="text-xs text-white/70 mt-1">
                    ID Member: GRS-2026-{{ str_pad($user->id, 4, '0', STR_PAD_LEFT) }}
                    · {{ $user->phone ?? '-' }}
                </p>
            </div>

            {{-- Ikon medali --}}
            <div class="w-11 h-11 rounded-xl bg-white/10 border border-white/10 flex items-center justify-center shrink-0">
                <i class="ph-fill ph-medal text-yellow-300 text-2xl"></i>
            </div>

        </div>

        {{-- Garis pemisah --}}
        <div class="relative z-10 border-t border-white/20 mt-7 pt-4">

            {{-- Saldo dan multiplier --}}
            <div class="flex items-end justify-between gap-3">

                <div class="min-w-0">
                    <p class="text-xs text-white/65">
                        Saldo G-Poin Aktif
                    </p>

                    <p class="text-3xl font-extrabold text-yellow-300 mt-1 leading-none">
                        {{ number_format($user->points_balance, 0, ',', '.') }}
                        <span class="text-base text-white">Poin</span>
                    </p>

                    <p class="text-[11px] text-white/65 mt-2">
                        Setara potongan {{ $rupiah($user->points_balance) }} saat Checkout
                    </p>
                </div>

                <div class="text-right shrink-0">
                    <p class="text-xs text-white/65">
                        Multiplier
                    </p>

                    <p
                        class="text-2xl font-extrabold mt-1"
                        x-text="simulatedTier.multiplier"
                    >
                        {{ $tier['multiplier'] }}
                    </p>

                    <p class="text-[10px] text-white/65">
                        Perolehan Poin
                    </p>
                </div>

            </div>
        </div>

        {{-- Total belanja dan progress --}}
        <div class="relative z-10 mt-7">

            <div class="flex items-end justify-between gap-3 mb-2">

                <div>
                    <p class="text-[11px] text-white/65">
                        Total Belanja
                    </p>

                    <p class="text-sm font-extrabold mt-1">
                        {{ $rupiah($totalSpent) }}
                    </p>
                </div>

                <div class="text-right">
                    <p class="text-[11px] text-white/65">
                        Akumulasi Belanja
                    </p>

                    <p
                        class="text-xs font-bold"
                        x-text="simulatedTier.nextMinimum > simulatedTier.minimum
                            ? 'Target ' + new Intl.NumberFormat('id-ID').format(simulatedTier.nextMinimum)
                            : 'Level tertinggi'"
                    >
                        Target {{ $rupiah($nextMinimum ?? 0) }}
                    </p>
                </div>

            </div>

            {{-- Progress bar berdasarkan tier simulasi --}}
            <div class="h-2 rounded-full bg-black/20 overflow-hidden">
                <div
                    class="h-full rounded-full bg-yellow-400 transition-all duration-500"
                    style="width: {{ $progress }}%"
                    :style="{
                        width: simulatedTier.nextMinimum > simulatedTier.minimum
                            ? Math.min(100, ({{ (float) $totalSpent }} / simulatedTier.nextMinimum) * 100) + '%'
                            : '100%'
                    }"
                ></div>
            </div>

        </div>

    </div>

</div>

        {{-- Panel Kanan --}}
        <div class="lg:col-span-7 space-y-5">

            {{-- Simulasi Tier --}}
           <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <div>
                        <h2 class="font-extrabold text-slate-900">Simulasi Level Member</h2>
                        <p class="text-xs text-slate-500 mt-1">
                            Uji efek multiplier setiap level.
                        </p>
                    </div>
                    <span class="text-xs bg-amber-50 text-amber-700 px-3 py-1 rounded-full font-bold">
                        Simulasi
                    </span>
                </div>

                <div class="grid grid-cols-4 gap-2">
                    @foreach($tiers as $key => $item)
                        <button type="button"
                           @click="chooseTier('{{ $key }}')"
                            :class="selectedTier === '{{ $key }}'
                                ? 'bg-red-600 text-white border-red-600'
                                : 'bg-white text-slate-600 border-slate-200 hover:border-red-300'"
                            class="border rounded-xl py-3 text-xs font-bold transition">
                            {{ ucfirst($key) }}
                        </button>
                    @endforeach
                </div>

                <div class="mt-4 rounded-xl bg-slate-50 p-4">
                    <p class="text-xs text-slate-500">Multiplier simulasi</p>
                    <template x-if="selectedTier === 'reguler'">
                        <p class="text-2xl font-extrabold text-slate-800">1.0x Poin</p>
                    </template>
                    <template x-if="selectedTier === 'silver'">
                        <p class="text-2xl font-extrabold text-slate-800">1.2x Poin</p>
                    </template>
                    <template x-if="selectedTier === 'gold'">
                        <p class="text-2xl font-extrabold text-amber-600">1.5x Poin</p>
                    </template>
                    <template x-if="selectedTier === 'platinum'">
                        <p class="text-2xl font-extrabold text-indigo-800">2.0x Poin</p>
                    </template>

                    <p class="text-xs text-slate-500 mt-1">
                        Simulasi tidak mengubah tier akun Anda.
                    </p>
                </div>
            </div>

            {{-- Dompet Voucher --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="font-extrabold text-slate-900">Dompet Voucher Saya</h2>
                        <p class="text-xs text-slate-500 mt-1">
                            Voucher yang sudah Anda klaim.
                        </p>
                    </div>

                    <span class="bg-green-50 text-green-700 rounded-full px-3 py-1 text-xs font-bold">
                        {{ $availableWallet->count() }} Tersedia
                    </span>
                </div>

                <div class="space-y-3">
                    @forelse($availableWallet as $userVoucher)
                        @if($userVoucher->voucher)
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border border-dashed border-slate-300 rounded-xl p-4">
                                <div>
                                    <p class="font-extrabold text-sm text-slate-900">
                                        {{ $userVoucher->voucher->code }}
                                    </p>
                                    <p class="text-xs text-slate-500 mt-1">
                                        {{ $userVoucher->voucher->title }}
                                    </p>
                                    <p class="text-[11px] text-slate-400 mt-1">
                                        Diklaim:
                                        {{ $userVoucher->claimed_at?->format('d M Y, H:i') ?? '-' }}
                                    </p>
                                </div>

                                <a href="{{ route('checkout') }}"
                                   class="text-center bg-red-600 hover:bg-red-700 text-white text-xs font-bold px-4 py-2 rounded-lg">
                                    Pakai
                                </a>
                            </div>
                        @endif
                    @empty
                        <div class="text-center py-8 text-sm text-slate-400">
                            Belum ada voucher yang tersedia di dompet Anda.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Katalog Voucher --}}
    <section>
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-5">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900">
                    Katalog Voucher & Tebus G-Poin
                </h2>
                <p class="text-sm text-slate-500 mt-1">
                    Klaim voucher gratis atau tukarkan G-Poin Anda.
                </p>
            </div>

            <div class="text-sm font-bold text-amber-700">
                Saldo: {{ number_format($user->points_balance, 0, ',', '.') }} G-Poin
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @forelse($vouchers as $voucher)
                @php
                    $claimed = $userVouchers->contains('voucher_id', $voucher->id);
                    $remaining = max(0, $voucher->quota - $voucher->used_count);
                    $isFree = $voucher->points_cost == 0;
                @endphp

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
                    <div class="h-2 {{ $isFree ? 'bg-green-500' : 'bg-amber-500' }}"></div>

                    <div class="p-5 flex-1">
                        <div class="flex items-center justify-between gap-2 mb-4">
                            <span class="text-[10px] font-extrabold tracking-wide px-3 py-1 rounded-full
                                {{ $isFree ? 'bg-green-50 text-green-700' : 'bg-amber-50 text-amber-700' }}">
                                {{ $isFree ? 'KLAIM GRATIS' : 'TEBUS ' . number_format($voucher->points_cost, 0, ',', '.') . ' G-POIN' }}
                            </span>

                            <span class="text-xs text-slate-400">
                                Sisa kuota: {{ $remaining }}
                            </span>
                        </div>

                        <h3 class="font-extrabold text-slate-900 text-lg">
                            {{ $voucher->title }}
                        </h3>

                        <p class="text-sm text-slate-500 mt-2 min-h-12">
                            {{ $voucher->description }}
                        </p>

                        <div class="mt-4 bg-slate-50 rounded-xl p-3">
                            <p class="text-xs text-slate-400">Kode Voucher</p>
                            <p class="font-extrabold tracking-wider text-slate-800">
                                {{ $voucher->code }}
                            </p>
                        </div>

                        <div class="flex justify-between text-xs text-slate-500 mt-4">
                            <span>Min. belanja {{ $rupiah($voucher->min_purchase_amount) }}</span>
                            <span>
                                s/d {{ $voucher->end_date?->format('d M Y') }}
                            </span>
                        </div>
                    </div>

                    <div class="p-5 pt-0">
                        @if($claimed)
                            <button disabled class="w-full rounded-xl bg-slate-100 text-slate-500 py-3 text-sm font-bold cursor-not-allowed">
                                Sudah Diklaim
                            </button>
                        @elseif($remaining <= 0)
                            <button disabled class="w-full rounded-xl bg-slate-100 text-slate-400 py-3 text-sm font-bold">
                                Kuota Habis
                            </button>
                        @elseif($voucher->points_cost > $user->points_balance)
                            <button disabled class="w-full rounded-xl bg-slate-100 text-slate-400 py-3 text-sm font-bold">
                                Poin Tidak Cukup
                            </button>
                        @else
                            <button disabled class="w-full rounded-xl bg-red-100 text-red-400 py-3 text-sm font-bold cursor-not-allowed">
                                {{ $isFree ? 'Klaim Gratis' : 'Tebus ' . number_format($voucher->points_cost, 0, ',', '.') . ' Poin' }}
                                (Segera)
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white border border-slate-200 rounded-2xl p-10 text-center text-slate-400">
                    Belum ada voucher aktif saat ini.
                </div>
            @endforelse
        </div>
    </section>

    {{-- Riwayat Mutasi --}}
    <section x-data="{ filter: 'all' }">
        <div class="mb-5">
            <h2 class="text-xl font-extrabold text-slate-900">
                Buku Besar Riwayat Mutasi G-Poin
            </h2>
            <p class="text-sm text-slate-500 mt-1">
                Catatan seluruh perolehan dan penggunaan poin Anda.
            </p>
        </div>

        <div class="flex flex-wrap gap-2 mb-4">
            @foreach([
                'all' => 'Semua',
                'earn' => 'Earn',
                'redeem' => 'Redeem',
                'adjust' => 'Adjust',
                'expire' => 'Expire'
            ] as $key => $label)
                <button type="button"
                    @click="filter = '{{ $key }}'"
                    :class="filter === '{{ $key }}'
                        ? 'bg-red-600 text-white border-red-600'
                        : 'bg-white text-slate-600 border-slate-200'"
                    class="border rounded-full px-4 py-2 text-xs font-bold">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm min-w-[850px]">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                        <tr>
                            <th class="px-5 py-4">Waktu Transaksi</th>
                            <th class="px-5 py-4">Tipe Mutasi</th>
                            <th class="px-5 py-4">Kode Referensi</th>
                            <th class="px-5 py-4">Keterangan</th>
                            <th class="px-5 py-4 text-right">Mutasi Poin</th>
                            <th class="px-5 py-4 text-right">Saldo Akhir</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse($pointLedgers as $ledger)
                            <tr x-show="filter === 'all' || filter === '{{ $ledger->transaction_type }}'">
                                <td class="px-5 py-4 whitespace-nowrap text-slate-500">
                                    {{ $ledger->created_at?->format('d M Y, H:i') }}
                                </td>

                                <td class="px-5 py-4">
                                    <span class="text-xs font-extrabold uppercase
                                        {{ $ledger->transaction_type === 'earn' ? 'text-green-600' : ($ledger->transaction_type === 'redeem' || $ledger->transaction_type === 'expire' ? 'text-red-600' : 'text-blue-600') }}">
                                        {{ $ledger->transaction_type }}
                                    </span>
                                </td>

                                <td class="px-5 py-4 font-semibold text-slate-700">
                                    {{ $ledger->order?->order_number ?? '-' }}
                                </td>

                                <td class="px-5 py-4 text-slate-600 max-w-xs">
                                    {{ $ledger->description }}
                                </td>

                                <td class="px-5 py-4 text-right font-extrabold whitespace-nowrap
                                    {{ $ledger->points_amount >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                    {{ $ledger->points_amount > 0 ? '+' : '' }}{{ number_format($ledger->points_amount, 0, ',', '.') }}
                                </td>

                                <td class="px-5 py-4 text-right font-bold text-slate-800 whitespace-nowrap">
                                    {{ number_format($ledger->balance_after, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-slate-400">
                                    Belum ada riwayat mutasi G-Poin.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

</div>
@endsection
