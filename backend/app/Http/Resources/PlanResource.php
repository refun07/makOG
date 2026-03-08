<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'trial_days' => $this->trial_days,
            'grace_period_days' => $this->grace_period_days,
            'is_active' => $this->is_active,
            'prices' => $this->whenLoaded('prices', function () {
                return $this->prices->map(fn ($price) => [
                    'id' => $price->id,
                    'amount' => $price->amount,
                    'currency' => $price->currency,
                    'interval_unit' => $price->interval_unit,
                    'interval_count' => $price->interval_count,
                ]);
            }),
            'created_at' => $this->created_at,
        ];
    }
}
