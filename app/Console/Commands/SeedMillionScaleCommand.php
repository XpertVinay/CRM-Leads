<?php

namespace App\Console\Commands;

use Database\Seeders\MillionScaleVerificationSeeder;
use Illuminate\Console\Command;

class SeedMillionScaleCommand extends Command
{
    protected $signature = 'crm:seed-scale
                            {--scale=1.0 : Scale multiplier (1.0 = ~2,050,000 rows)}
                            {--chunk=1500 : Batch insert chunk size (100-1500)}
                            {--wipe : Wipe existing scale-tenant rows before seeding}
                            {--resume : Reuse existing accounts/contacts/deals/leads and seed remaining tables}';

    protected $description = 'Seed millions of encrypted, multi-tenant fake records for performance and isolation verification';

    public function handle(MillionScaleVerificationSeeder $seeder): int
    {
        $scale = (float) $this->option('scale');
        $chunk = (int) $this->option('chunk');
        $wipe = (bool) $this->option('wipe');
        $resume = (bool) $this->option('resume');

        $startedAt = microtime(true);

        $seeder->configure(
            scale: $scale,
            chunkSize: $chunk,
            wipeExistingScale: $wipe,
            progressCallback: fn (string $msg) => $this->info('['.now()->format('H:i:s').'] '.$msg),
            resumeRemaining: $resume,
        );

        $seeder->run();

        $elapsed = round(microtime(true) - $startedAt, 2);
        $this->info("Completed in {$elapsed}s.");

        return self::SUCCESS;
    }
}
