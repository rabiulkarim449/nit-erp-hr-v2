<?php

namespace ME\Hr\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use ME\Hr\Services\DailyManpowerMail;

/** Mails the Daily Manpower SFL report. Scheduled every morning — see HrServiceProvider. */
class DailyManpowerMailCommand extends Command
{
    use Concerns\UsesHostMailSettings;

    protected $signature = 'hr:daily-manpower-mail {--date= : Report date (default today)} {--to=* : Send only to these addresses}';

    protected $description = 'Mail the Daily Manpower SFL report to the Settings > Mail Notifications recipients';

    public function handle(DailyManpowerMail $mail): int
    {
        $this->useHostMailSettings();

        $date = $this->option('date') ? Carbon::parse($this->option('date')) : today();
        $sent = $mail->send($date, $this->option('to') ?: null);

        $this->line($sent
            ? 'Daily manpower for ' . $date->toDateString() . ' sent to: ' . implode(', ', $sent)
            : 'Not sent (off in Settings > Mail Notifications, or no recipient picked).');

        return self::SUCCESS;
    }
}
