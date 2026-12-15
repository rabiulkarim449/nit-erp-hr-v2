<?php

namespace ME\Hr\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use ME\Hr\Models\HrEmployee;
use ME\Hr\Http\Controllers\AttendanceMachineController;

/**
 * Deleted Employees: an employee delete removes the hr_employees row, but the host's Data Change
 * Log (activity_logs, event "delete") keeps the whole row. This page lists those still deleted and
 * puts the ticked ones back with the same id and data — their attendance, salary, leave … rows
 * (kept under that id) belong to them again, and the machine punches saved while they were deleted
 * are turned into attendance. Sidebar: HR → Reports → Employee → Deleted Employee; permission hr_deleted_employee_report.view (view & restore).
 */
class HrDeletedEmployeeController extends Controller
{
    private const ABILITY = 'hr_deleted_employee_report.view';

    public function index(Request $request): View
    {
        abort_unless($request->user()?->can(self::ABILITY), 403);

        $rows = $this->deleted();
        if ($q = mb_strtolower(trim((string) $request->input('search')))) {
            $rows = $rows->filter(fn ($r) => str_contains(mb_strtolower($r['code'] . ' ' . $r['name']), $q))->values();
        }

        return view('hr::employees.deleted', ['rows' => $rows, 'request' => $request]);
    }

    public function restore(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can(self::ABILITY), 403);
        $request->validate(['logs' => ['required', 'array', 'min:1'], 'logs.*' => ['integer']],
            ['logs.required' => 'Tick at least one employee to restore.']);

        $byLog = $this->deleted()->keyBy('log_id');
        $columns = array_flip(Schema::getColumnListing('hr_employees'));
        $restored = [];
        $errors = [];

        foreach (array_unique(array_map('intval', $request->input('logs'))) as $logId) {
            $r = $byLog->get($logId);
            if (! $r) {
                $errors[] = "Log #{$logId}: not a deleted employee (or already restored).";
                continue;
            }
            if ($r['code'] !== '' && HrEmployee::query()->where('employee_id', $r['code'])->exists()) {
                $errors[] = "ID {$r['code']} ({$r['name']}): another employee now has this ID — change that one first.";
                continue;
            }
            try {
                DB::transaction(function () use ($r, $columns) {
                    $employee = new HrEmployee();
                    $employee->timestamps = false; // keep the old created / updated dates
                    // Raw: the model's setters (mobile → personal_contact …) must not rewrite the old row.
                    $employee->setRawAttributes(array_intersect_key($r['old'], $columns));
                    $employee->save(); // a "create" line in the Data Change Log
                });
                // Punches the machine sent while they were deleted → attendance for those days.
                if ($r['code'] !== '') {
                    try {
                        app(AttendanceMachineController::class)->replayMachineLogs([$r['code']], \Carbon\Carbon::parse($r['deleted_at']), today());
                    } catch (\Throwable $e) {
                        report($e);
                    }
                }
                $restored[] = $r['code'] . ' ' . $r['name'];
            } catch (\Throwable $e) {
                report($e);
                $errors[] = "ID {$r['code']} ({$r['name']}): could not be restored — " . $e->getMessage();
            }
        }

        $back = redirect()->route('hr-center.employees.deleted');
        if ($restored) {
            $back->with('success', count($restored) . ' employee(s) restored: ' . implode(', ', $restored) . '.');
        }

        return $errors ? $back->withErrors($errors) : $back;
    }

    /** Employees whose latest Data Change Log line is a delete and who are not back yet. */
    private function deleted(): Collection
    {
        if (! Schema::hasTable('activity_logs')) {
            return collect();
        }
        $logs = DB::table('activity_logs as l')
            ->leftJoin('users as u', 'u.id', '=', 'l.user_id')
            ->where('l.event', 'delete')
            ->where('l.loggable_type', 'like', '%\\\\HrEmployee')
            ->whereNotIn('l.loggable_id', DB::table('hr_employees')->select('id'))
            ->orderByDesc('l.id')
            ->get(['l.id', 'l.loggable_id', 'l.data', 'l.created_at', 'u.name as user_name'])
            ->unique('loggable_id');

        $rows = $logs->map(function ($l) {
            $old = (array) (json_decode((string) $l->data, true)['old'] ?? []);

            return [
                'log_id' => (int) $l->id,
                'id' => (int) $l->loggable_id,
                'old' => $old,
                'code' => (string) ($old['employee_id'] ?? ''),
                'name' => (string) ($old['name'] ?? ''),
                'designation_id' => $old['designation_id'] ?? null,
                'department_id' => $old['department_id'] ?? null,
                'join_date' => $old['join_date'] ?? null,
                'deleted_at' => $l->created_at,
                'deleted_by' => $l->user_name,
            ];
        })->filter(fn ($r) => $r['old'])->values();

        $designations = Schema::hasTable('hr_designations') ? DB::table('hr_designations')->whereIn('id', $rows->pluck('designation_id')->filter())->pluck('name', 'id') : collect();
        $departments = Schema::hasTable('hr_departments') ? DB::table('hr_departments')->whereIn('id', $rows->pluck('department_id')->filter())->pluck('name', 'id') : collect();
        $attendance = Schema::hasTable('hr_attendances') ? DB::table('hr_attendances')->whereIn('employee_id', $rows->pluck('id'))->selectRaw('employee_id, COUNT(*) c')->groupBy('employee_id')->pluck('c', 'employee_id') : collect();

        return $rows->map(fn ($r) => $r + [
            'designation' => $designations[$r['designation_id']] ?? null,
            'department' => $departments[$r['department_id']] ?? null,
            'attendance' => (int) ($attendance[$r['id']] ?? 0),
        ]);
    }
}
