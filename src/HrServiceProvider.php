<?php
namespace ME\Hr;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use ME\Hr\Http\Middleware\HrMachineTokenMiddleware;

class HrServiceProvider extends ServiceProvider
{
    public function boot(Router $router)
    {
        $this->registerNumberInputStyle();

        $router->aliasMiddleware('hr.machine', HrMachineTokenMiddleware::class);

        if (file_exists(__DIR__ . '/routes/web.php')) {
            $this->loadRoutesFrom(__DIR__ . '/routes/web.php');
        }

        if (file_exists(__DIR__ . '/routes/api.php')) {
            $this->loadRoutesFrom(__DIR__ . '/routes/api.php');
        }

        $this->loadViewsFrom(__DIR__ . '/resources/views', 'hr');
        $this->loadTranslationsFrom(__DIR__ . '/resources/lang', 'hr');
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        $this->publishes([
            __DIR__ . '/Config' => config_path('hr'),
        ], 'hr-config');

        if ($this->app->runningInConsole()) {
            $this->commands([\ME\Hr\Console\Commands\AbsentAlertCommand::class, \ME\Hr\Console\Commands\AbsenceLettersCommand::class, \ME\Hr\Console\Commands\DailyManpowerMailCommand::class, \ME\Hr\Console\Commands\AttendanceFromMachineLogsCommand::class]);
        }

        // Morning mail: employees absent several working days in a row (Settings > Mail Notifications).
        $this->callAfterResolving(\Illuminate\Console\Scheduling\Schedule::class, function (\Illuminate\Console\Scheduling\Schedule $schedule) {
            $schedule->command('hr:absent-alert')->dailyAt(config('hr.absent_alert.at', '09:00'))->withoutOverlapping();
            // Section 27(3A) absence letters: 1st / 2nd / 3rd letter dates, Resign after the 3rd.
            if (config('hr.absence_letters.enabled', true)) {
                $schedule->command('hr:absence-letters')->dailyAt(config('hr.absence_letters.at', '08:30'))->withoutOverlapping();
            }
            // Daily Manpower SFL report to its recipients every morning.
            $schedule->command('hr:daily-manpower-mail')->dailyAt(config('hr.daily_manpower_mail.at', '09:00'))->withoutOverlapping();
        });

        config(['mail_notifications.actions' => array_merge([
            \ME\Hr\Services\AbsentAlert::MAIL_ACTION => ['title' => 'HR: Employee absent ' . config('hr.absent_alert.days', 3) . ' days in a row', 'group' => 'HR', 'approval' => false],
            \ME\Hr\Services\AbsenceLetters::MAIL_ACTION => ['title' => 'HR: Absence letters issued (1st / 2nd / 3rd) and auto Resign', 'group' => 'HR', 'approval' => false],
            \ME\Hr\Services\DailyManpowerMail::MAIL_ACTION => ['title' => 'HR: Daily Manpower SFL report (every morning ' . config('hr.daily_manpower_mail.at', '09:00') . ')', 'group' => 'HR', 'approval' => false],
        ], config('mail_notifications.actions', []))]);

        // Merge hr-permission into main permission config
        $hrPermissions = config('hr-permission');
        if ($hrPermissions && is_array($hrPermissions)) {
            $mainPermissions = config('permission', []);
            // If main permission is using ['modules' => ...] structure, merge into modules
            if (isset($mainPermissions['modules']) && is_array($mainPermissions['modules'])) {
                $mainPermissions['modules']['HR AND COMPLIANCE'] = $hrPermissions['HR AND COMPLIANCE'] ?? [];
                config(['permission' => $mainPermissions]);
            } else {
                // Flat merge (fallback)
                config(['permission' => array_merge($mainPermissions, $hrPermissions)]);
            }
        }

        $this->registerApprovalModules();
    }

    /** Leave and salary advance approvals go through the host app's central Approvals (page + mail). */
    private function registerApprovalModules(): void
    {
        if (! interface_exists(\App\Contracts\ApprovalHandlerInterface::class)) {
            return;
        }

        config(['approval.modules' => array_merge([
            \ME\Hr\Services\HrApprovals::LEAVE => \ME\Hr\Approvals\LeaveApprovalHandler::class,
            \ME\Hr\Services\HrApprovals::ADVANCE => \ME\Hr\Approvals\AdvanceApplicationApprovalHandler::class,
        ], config('approval.modules', []))]);

        config(['mail_notifications.actions' => array_merge([
            \ME\Hr\Services\HrApprovals::LEAVE => ['title' => 'Approval: HR Leave', 'group' => 'Approval', 'approval' => true],
            \ME\Hr\Services\HrApprovals::ADVANCE => ['title' => 'Approval: Salary Advance (HR & Accounts)', 'group' => 'Approval', 'approval' => true],
        ], config('mail_notifications.actions', []))]);
    }

    public function register()
    {
        if (file_exists(__DIR__ . '/Config/config.php')) {
            $this->mergeConfigFrom(__DIR__ . '/Config/config.php', 'hr');
        }

        if (file_exists(__DIR__ . '/Config/sidebar.php')) {
            $this->mergeConfigFrom(__DIR__ . '/Config/sidebar.php', 'hr-sidebar');
        }

        if (file_exists(__DIR__ . '/Config/permission.php')) {
            $this->mergeConfigFrom(__DIR__ . '/Config/permission.php', 'hr-permission');
        }

        if (file_exists(__DIR__ . '/Config/checklist.php')) {
            $this->mergeConfigFrom(__DIR__ . '/Config/checklist.php', 'checklist');
        }
    }

    /**
     * Number inputs across the admin panel: no spinner arrows, text centered.
     * Pushed once per request into the admin layout's @stack('css'); every
     * SFL package registers this, the shared container flag keeps it single.
     */
    private function registerNumberInputStyle(): void
    {
        \Illuminate\Support\Facades\View::composer('*layouts.app', function ($view) {
            if ($this->app->bound('sfl.number-input-style')) {
                return;
            }
            $this->app->instance('sfl.number-input-style', true);

            $view->getFactory()->startPush('css', '<style>'
                . 'input[type="number"]::-webkit-outer-spin-button,'
                . 'input[type="number"]::-webkit-inner-spin-button{-webkit-appearance:none;margin:0;}'
                . 'input[type="number"]{-moz-appearance:textfield;appearance:textfield;text-align:center !important;}'
                . '</style>');
        });
    }
}
