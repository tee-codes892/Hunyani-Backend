<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeContractResource extends JsonResource
{
    protected function remainingDays(): ?int
    {
        if (! $this->to_date) {
            return null;
        }

        return now()->startOfDay()->diffInDays($this->to_date->startOfDay(), false);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $remaining = $this->remainingDays();
        $lifecycle = $remaining === null ? 'unknown' : ($remaining < 0 ? 'expired' : 'active');

        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'contract_number' => $this->contract_number,
            'from_date' => $this->from_date?->format('Y-m-d'),
            'to_date' => $this->to_date?->format('Y-m-d'),
            'status' => $this->status,
            'remaining_days' => $remaining,
            'lifecycle_status' => $lifecycle,
            'expired' => $remaining !== null ? $remaining < 0 : null,
            'probation_end_date' => $this->probation_end_date?->format('Y-m-d'),
            'notice_period_days' => $this->notice_period_days,
            'weekly_hours' => $this->weekly_hours !== null ? (float) $this->weekly_hours : null,
            'contract_notes' => $this->contract_notes,
            'signed_at' => $this->signed_at?->toIso8601String(),
            'terminated_at' => $this->terminated_at?->toIso8601String(),
            'renewed_from_id' => $this->renewed_from_id,
            'employee_snapshot' => $this->employee_snapshot,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
