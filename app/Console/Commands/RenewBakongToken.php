<?php

namespace App\Console\Commands;

use App\Services\Bakong\BakongClient;
use Illuminate\Console\Command;
use Throwable;

class RenewBakongToken extends Command
{
    protected $signature = 'bakong:renew-token';

    protected $description = 'Renew the Bakong Open API token (requires BAKONG_EMAIL) and store it encrypted';

    public function handle(BakongClient $client): int
    {
        try {
            $client->renewToken();
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Bakong token renewed and stored.');

        return self::SUCCESS;
    }
}
