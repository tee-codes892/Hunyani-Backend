<?php

namespace App\Console\Commands;

use App\Services\ContractExpiryNotifier;
use Illuminate\Console\Command;

class NotifyExpiringContracts extends Command
{
    protected $signature = 'contracts:notify-expiry';

    protected $description = 'Notify HR and employees about contracts near expiry or expired';

    public function handle(ContractExpiryNotifier $notifier): int
    {
        $count = $notifier->processExpiringContracts();
        $this->info('Processed contract expiry notifications: '.$count);

        return self::SUCCESS;
    }
}

