<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use App\Models\Master\Employee;
use App\Services\Master\EmployeeService;

#[Signature('employees:sync-organization')]
#[Description('Synchronize employee organization based on active primary placement')]
class SyncEmployeeOrganization extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(EmployeeService $employees): int
    {
        $processed = 0;

        Employee::query()
            ->whereHas('placements', function ($query) {
                $query
                    ->where('is_primary', true)
                    ->activeOn();
            })
            ->chunkById(100, function ($chunk) use ($employees, &$processed) {
                foreach ($chunk as $employee) {
                    $employees->syncEmployeeColumns($employee);

                    $processed++;
                }
            });

        $this->info(
            "Successfully synchronized {$processed} employees."
        );

        return self::SUCCESS;
    }
}
