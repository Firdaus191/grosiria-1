<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class GrosiriaStatsOverview extends StatsOverviewWidget
{
    private const LOW_STOCK_THRESHOLD = 20;

    protected static ?int $sort = 1;

    // Memperbarui ringkasan setiap 10 detik.
    protected ?string $pollingInterval = '10s';

    protected function getStats(): array
    {
        // 1. Pesanan baru yang belum diproses Admin.
        $pendingOrders = Order::query()
            ->where('order_status', 'pending_payment')
            ->count();

        // 2. Pesanan yang siap diambil pelanggan.
        $readyPickup = Order::query()
            ->where('order_status', 'ready_for_pickup')
            ->where('fulfillment_method', 'pickup')
            ->count();

        // 3. Pesanan yang sedang dalam pengiriman.
        $onDelivery = Order::query()
            ->where('order_status', 'on_delivery')
            ->where('fulfillment_method', 'delivery')
            ->count();

        // 4. Produk aktif yang stoknya habis.
        $outOfStock = Product::query()
            ->where('is_active', true)
            ->where('stock', '<=', 0)
            ->count();

        $lowStock = Product::query()
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->where('stock', '<', self::LOW_STOCK_THRESHOLD)
            ->count();

        return [
            Stat::make(
                'Pesanan Belum Diproses',
                number_format($pendingOrders, 0, ',', '.') . ' Pesanan'
            )
                ->description('Menunggu penanganan Admin')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),

            Stat::make(
                'Pesanan Siap Pickup',
                number_format($readyPickup, 0, ',', '.') . ' Pesanan'
            )
                ->description('Menunggu diambil pelanggan')
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('info'),

            Stat::make(
                'Pesanan Dalam Pengiriman',
                number_format($onDelivery, 0, ',', '.') . ' Pesanan'
            )
                ->description('Sedang dikirim kepada pelanggan')
                ->descriptionIcon('heroicon-m-truck')
                ->color('primary'),

            Stat::make(
                'Produk Stok Habis',
                number_format($outOfStock, 0, ',', '.') . ' Produk'
            )
                ->description(
                    $outOfStock > 0
                        ? 'Perlu dilakukan pengisian stok'
                        : 'Tidak ada produk yang stoknya habis'
                )
                ->descriptionIcon(
                    $outOfStock > 0
                        ? 'heroicon-m-exclamation-triangle'
                        : 'heroicon-m-check-circle'
                )
                ->color($outOfStock > 0 ? 'danger' : 'success'),

            Stat::make(
                'Produk Stok Menipis',
                number_format($lowStock, 0, ',', '.') . ' Produk'
            )
                ->description(
                    $lowStock > 0
                        ? 'Stok di bawah '.self::LOW_STOCK_THRESHOLD.'; pertimbangkan restock'
                        : 'Tidak ada produk dengan stok menipis'
                )
                ->descriptionIcon($lowStock > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle')
                ->color($lowStock > 0 ? 'warning' : 'success'),
        ];
    }
}
