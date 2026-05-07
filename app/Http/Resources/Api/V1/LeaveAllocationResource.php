<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaveAllocationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'composite_key' => $this->composite_key,
            'employee_id' => $this->employee_id,
            'days' => round((float) $this->days, 2),
            'month' => (int) $this->month,
            'year' => (int) $this->year,
            'reason' => $this->reason,
            'assigned_on' => $this->assigned_on?->toIso8601String(),
            'type' => $this->type,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
