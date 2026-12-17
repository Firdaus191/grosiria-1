<?php

namespace App\Filament\Resources\Vouchers\Pages;

use App\Filament\Resources\Vouchers\VoucherResource;
use App\Models\Voucher;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditVoucher extends EditRecord
{
    protected static string $resource = VoucherResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->using(fn (Voucher $record): bool => $record->deleteIfUnreferenced())
                ->failureNotificationTitle(
                    'Voucher sudah diklaim atau digunakan pada pesanan, sehingga tidak dapat dihapus.'
                ),
        ];
    }
}
