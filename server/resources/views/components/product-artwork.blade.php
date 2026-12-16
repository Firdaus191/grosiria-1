@props([
    'product',
    'size' => 'md',
])

@php
    $artwork = $product['artwork'] ?? [];

    $theme = $artwork['svg_theme'] ?? [];

    $brand = $artwork['brand'] ?? 'GROSIRIA';
    $sizeBadge = $artwork['size_badge'] ?? '';
    $frameLabel = $artwork['frame_label'] ?? '';

    $productId = $product['id'] ?? 'default';
    $productName = $product['name'] ?? 'Produk Grosiria';

    $gradientId = 'grad-' . $productId;
    $shadowId = 'shadow-' . $productId;

    $isSmall = $size === 'sm';
    $isLarge = $size === 'lg';

    $packType = $theme['packType'] ?? '';
    $bgFrom = $theme['bgFrom'] ?? '#E2E8F0';
    $bgTo = $theme['bgTo'] ?? '#94A3B8';
    $accent = $theme['accent'] ?? '#DC2626';
    $titleShort = $theme['titleShort'] ?? '';
    $subShort = $theme['subShort'] ?? '';
@endphp

<div class="relative w-full aspect-square bg-white flex flex-col items-center justify-between p-1.5 select-none overflow-hidden">

    {{-- Area ilustrasi produk --}}
    <div
        class="w-full flex-1 min-h-0 flex items-center justify-center relative"
        aria-label="{{ $product->name }}"
    >
        <svg
            viewBox="0 0 180 160"
            class="{{ $isSmall ? 'w-13 h-13' : ($isLarge ? 'w-52 h-52' : 'w-26 h-26 sm:w-28 sm:h-28') }}"
            role="img"
            aria-label="Kemasan {{ $product->name }}"
        >
            <defs>
                <linearGradient
                    id="{{ $gradientId }}"
                    x1="0%"
                    y1="0%"
                    x2="100%"
                    y2="100%"
                >
                    <stop offset="0%" stop-color="{{ $bgFrom }}" />
                    <stop offset="100%" stop-color="{{ $bgTo }}" />
                </linearGradient>

                <filter
                    id="{{ $shadowId }}"
                    x="-10%"
                    y="-10%"
                    width="120%"
                    height="125%"
                >
                    <feDropShadow
                        dx="0"
                        dy="4"
                        stdDeviation="4"
                        flood-opacity="0.16"
                    />
                </filter>
            </defs>

            {{-- Bayangan produk --}}
            <ellipse
                cx="86"
                cy="146"
                rx="42"
                ry="6"
                fill="#E2E8F0"
            />

            {{-- TUBE --}}
            @if ($packType === 'tube')
                <g filter="url(#{{ $shadowId }})">
                    <polygon
                        points="52,18 120,18 108,122 64,122"
                        fill="url(#{{ $gradientId }})"
                    />

                    <rect x="49" y="12" width="74" height="8" rx="3" fill="#334155" />
                    <rect x="67" y="122" width="38" height="20" rx="4" fill="#111827" />
                    <rect x="58" y="64" width="56" height="26" rx="3" fill="#F8FAFC" />

                    <text x="86" y="42" text-anchor="middle" fill="#FFFFFF" font-size="11" font-weight="800">
                        {{ $titleShort }}
                    </text>

                    <text x="86" y="76" text-anchor="middle" fill="#0F172A" font-size="8.5" font-weight="800">
                        {{ $subShort }}
                    </text>

                    <text x="86" y="86" text-anchor="middle" fill="{{ $accent }}" font-size="6.5" font-weight="700">
    {{ $frameLabel }}
</text>php artisan view:clear
                </g>
            @endif

            {{-- BOTTLE --}}
            @if ($packType === 'bottle')
                <g filter="url(#{{ $shadowId }})">
                    <rect x="73" y="12" width="26" height="13" rx="3" fill="{{ $accent }}" />

                    <path
                        d="M75,25 L97,25 L108,45 L64,45 Z"
                        fill="{{ $bgFrom }}"
                        opacity="0.9"
                    />

                    <rect
                        x="58"
                        y="43"
                        width="56"
                        height="98"
                        rx="14"
                        fill="url(#{{ $gradientId }})"
                    />

                    <rect x="58" y="65" width="56" height="50" fill="#FFFFFF" opacity="0.95" />
                    <rect x="58" y="65" width="56" height="7" fill="{{ $accent }}" />

                    <text x="86" y="86" text-anchor="middle" fill="#0F172A" font-size="8.5" font-weight="800">
                        {{ $titleShort }}
                    </text>

                    <text x="86" y="100" text-anchor="middle" fill="{{ $bgTo }}" font-size="7.5" font-weight="700">
                        {{ $subShort }}
                    </text>
                </g>
            @endif

            {{-- BOX / TETRAPAK --}}
            @if ($packType === 'box')
                <g filter="url(#{{ $shadowId }})">
                    <polygon
                        points="52,26 64,16 116,16 108,26"
                        fill="{{ $accent }}"
                    />

                    <rect
                        x="52"
                        y="24"
                        width="64"
                        height="116"
                        rx="6"
                        fill="url(#{{ $gradientId }})"
                    />

                    <circle cx="84" cy="64" r="22" fill="#FFFFFF" opacity="0.95" />

                    <text x="84" y="62" text-anchor="middle" fill="{{ $bgTo }}" font-size="8.5" font-weight="800">
                        {{ $brand }}
                    </text>

                    <text x="84" y="72" text-anchor="middle" fill="#DC2626" font-size="6.5" font-weight="700">
                        100% ASLI
                    </text>

                    <rect x="58" y="96" width="52" height="28" rx="4" fill="#FFFFFF" opacity="0.92" />

                    <text x="84" y="109" text-anchor="middle" fill="#0F172A" font-size="8" font-weight="800">
                        {{ $titleShort }}
                    </text>

                    <text x="84" y="119" text-anchor="middle" fill="{{ $bgTo }}" font-size="7" font-weight="700">
                        {{ $subShort }}
                    </text>
                </g>
            @endif

            {{-- POUCH / SAK --}}
            @if ($packType === 'pouch')
                <g filter="url(#{{ $shadowId }})">
                    <path
                        d="M48,22 Q84,14 120,22 L126,136 Q84,144 42,136 Z"
                        fill="url(#{{ $gradientId }})"
                    />

                    <rect x="52" y="46" width="64" height="62" rx="8" fill="#FFFFFF" opacity="0.95" />
                    <rect x="60" y="32" width="48" height="11" rx="5" fill="{{ $accent }}" />

                    <text x="84" y="40" text-anchor="middle" fill="#FFFFFF" font-size="6.5" font-weight="800">
                        KUALITAS SUPER
                    </text>

                    <text x="84" y="72" text-anchor="middle" fill="#0F172A" font-size="9.5" font-weight="800">
                        {{ $titleShort }}
                    </text>

                    <text x="84" y="88" text-anchor="middle" fill="{{ $bgTo }}" font-size="8" font-weight="800">
                        {{ $subShort }}
                    </text>
                </g>
            @endif

            {{-- CONE --}}
            @if ($packType === 'cone')
                <g filter="url(#{{ $shadowId }})">
                    <ellipse cx="86" cy="36" rx="30" ry="18" fill="#57230A" />

                    <circle cx="76" cy="32" r="5" fill="#FDE68A" />
                    <circle cx="95" cy="30" r="4" fill="#FDE68A" />

                    <polygon
                        points="56,40 116,40 86,142"
                        fill="url(#{{ $gradientId }})"
                    />

                    <polygon points="62,60 110,60 92,120 80,120" fill="#DC2626" />

                    <text x="86" y="82" text-anchor="middle" fill="#FFFFFF" font-size="8.5" font-weight="800">
                        {{ $titleShort }}
                    </text>

                    <text x="86" y="94" text-anchor="middle" fill="#FEF08A" font-size="6.5" font-weight="700">
                        {{ $subShort }}
                    </text>
                </g>
            @endif

            {{-- SACHET --}}
            @if ($packType === 'sachet')
                <g filter="url(#{{ $shadowId }})">
                    <rect
                        x="48"
                        y="24"
                        width="74"
                        height="112"
                        rx="6"
                        fill="url(#{{ $gradientId }})"
                    />

                    <rect x="48" y="24" width="74" height="10" fill="{{ $accent }}" />
                    <rect x="55" y="48" width="60" height="56" rx="6" fill="#FFFFFF" />

                    <text x="85" y="72" text-anchor="middle" fill="#DC2626" font-size="9" font-weight="800">
                        {{ $titleShort }}
                    </text>

                    <text x="85" y="86" text-anchor="middle" fill="#15803D" font-size="7.5" font-weight="700">
                        {{ $subShort }}
                    </text>
                </g>
            @endif
        </svg>

        {{-- Badge vertikal di sisi kanan --}}
        @if (!$isSmall)
            <div class="absolute right-0.5 bottom-1 top-5 w-4 flex flex-col items-center justify-end pointer-events-none">
                <div class="bg-[#D00B0B] text-white text-[8px] font-bold py-1.5 px-0.5 rounded-t-full leading-none [writing-mode:vertical-rl] rotate-180 tracking-tight">
                    {{ $brand }}
                </div>

                <div class="bg-[#FACC15] text-[#B91C1C] text-[8px] font-extrabold py-1.5 px-0.5 rounded-b-full leading-none [writing-mode:vertical-rl] rotate-180">
                    {{ $sizeBadge }}
                </div>
            </div>
        @endif
    </div>

    {{-- Pita kategori bagian bawah --}}
    @if (!$isSmall)
        <div class="w-full bg-gradient-to-r from-[#B91C1C] via-[#DC2626] to-[#B91C1C] text-white text-[10px] font-semibold text-center py-1 px-2 rounded-t-lg rounded-b-sm shadow-xs truncate">
            {{ $frameLabel }}
        </div>
    @endif
</div>
