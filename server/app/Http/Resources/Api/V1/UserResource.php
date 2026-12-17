<?php

namespace App\Http\Resources\Api\V1;

use App\Services\MemberTierService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role,
            'points_balance' => $this->points_balance,
            'member_tier' => $this->member_tier,
            'point_multiplier' => app(MemberTierService::class)->multiplierFor($this->member_tier),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
