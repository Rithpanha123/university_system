<?php

namespace App\Console\Commands;

use App\Services\Tuition\PaymentGatewayService;
use Illuminate\Console\Command;

class ReconcileTuitionPayments extends Command
{
    protected $signature = 'tuition:reconcile {--limit=50 : Maximum number of pending transactions to verify}';

    protected $description = 'Verify pending Bakong KHQR / ABA PayWay transactions and expire stale ones';

    public function handle(PaymentGatewayService $gateways): int
    {
        $result = $gateways->reconcilePending((int) $this->option('limit'));

        $this->info("Checked {$result['checked']} pending transaction(s); {$result['paid']} newly paid.");

        return self::SUCCESS;
    }
}
