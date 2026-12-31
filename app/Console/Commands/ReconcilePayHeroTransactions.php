<?php

namespace App\Console\Commands;

use App\Services\PayHeroService;
use Illuminate\Console\Command;

class ReconcilePayHeroTransactions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payhero:reconcile {--delete : Delete unverified/unpaid PayHero records}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Validate all PayHero SOD passes, ticket orders, and donations against PayHero API and optionally delete unverified ones.';

    /**
     * Execute the console command.
     */
    public function handle(PayHeroService $payHeroService): int
    {
        $delete = (bool) $this->option('delete');
        $summary = $payHeroService->reconcileRecords(deleteUnverified: $delete);

        if (! $summary['api_reachable']) {
            $this->error('Could not reach PayHero API (/api/v2/transactions). Aborted without deleting any records.');

            return self::FAILURE;
        }

        $this->info("Fetched {$summary['inbound_count']} settled inbound PayHero payments.");
        $this->info("Verified: {$summary['verified_passes']} SOD passes, {$summary['verified_orders']} ticket orders, {$summary['verified_donations']} donations.");

        if ($delete) {
            $this->warn("Deleted unverified: {$summary['deleted_passes']} SOD passes, {$summary['deleted_orders']} ticket orders, {$summary['deleted_donations']} donations.");
        }

        return self::SUCCESS;
    }
}
