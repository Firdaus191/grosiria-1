<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PointLedger;
use App\Models\User;
use App\Models\UserVoucher;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class GrosiriaOrderService
{
    /**
     * Logika Tebus Voucher dengan Poin (Sesuai Flowchart: Voucher Marketplace)
     */
    public function redeemVoucherWithPoints(User $user, Voucher $voucher): UserVoucher
    {
        return DB::transaction(function () use ($user, $voucher) {
            // Row lock: cegah race condition (kuota voucher & saldo poin tertebus ganda)
            $voucher = Voucher::query()->lockForUpdate()->findOrFail($voucher->id);
            $user = User::query()->lockForUpdate()->findOrFail($user->id);

            if (!$voucher->is_active || $voucher->used_count >= $voucher->quota) {
                throw new Exception('Voucher tidak aktif atau kuota telah habis.');
            }

            if ($user->points_balance < $voucher->points_cost) {
                throw new Exception('Saldo G-Poin Anda tidak mencukupi untuk menebus voucher ini.');
            }

            if ($voucher->points_cost > 0) {
                $user->decrement('points_balance', $voucher->points_cost);
                $user->refresh();

                PointLedger::create([
                    'user_id' => $user->id,
                    'order_id' => null,
                    'transaction_type' => 'redeem',
                    'points_amount' => -$voucher->points_cost,
                    'balance_after' => $user->points_balance,
                    'description' => "Tebus Voucher Promo: {$voucher->code}",
                ]);
            }

            // Kuota terpakai bertambah saat voucher diklaim
            $voucher->increment('used_count');

            return UserVoucher::create([
                'user_id' => $user->id,
                'voucher_id' => $voucher->id,
                'status' => 'available',
                'claimed_at' => now(),
            ]);
        });
    }

    /**
     * Menyelesaikan pembayaran dan menerapkan dampak transaksi secara idempoten.
     * Stok dan sold_count sudah diperbarui saat checkout, jadi tidak diubah lagi di sini.
     */
    public function handleOrderPaid(Order $order): void
    {
        $this->settleOrderPayment($order, false);
    }

    public function confirmCashPayment(Order $order): bool
    {
        return $this->settleOrderPayment($order, true);
    }

    private function settleOrderPayment(Order $order, bool $cashOnly): bool
    {
        return DB::transaction(function () use ($order, $cashOnly): bool {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $payment = Payment::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($cashOnly && $payment->payment_type !== 'cash') {
                throw new \DomainException('Konfirmasi manual hanya tersedia untuk pembayaran tunai.');
            }

            $alreadyPaid = $payment->isPaid();

            if (!$alreadyPaid && $payment->transaction_status !== 'pending') {
                throw new \DomainException('Status pembayaran tidak dapat dikonfirmasi.');
            }

            if ($order->order_status === 'cancelled') {
                throw new \DomainException('Pesanan yang dibatalkan tidak dapat dikonfirmasi pembayarannya.');
            }

            if (!$alreadyPaid) {
                $payment->update([
                    'transaction_status' => 'settlement',
                    'paid_at' => now(),
                ]);
            } elseif (!$payment->paid_at) {
                $payment->update(['paid_at' => now()]);
            }

            if ($order->order_status === 'pending_payment') {
                $order->update([
                    'order_status' => $order->fulfillment_method === 'pickup'
                        ? 'ready_for_pickup'
                        : 'processing',
                    'pickup_code' => $order->fulfillment_method === 'pickup'
                        ? ($order->pickup_code ?: strtoupper(Str::random(6)))
                        : null,
                ]);
            } elseif ($order->fulfillment_method === 'pickup' && !$order->pickup_code) {
                $order->update(['pickup_code' => strtoupper(Str::random(6))]);
            }

            if ($order->voucher_id) {
                UserVoucher::query()
                    ->where('user_id', $order->user_id)
                    ->where('voucher_id', $order->voucher_id)
                    ->where('status', 'available')
                    ->limit(1)
                    ->update(['status' => 'used', 'used_at' => now()]);
            }

            $hasEarnLedger = PointLedger::query()
                ->where('order_id', $order->id)
                ->where('transaction_type', 'earn')
                ->exists();

            if ($order->points_earned > 0 && !$hasEarnLedger) {
                $user = User::query()->lockForUpdate()->findOrFail($order->user_id);
                $user->increment('points_balance', $order->points_earned);
                $user->refresh();

                PointLedger::create([
                    'user_id' => $user->id,
                    'order_id' => $order->id,
                    'transaction_type' => 'earn',
                    'points_amount' => $order->points_earned,
                    'balance_after' => $user->points_balance,
                    'description' => "Perolehan G-Poin dari transaksi #{$order->order_number}",
                ]);
            }

            return !$alreadyPaid;
        });
    }
}
