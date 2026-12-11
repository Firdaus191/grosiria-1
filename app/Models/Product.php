<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'sku',
        'name',
        'slug',
        'description',
        'image_path',
        'base_price',
        'discount_price',
        'stock',
        'unit',
        'bonus_points',
        'sold_count',
        'is_active'
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'discount_price' => 'decimal:2',
        'stock' => 'integer',
        'bonus_points' => 'integer',
        'sold_count' => 'integer',
        'is_active' => 'boolean',
    ];

    protected $appends = [
    'artwork',
];
    /**
     * Konfigurasi ilustrasi kemasan untuk frontend.
     * Tidak disimpan ke database.
     */
    public function getArtworkAttribute(): array
    {
        $artworks = [
            'beras-anak-raja-5kg' => [
                'brand' => 'ANAK RAJA',
                'size_badge' => '5 KG',
                'frame_label' => 'BERAS PREMIUM',
                'svg_theme' => [
                    'packType' => 'pouch',
                    'bgFrom' => '#D6A84B',
                    'bgTo' => '#8B5E24',
                    'accent' => '#B91C1C',
                    'titleShort' => 'ANAK RAJA',
                    'subShort' => 'BERAS SUPER',
                ],
            ],

            'minyak-goreng-kunci-mas-2-liter' => [
                'brand' => 'KUNCI MAS',
                'size_badge' => '2 L',
                'frame_label' => 'MINYAK GORENG',
                'svg_theme' => [
                    'packType' => 'pouch',
                    'bgFrom' => '#FDE047',
                    'bgTo' => '#EAB308',
                    'accent' => '#B91C1C',
                    'titleShort' => 'KUNCI MAS',
                    'subShort' => 'MINYAK GORENG',
                ],
            ],

            'gulaku-gula-pasir-premium-1kg' => [
                'brand' => 'GULAKU',
                'size_badge' => '1 KG',
                'frame_label' => 'GULA PASIR',
                'svg_theme' => [
                    'packType' => 'sachet',
                    'bgFrom' => '#FDE68A',
                    'bgTo' => '#D97706',
                    'accent' => '#B91C1C',
                    'titleShort' => 'GULAKU',
                    'subShort' => 'GULA PREMIUM',
                ],
            ],

            'kecap-bango-manis-refill-520ml' => [
                'brand' => 'BANGO',
                'size_badge' => '520 ML',
                'frame_label' => 'KECAP MANIS',
                'svg_theme' => [
                    'packType' => 'pouch',
                    'bgFrom' => '#78350F',
                    'bgTo' => '#451A03',
                    'accent' => '#F59E0B',
                    'titleShort' => 'BANGO',
                    'subShort' => 'KECAP MANIS',
                ],
            ],

            'indomie-goreng-spesial-paket-5-pcs' => [
                'brand' => 'INDOMIE',
                'size_badge' => '5 PCS',
                'frame_label' => 'MI INSTAN',
                'svg_theme' => [
                    'packType' => 'sachet',
                    'bgFrom' => '#FACC15',
                    'bgTo' => '#DC2626',
                    'accent' => '#DC2626',
                    'titleShort' => 'INDOMIE',
                    'subShort' => 'MI GORENG',
                ],
            ],

            'chitato-sapi-panggang-68g' => [
                'brand' => 'CHITATO',
                'size_badge' => '68 G',
                'frame_label' => 'KERIPIK KENTANG',
                'svg_theme' => [
                    'packType' => 'sachet',
                    'bgFrom' => '#F59E0B',
                    'bgTo' => '#B91C1C',
                    'accent' => '#FDE68A',
                    'titleShort' => 'CHITATO',
                    'subShort' => 'SAPI PANGGANG',
                ],
            ],

            'ultra-milk-uht-full-cream-1-liter' => [
                'brand' => 'ULTRA MILK',
                'size_badge' => '1 L',
                'frame_label' => 'SUSU UHT',
                'svg_theme' => [
                    'packType' => 'box',
                    'bgFrom' => '#2563EB',
                    'bgTo' => '#1E40AF',
                    'accent' => '#DC2626',
                    'titleShort' => 'ULTRA MILK',
                    'subShort' => 'FULL CREAM',
                ],
            ],

            'kapal-api-special-mix-10x23g' => [
                'brand' => 'KAPAL API',
                'size_badge' => '10 X 23 G',
                'frame_label' => 'KOPI SPECIAL MIX',
                'svg_theme' => [
                    'packType' => 'sachet',
                    'bgFrom' => '#78350F',
                    'bgTo' => '#292524',
                    'accent' => '#D97706',
                    'titleShort' => 'KAPAL API',
                    'subShort' => 'SPECIAL MIX',
                ],
            ],

            'aqua-air-mineral-600ml-karton' => [
                'brand' => 'AQUA',
                'size_badge' => '24 BOTOL',
                'frame_label' => 'AIR MINERAL',
                'svg_theme' => [
                    'packType' => 'bottle',
                    'bgFrom' => '#38BDF8',
                    'bgTo' => '#0369A1',
                    'accent' => '#2563EB',
                    'titleShort' => 'AQUA',
                    'subShort' => 'AIR MINERAL',
                ],
            ],

            'ponds-men-facial-wash-100g' => [
                'brand' => "POND'S MEN",
                'size_badge' => '100 G',
                'frame_label' => 'FACIAL WASH',
                'svg_theme' => [
                    'packType' => 'tube',
                    'bgFrom' => '#1E3A8A',
                    'bgTo' => '#0F172A',
                    'accent' => '#38BDF8',
                    'titleShort' => "POND'S MEN",
                    'subShort' => 'ENERGY CHARGE',
                ],
            ],

            'lifebuoy-sabun-cair-total-10-825ml' => [
                'brand' => 'LIFEBUOY',
                'size_badge' => '825 ML',
                'frame_label' => 'SABUN MANDI',
                'svg_theme' => [
                    'packType' => 'pouch',
                    'bgFrom' => '#DC2626',
                    'bgTo' => '#991B1B',
                    'accent' => '#FACC15',
                    'titleShort' => 'LIFEBUOY',
                    'subShort' => 'TOTAL 10',
                ],
            ],

            'pepsodent-pasta-gigi-225g' => [
                'brand' => 'PEPSODENT',
                'size_badge' => '225 G',
                'frame_label' => 'PASTA GIGI',
                'svg_theme' => [
                    'packType' => 'tube',
                    'bgFrom' => '#DC2626',
                    'bgTo' => '#991B1B',
                    'accent' => '#2563EB',
                    'titleShort' => 'PEPSODENT',
                    'subShort' => 'PENCEGAH KAVITAS',
                ],
            ],

            'laras-facial-tissue-2x200s' => [
                'brand' => 'LARAS',
                'size_badge' => '2 X 200',
                'frame_label' => 'FACIAL TISSUE',
                'svg_theme' => [
                    'packType' => 'box',
                    'bgFrom' => '#F1F5F9',
                    'bgTo' => '#CBD5E1',
                    'accent' => '#2563EB',
                    'titleShort' => 'LARAS',
                    'subShort' => 'FACIAL TISSUE',
                ],
            ],

            'sunlight-jeruk-nipis-650ml' => [
                'brand' => 'SUNLIGHT',
                'size_badge' => '650 ML',
                'frame_label' => 'CAIRAN PENCUCI PIRING',
                'svg_theme' => [
                    'packType' => 'pouch',
                    'bgFrom' => '#A3E635',
                    'bgTo' => '#15803D',
                    'accent' => '#FACC15',
                    'titleShort' => 'SUNLIGHT',
                    'subShort' => 'JERUK NIPIS',
                ],
            ],

            'fiesta-crispy-bubble-nugget-500g' => [
                'brand' => 'FIESTA',
                'size_badge' => '500 G',
                'frame_label' => 'CHICKEN NUGGET',
                'svg_theme' => [
                    'packType' => 'box',
                    'bgFrom' => '#F59E0B',
                    'bgTo' => '#B45309',
                    'accent' => '#DC2626',
                    'titleShort' => 'FIESTA',
                    'subShort' => 'CHICKEN NUGGET',
                ],
            ],

            'mamypoko-pants-xtra-kering-m32' => [
                'brand' => 'MAMYPOKO',
                'size_badge' => 'M 32',
                'frame_label' => 'BABY DIAPERS',
                'svg_theme' => [
                    'packType' => 'pouch',
                    'bgFrom' => '#60A5FA',
                    'bgTo' => '#1D4ED8',
                    'accent' => '#F472B6',
                    'titleShort' => 'MAMYPOKO',
                    'subShort' => 'X-TRA KERING',
                ],
            ],
        ];

        $artwork = $artworks[$this->slug] ?? [];

        return array_merge([
            'brand' => 'GROSIRIA',
            'size_badge' => '',
            'frame_label' => 'PRODUK GROSIRIA',
            'svg_theme' => [
                'packType' => 'box',
                'bgFrom' => '#1E293B',
                'bgTo' => '#334155',
                'accent' => '#DC2626',
                'titleShort' => 'GROSIRIA',
                'subShort' => '',
            ],
        ], $artwork);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeRecommended(Builder $query, int $limit = 10): Builder
    {
        return $query->where('is_active', true)
            ->where('stock', '>', 0)
            ->orderByDesc('sold_count')
            ->limit($limit);
    }
}
