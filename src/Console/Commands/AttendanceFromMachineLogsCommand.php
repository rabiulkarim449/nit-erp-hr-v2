<?php

namespace ME\Hr\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use ME\Hr\Http\Controllers\AttendanceMachineController;

/**
 * Build attendance again from the machine punches already saved (hr_attendance_machine_logs).
 * e.g. php artisan hr:attendance-from-logs --emp=4179 --emp=4180 --from=2026-12-15
 */
class AttendanceFromMachineLogsCommand extends Command
{
    protected $signature = 'hr:attendance-from-logs {--emp=* : Emp ID(s) (as on the machine)} {--from= : First date (Y-m-d)} {--to= : Last date (default today)}';

    protected $description = 'Build attendance again from the saved machine punches (e.g. after an employee is restored)';

    public function handle(AttendanceMachineController $machine): int
    {
        $codes = array_values(array_filter(array_map('trim', (array) $this->option('emp'))));
        if (! $codes || ! $this->option('from')) {
            $this->error('Give --emp=<Emp ID> (one or more) and --from=<Y-m-d>.');

            return self::FAILURE;
        }
        $from = Carbon::parse($this->option('from'));
        $to = $this->option('to') ? Carbon::parse($this->option('to')) : today();

        [$punches, $applied] = $machine->replayMachineLogs($codes, $from, $to);
        $this->info("Emp ID " . implode(', ', $codes) . " · {$from->toDateString()} to {$to->toDateString()}: {$punches} punch(es) read, {$applied} applied to attendance.");

        return self::SUCCESS;
    }
}
