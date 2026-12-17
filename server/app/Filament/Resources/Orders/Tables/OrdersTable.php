<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use App\Services\GrosiriaOrderService;
use DomainException;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order_number')
                    ->searchable(),
                TextColumn::make('user.name')
                    ->searchable(),
                TextColumn::make('user_address_id')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('voucher.title')
                    ->searchable(),
                TextColumn::make('fulfillment_method')
                    ->label('Metode')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'pickup' => 'Pickup',
                        'delivery' => 'Delivery',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'pickup' => 'info',
                        'delivery' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('pickup_code')
                    ->label('PIN Pickup')
                    ->badge()
                    ->color('info')
                    ->copyable()
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('subtotal_amount')
                    ->label('Subtotal')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('shipping_cost')
                    ->label('Ongkir')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('voucher_discount_amount')
                    ->label('Diskon Voucher')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('points_redeemed')
                    ->numeric(locale: 'id')
                    ->suffix(' G-Poin')
                    ->sortable(),
                TextColumn::make('points_discount_amount')
                    ->label('Diskon Poin')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('grand_total')
                    ->label('Grand Total')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('points_earned')
                    ->numeric(locale: 'id')
                    ->suffix(' G-Poin')
                    ->sortable(),
                TextColumn::make('payment.transaction_status')
                    ->label('Pembayaran')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'settlement' => 'Lunas',
                        'capture' => 'Terkonfirmasi',
                        'pending' => 'Menunggu pembayaran',
                        'deny' => 'Ditolak',
                        'cancel' => 'Dibatalkan',
                        'expire' => 'Kedaluwarsa',
                        'refund' => 'Dikembalikan',
                        default => 'Belum tersedia',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'settlement', 'capture' => 'success',
                        'pending' => 'warning',
                        'deny', 'cancel', 'expire', 'refund' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('order_status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => str($state)->replace('_', ' ')->headline()->toString())
                    ->color(fn (?string $state): string => match ($state) {
                        'pending_payment' => 'gray',
                        'processing' => 'warning',
                        'ready_for_pickup' => 'info',
                        'on_delivery' => 'primary',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('receipt_pdf_path')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('confirmCashPayment')
                    ->label('Konfirmasi Pembayaran')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi pembayaran tunai')
                    ->modalDescription(fn (Order $record): string => 'Pastikan pembayaran tunai sebesar Rp '
                        .number_format((float) $record->grand_total, 0, ',', '.')
                        .' untuk pesanan '.$record->order_number
                        .' benar-benar sudah diterima.')
                    ->modalSubmitActionLabel('Ya, pembayaran diterima')
                    ->modalCancelActionLabel('Belum, kembali')
                    ->modalIcon('heroicon-o-banknotes')
                    ->modalIconColor('success')
                    ->visible(fn (Order $record): bool => $record->payment?->payment_type === 'cash'
                        && $record->payment?->transaction_status === 'pending'
                        && $record->order_status !== 'cancelled')
                    ->action(function (Order $record, GrosiriaOrderService $service): void {
                        $confirmed = $service->confirmCashPayment($record);

                        Notification::make()
                            ->title($confirmed ? 'Pembayaran berhasil dikonfirmasi' : 'Pembayaran sudah terkonfirmasi')
                            ->body('Saldo G-Poin pelanggan telah disinkronkan dan struk PDF tersedia di halaman pesanan pelanggan.')
                            ->success()
                            ->send();
                    }),
                Action::make('advanceFulfillment')
                    ->label(fn (Order $record): string => $record->order_status === 'processing'
                        ? 'Mulai Pengiriman'
                        : 'Selesaikan Pesanan')
                    ->icon('heroicon-o-arrow-right')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->visible(fn (Order $record): bool => $record->payment?->isPaid()
                        && (
                            ($record->fulfillment_method === 'delivery'
                                && in_array($record->order_status, ['processing', 'on_delivery'], true))
                            || ($record->fulfillment_method === 'pickup'
                                && $record->order_status === 'ready_for_pickup')
                        ))
                    ->action(function (Order $record, GrosiriaOrderService $service): void {
                        try {
                            $status = $service->advanceFulfillmentStatus($record);

                            Notification::make()
                                ->title($status === 'completed'
                                    ? 'Pesanan berhasil diselesaikan'
                                    : 'Pesanan berhasil masuk proses pengiriman')
                                ->success()
                                ->send();
                        } catch (DomainException $exception) {
                            Notification::make()
                                ->title('Status pesanan tidak dapat diperbarui')
                                ->body($exception->getMessage())
                                ->warning()
                                ->send();
                        }
                    }),
                Action::make('cancelPendingOrder')
                    ->label('Batalkan Pesanan')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan pesanan yang menunggu pembayaran')
                    ->modalDescription('Stok akan dikembalikan dan pembayaran ditandai dibatalkan.')
                    ->visible(fn (Order $record): bool => $record->order_status === 'pending_payment'
                        && $record->payment?->transaction_status === 'pending')
                    ->action(function (Order $record, GrosiriaOrderService $service): void {
                        try {
                            $service->cancelPendingOrder($record);

                            Notification::make()
                                ->title('Pesanan dibatalkan dan stok dikembalikan')
                                ->success()
                                ->send();
                        } catch (DomainException $exception) {
                            Notification::make()
                                ->title('Pesanan tidak dapat dibatalkan')
                                ->body($exception->getMessage())
                                ->warning()
                                ->send();
                        }
                    }),
            ]);
    }
}
