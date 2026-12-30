<?php

namespace App\Console\Commands;

use App\Modules\Orders\Services\SettlementService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class GenerateWeeklySettlementsCommand extends Command
{
    protected $signature = 'settlements:generate-weekly {--date= : Optional reference date (YYYY-MM-DD) in Africa/Cairo}';

    protected $description = 'Generate idempotent weekly Thursday merchant settlement batches for the completed Friday-Wednesday Cairo period.';

    public function handle(SettlementService $service): int
    {
        $dateOption = $this->option('date');
        $reference = is_string($dateOption) && $dateOption !== ''
            ? Carbon::parse($dateOption, 'Africa/Cairo')
            : null;

        $result = $service->generateWeeklyBatches($reference);

        $this->info(sprintf(
            'Weekly settlements [%s] (scheduled %s): generated=%d, skipped=%d, deferred=%d',
            $result['period']['period_key'],
            $result['period']['scheduled_for']->toDateString(),
            $result['generated']->count(),
            $result['skipped_count'],
            $result['deferred_count'],
        ));

        return self::SUCCESS;
    }
}
