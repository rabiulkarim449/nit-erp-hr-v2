<?php

namespace ME\Hr\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use ME\Hr\Http\Controllers\HrReportController;

/**
 * The Daily Manpower SFL report (HR Reports → Daily Manpower SFL), mailed every morning
 * (hr:daily-manpower-mail, scheduled) with the same figures as the screen, as a table in the
 * mail body (like the other scheduled mails — no attachment).
 */
class DailyManpowerMail
{
    /** Settings > Mail Notifications key (on / off + hand-picked recipients). */
    public const MAIL_ACTION = 'hr_daily_manpower_sfl';

    public const REPORT = 'daily-manpower-sfl';

    public function mailEnabled(): bool
    {
        return ! class_exists(\App\Models\MailNotificationSetting::class) || \App\Models\MailNotificationSetting::enabled(self::MAIL_ACTION);
    }

    /** Users picked in Settings > Mail Notifications + HR_DAILY_MANPOWER_MAIL_TO + approval test recipients. */
    public function recipients(): Collection
    {
        $picked = class_exists(\App\Models\MailNotificationSetting::class)
            ? (\App\Models\MailNotificationSetting::recipientEmailOverride(self::MAIL_ACTION) ?? []) : [];

        return collect($picked)->concat(config('hr.daily_manpower_mail.to', []))->concat(config('approval.test_recipients', []))
            ->map(fn ($e) => strtolower(trim((string) $e)))
            ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL) !== false)->unique()->values();
    }

    /** The report's own figures for $date: [rows, grand, reportDate] — straight from the report screen. */
    public function data(Carbon $date): array
    {
        $view = app(HrReportController::class)->show(self::REPORT, $this->request($date));

        return collect($view->getData())->only(['rows', 'grand', 'reportDate'])->all();
    }

    /**
     * Mails the report for $date; returns the addresses it went to (empty = off or no recipient).
     * Every attempt is written to the Laravel log.
     */
    public function send(Carbon $date, ?array $to = null): array
    {
        $context = ['date' => $date->toDateString()];
        if ($to === null && ! $this->mailEnabled()) {
            Log::info('Daily manpower mail skipped: off in Settings > Mail Notifications.', $context);

            return [];
        }

        $emails = $to !== null ? collect($to)->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))->values()->all() : $this->recipients()->all();
        if ($emails === []) {
            Log::warning('Daily manpower mail not sent: no recipient (Settings > Mail Notifications or HR_DAILY_MANPOWER_MAIL_TO).', $context);

            return [];
        }

        $data = $this->data($date);
        $subject = 'Daily Manpower SFL — ' . $date->format('d M Y');
        $link = rtrim((string) config('app.url'), '/') . '/admin/hr-center/reports/' . self::REPORT;

        try {
            Mail::send('hr::emails.daily-manpower', $data + ['date' => $date, 'link' => $link], function ($message) use ($emails, $subject) {
                $message->to($emails)->subject($subject);
                // Tells the host's test-mode redirect to keep these recipients (it only adds the test ones).
                $message->getHeaders()->addTextHeader('X-Keep-Recipients', '1');
            });
        } catch (\Throwable $e) {
            Log::error('Daily manpower mail failed: ' . $e->getMessage(), $context + ['recipients' => $emails]);

            throw $e;
        }
        Log::info('Daily manpower mail sent.', $context + ['recipients' => $emails]);

        return $emails;
    }

    private function request(Carbon $date): Request
    {
        return Request::create('/admin/hr-center/reports/' . self::REPORT, 'GET', ['print' => 1, 'date' => $date->toDateString()]);
    }
}
