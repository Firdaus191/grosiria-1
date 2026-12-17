<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;

class MemberTierService
{
    private const THRESHOLDS = [
        'reguler' => 0,
        'silver' => 1000000,
        'gold' => 2000000,
        'platinum' => 5000000,
    ];

    private const MULTIPLIERS = [
        'reguler' => 1.0,
        'silver' => 1.2,
        'gold' => 1.5,
        'platinum' => 2.0,
    ];

    public function qualifyingSpend(User $user): int
    {
        return (int) Order::query()
            ->where('user_id', $user->id)
            ->whereHas('payment', fn ($query) => $query->whereIn('transaction_status', ['settlement', 'capture']))
            ->sum('grand_total');
    }

    public function tierForSpend(int $totalSpent): string
    {
        foreach (array_reverse(self::THRESHOLDS, true) as $tier => $threshold) {
            if ($totalSpent >= $threshold) {
                return $tier;
            }
        }

        return 'reguler';
    }

    public function multiplierFor(?string $tier): float
    {
        return self::MULTIPLIERS[$tier ?? 'reguler'] ?? self::MULTIPLIERS['reguler'];
    }

    public function pointsFor(?string $tier, int $basePoints): int
    {
        return (int) round($basePoints * $this->multiplierFor($tier), 0, PHP_ROUND_HALF_UP);
    }

    public function sync(User $user): void
    {
        $tier = $this->tierForSpend($this->qualifyingSpend($user));

        if ($user->member_tier !== $tier) {
            $user->forceFill(['member_tier' => $tier])->save();
        }
    }
}
