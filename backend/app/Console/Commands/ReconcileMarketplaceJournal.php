<?php

namespace App\Console\Commands;

use App\Modules\Commerce\Services\MarketplaceJournalService;
use App\Modules\Commerce\Services\SandboxPaymentGateway;
use Illuminate\Console\Command;

class ReconcileMarketplaceJournal extends Command
{
    protected $signature = 'khadra:reconcile-marketplace-journal {--apply : Post missing sandbox entries}';

    protected $description = 'Compare sandbox marketplace journal entries with their finalized sources';

    public function handle(MarketplaceJournalService $journal, SandboxPaymentGateway $gateway): int
    {
        $apply = (bool) $this->option('apply');
        if ($apply && !$gateway->enabled()) {
            $this->error('Applying changes requires sandbox payments to be enabled in the local or testing environment.');

            return self::FAILURE;
        }

        $result = $journal->reconcile($apply);
        $this->table(['Result', 'Count'], collect($result)->map(fn (int $count, string $label) => [$label, $count])->values()->all());

        return $result['missing'] + $result['mismatched'] + $result['orphaned'] === 0 ? self::SUCCESS : self::FAILURE;
    }
}
