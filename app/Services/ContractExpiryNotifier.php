<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Notifications\ContractExpiryAlert;
use Carbon\Carbon;

class ContractExpiryNotifier
{
    public function processExpiringContracts(): int
    {
        $count = 0;
        $today = Carbon::today();

        EmployeeContract::query()
            ->with('employee.user')
            ->whereIn('status', ['active', 'draft'])
            ->whereNotNull('to_date')
            ->get()
            ->each(function (EmployeeContract $contract) use ($today, &$count) {
                $toDate = $contract->to_date ? Carbon::parse($contract->to_date)->startOfDay() : null;
                if (! $toDate) {
                    return;
                }

                $remaining = $today->diffInDays($toDate, false);

                if ($remaining < 0) {
                    $contract->forceFill(['status' => 'expired'])->save();
                    if (! $contract->expired_notified_at) {
                        $this->notifyEmployeeAndHr($contract, true, $remaining);
                        $contract->forceFill(['expired_notified_at' => now()])->save();
                        $count++;
                    }

                    return;
                }

                if ($remaining <= 2 && ! $contract->near_expiry_notified_at) {
                    $this->notifyEmployeeAndHr($contract, false, $remaining);
                    $contract->forceFill(['near_expiry_notified_at' => now()])->save();
                    $count++;
                }
            });

        return $count;
    }

    protected function notifyEmployeeAndHr(EmployeeContract $contract, bool $expired, int $remainingDays): void
    {
        $employeeUser = $contract->employee?->user;
        if ($employeeUser) {
            $employeeUser->notify(new ContractExpiryAlert($contract, $expired, $remainingDays));
        }

        Employee::query()
            ->where('role', 'hr')
            ->whereNotNull('user_id')
            ->with('user')
            ->get()
            ->each(function (Employee $hr) use ($contract, $expired, $remainingDays) {
                if ($hr->user) {
                    $hr->user->notify(new ContractExpiryAlert($contract, $expired, $remainingDays));
                }
            });
    }
}

