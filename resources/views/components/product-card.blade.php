@props([
    'product',
    'cartQty' => 0,
])

@php
    $basePrice = (int) ($product['base_price'] ?? 0);
    $discountPrice = (int) ($product['discount_price'] ?? 0);
    $stock = (int) ($product['stock'] ?? 0);

    $discountPercentage = $basePrice > 0 && $discountPrice < $basePrice
        ? (int) round((($basePrice - $discountPrice) / $basePrice) * 100)
        : 0;

    $isOutOfStock = $stock <= 0;
@endphp

<div
    x-data="{
        quantity: @js($cartQty),
        productId: @js($product->id)
    }"
    @cart-item-updated.window="
        if ($event.detail.product_id === productId) {
            quantity = $event.detail.quantity;
        }
    "
    class="relative bg-white rounded-xl border border-slate-200 shadow-sm hover:shadow-md transition-all flex flex-col overflow-hidden group"
>
    {{-- Badge diskon --}}
    @if($discountPercentage > 0)
        <div class="absolute top-0 right-0 z-10 bg-amber-500 text-white font-extrabold text-xs px-2.5 py-1 rounded-bl-xl">
            {{ $discountPercentage }}%
        </div>
    @endif

    {{-- Badge bonus poin --}}
    <div class="absolute top-2 left-2 z-10">
        <span class="bg-red-700 text-white text-[9px] font-extrabold px-1.5 py-0.5 rounded">
            +{{ $product['bonus_points'] ?? 0 }} Poin
        </span>
    </div>

    {{-- Area detail produk --}}
    <div
        class="cursor-pointer p-3 pb-2 flex-1"
        x-on:click="$dispatch('product-detail', { product: @js($product) })"
    >
        {{-- Ilustrasi kemasan --}}
       @include('components.product-artwork', [
    'product' => $product,
    'size' => 'md',
    ])

        {{-- Nama produk --}}
        <h3 class="text-xs sm:text-sm font-medium text-slate-800 line-clamp-2 min-h-[36px] mt-2.5 group-hover:text-red-700">
            {{ $product['name'] ?? 'Produk Grosiria' }}
        </h3>

        {{-- Harga --}}
        <div class="mt-2 min-h-[42px] flex flex-col justify-end">

            @if($isOutOfStock)
                <div class="border border-red-200 bg-red-50 rounded-md px-2 py-1 text-[10px] text-red-700">
                    Stok produk sedang habis
                </div>
            @else
                @if($discountPercentage > 0)
                    <div class="text-[11px] text-slate-400 line-through">
                        Rp {{ number_format($basePrice, 0, ',', '.') }}
                    </div>
                @else
                    <div class="h-[11px]"></div>
                @endif

                <div class="text-sm sm:text-base font-extrabold text-red-700">
                    Rp {{ number_format($discountPrice, 0, ',', '.') }}
                </div>
            @endif

        </div>

        {{-- Informasi pengiriman dan penjualan --}}
        <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between gap-1 text-[10px]">

            @if(($product['delivery_type'] ?? '') === 'instan')
                <span class="font-semibold text-red-700">
                    ⚡ Pengiriman Instan
                </span>
            @else
                <span class="font-semibold text-amber-600">
                    ◷ Kurir / Pickup
                </span>
            @endif

            <span class="text-slate-400">
                {{ number_format($product['sold_count'] ?? 0, 0, ',', '.') }} terjual
            </span>

        </div>
    </div>

    {{-- Tombol beli --}}
    
    {{-- Tombol beli --}}
    <div class="p-3 pt-0">

        @if($isOutOfStock)

            <button
                type="button"
                disabled
                class="w-full py-2 rounded-lg bg-slate-200 text-slate-500 font-bold text-xs"
            >
                Tidak Tersedia
            </button>

        @else

            <button
                type="button"
                x-show="quantity <= 0"
                x-on:click.stop="$dispatch('add-to-cart', {
                    product_id: productId,
                    delta: 1
                })"
                class="w-full py-2 rounded-lg bg-red-700 hover:bg-red-800 text-white font-bold text-xs transition"
            >
                Beli
            </button>

            <div
                x-show="quantity > 0"
                class="flex items-center justify-between bg-red-50 border border-red-700 rounded-lg p-1"
                x-cloak
            >

                <button
                    type="button"
                    x-on:click.stop="$dispatch('add-to-cart', {
                        product_id: productId,
                        delta: -1
                    })"
                    class="w-7 h-7 rounded-md bg-white text-red-700 font-bold"
                >
                    −
                </button>

                <span class="text-xs font-extrabold text-red-700">
                    <span x-text="quantity"></span>
                    {{ $product['unit'] ?? 'pcs' }}
                </span>

                <button
                    type="button"
                    x-on:click.stop="$dispatch('add-to-cart', {
                        product_id: productId,
                        delta: 1
                    })"
                    class="w-7 h-7 rounded-md bg-red-700 text-white font-bold"
                >
                    +
                </button>

            </div>

        @endif

    </div>
</div>
