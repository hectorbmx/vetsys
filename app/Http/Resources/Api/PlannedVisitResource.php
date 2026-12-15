<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlannedVisitResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'customer_name' => $this->customer?->full_name,
            'visit_date' => $this->visit_date->toDateString(),
            'visit_time' => $this->visit_time ? substr($this->visit_time, 0, 5) : null,
            'location' => $this->location,
            'animals' => $this->animals->map(fn ($animal) => ['id' => $animal->id, 'name' => $animal->name])->values(),
            'day_position' => $this->day_position,
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
        ];
    }
}
