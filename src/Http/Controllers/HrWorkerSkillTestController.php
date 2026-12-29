<?php

namespace ME\Hr\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use ME\Hr\Models\HrDepartment;
use ME\Hr\Models\HrDesignation;
use ME\Hr\Models\HrEmployeeSalaryInfo;
use ME\Hr\Models\HrSection;
use ME\Hr\Models\HrWorkerSkillTest as Test;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Interview → Worker Skill Test Report: list (search by name, contact, date, department),
 * form (Save Draft / Submit), view with the approval steps (Approve / Reject),
 * print / PDF in the paper layout. The General Manager's approval locks the report
 * and makes the employee (Employee page rules: manpower check, designation salary).
 */
class HrWorkerSkillTestController extends Controller
{
    use AuthorizesRequests;

    private const PERM = 'hr_worker_skill_test';

    public function index(Request $request): View
    {
        $this->authorize(self::PERM . '.list');

        $tests = Test::query()->with(['department:id,name', 'section:id,name'])
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($q) => $q
                ->where('applicant_name', 'like', '%' . $request->search . '%')
                ->orWhere('contact_number', 'like', '%' . $request->search . '%')
                ->orWhere('report_no', 'like', '%' . $request->search . '%')))
            ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', $request->department_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('interview_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('interview_date', '<=', $request->to))
            ->latest('interview_date')->latest('id')
            ->paginate(20)->appends($request->query());

        return view('hr::worker-skill-tests.index', [
            'tests' => $tests,
            'request' => $request,
            'departments' => $this->departments(),
        ]);
    }

    public function create(): View
    {
        $this->authorize(self::PERM . '.add');

        return view('hr::worker-skill-tests.form', $this->formData(new Test(['interview_date' => today()])));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize(self::PERM . '.add');
        $data = $this->validated($request);

        $test = DB::transaction(function () use ($data) {
            $data['report_no'] = Test::nextReportNo();

            return Test::create($data);
        });

        return $this->afterSave($test);
    }

    public function show(int $id): View
    {
        $this->authorize(self::PERM . '.view');
        $test = Test::with(['department:id,name', 'section:id,name', 'designation:id,name', 'employee:id,employee_id,name', 'rejecter:id,name'])->findOrFail($id);
        $step = $test->currentStep();
        $classifications = $step === 'gm' ? DB::table('hr_classifications')->orderBy('name')->get(['id', 'name']) : collect();
        $workerClass = $classifications->first(fn ($c) => strcasecmp(trim($c->name), 'Worker') === 0)?->id;
        // Employee ID: the Employee ID Rules first (Worker · the test's department · designation), else the old guess.
        $suggestedId = null;
        if ($step === 'gm') {
            $suggestedId = app(\ME\Hr\Services\EmployeeIdAuto::class)->next($workerClass, $test->department_id, $test->designation_id)['id']
                ?? Test::suggestEmployeeId($test->department_id);
        }

        return view('hr::worker-skill-tests.show', [
            'test' => $test,
            'step' => $step,
            'canAct' => $step && auth()->user()?->can(self::PERM . '.approve_' . $step),
            'suggestedId' => $suggestedId,
            'designations' => $step === 'gm' ? $this->designations() : collect(),
            'classifications' => $classifications,
            'workerClass' => $workerClass,
        ]);
    }

    public function edit(int $id): View|RedirectResponse
    {
        $this->authorize(self::PERM . '.edit');
        $test = Test::findOrFail($id);
        if (! $test->isEditable()) {
            return redirect()->route('hr-center.worker-skill-tests.show', $id)->with('error', 'This report is in approval or approved — it can no longer be edited.');
        }

        return view('hr::worker-skill-tests.form', $this->formData($test));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $this->authorize(self::PERM . '.edit');
        $test = Test::findOrFail($id);
        abort_unless($test->isEditable(), 403, 'This report is in approval or approved — it can no longer be edited.');
        $test->update($this->validated($request, $test));

        return $this->afterSave($test);
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->authorize(self::PERM . '.delete');
        $test = Test::findOrFail($id);
        abort_unless($test->isEditable(), 403, 'Only a draft or rejected report can be deleted.');
        $test->delete();

        return redirect()->route('hr-center.worker-skill-tests.index')->with('success', "Skill test {$test->report_no} deleted.");
    }

    /** Approve the step that is waiting now. The General Manager's approval makes the employee. */
    public function approve(Request $request, int $id): RedirectResponse
    {
        $test = Test::findOrFail($id);
        $step = $test->currentStep();
        abort_unless($step, 403, 'This report is not waiting for approval.');
        $this->authorize(self::PERM . '.approve_' . $step);
        [$label, , $next] = Test::STEPS[$step];

        if ($step !== 'gm') {
            $test->update([$step . '_by' => $request->user()->id, $step . '_at' => now(), 'status' => $next]);

            return redirect()->route('hr-center.worker-skill-tests.show', $id)->with('success', "{$test->report_no}: approved by {$label}.");
        }

        $request->merge(['department_id' => $test->department_id]);
        app(HrEmployeeController::class)->takeNextIdIfTaken($request);
        $data = $request->validate([
            'employee_id' => ['required', 'string', 'max:100', Rule::unique('hr_employees', 'employee_id')],
            'joining_date' => ['required', 'date'],
            'designation_id' => ['required', Rule::exists('hr_designations', 'id')],
            'employee_type' => ['nullable', Rule::exists('hr_classifications', 'id')],
        ], ['employee_id.unique' => 'This Employee ID is already used — pick another.'], ['employee_id' => 'Employee ID', 'designation_id' => 'designation']);

        try {
            $employee = DB::transaction(function () use ($test, $data, $request) {
                $employee = app(HrEmployeeController::class)->createEmployee([
                    'name' => $test->applicant_name,
                    'employee_id' => $data['employee_id'],
                    'joining_date' => $data['joining_date'],
                    'employee_type' => isset($data['employee_type']) ? (int) $data['employee_type'] : null,
                    'department_id' => $test->department_id,
                    'section_id' => $test->section_id,
                    'designation_id' => (int) $data['designation_id'],
                    'mobile' => $test->contact_number,
                    'status' => 'active',
                ]);
                // The salary agreed in the test (designation salary stays when none was given).
                if ($test->salary !== null) {
                    $info = $employee->salaryInfo()->first() ?: new HrEmployeeSalaryInfo(['employee_id' => $employee->id]);
                    $info->employee_id = $employee->id;
                    $info->gross_salary = $test->salary;
                    $info->save();
                }
                $test->update([
                    'gm_by' => $request->user()->id, 'gm_at' => now(), 'status' => 'approved',
                    'designation_id' => (int) $data['designation_id'], 'joining_date' => $data['joining_date'],
                    'hr_employee_id' => $employee->id, 'employee_code' => $employee->employee_id,
                ]);

                return $employee;
            });
        } catch (HttpException $e) {   // e.g. the designation's approved manpower is full
            throw ValidationException::withMessages(['designation_id' => $e->getMessage()]);
        }

        return redirect()->route('hr-center.worker-skill-tests.show', $id)
            ->with('success', "{$test->report_no}: final approval done — employee {$employee->employee_id} ({$employee->name}) added.");
    }

    /** Reject at the waiting step: back to the report for a fix and a new Submit. */
    public function reject(Request $request, int $id): RedirectResponse
    {
        $test = Test::findOrFail($id);
        $step = $test->currentStep();
        abort_unless($step, 403, 'This report is not waiting for approval.');
        $this->authorize(self::PERM . '.approve_' . $step);
        $data = $request->validate(['reject_reason' => ['required', 'string', 'max:500']], [], ['reject_reason' => 'reason']);

        $test->update([
            'status' => 'rejected', 'rejected_step' => $step, 'rejected_by' => $request->user()->id,
            'rejected_at' => now(), 'reject_reason' => $data['reject_reason'],
        ]);

        return redirect()->route('hr-center.worker-skill-tests.show', $id)->with('success', "{$test->report_no}: rejected by " . Test::STEPS[$step][0] . '.');
    }

    public function print(Request $request, int $id): View
    {
        $this->authorize(self::PERM . '.view');

        return view('hr::worker-skill-tests.print', [
            'test' => Test::with(['department:id,name', 'section:id,name'])->findOrFail($id),
            'autoPrint' => $request->boolean('pdf'),
        ]);
    }

    // ── helpers ──────────────────────────────────────────────────────────────

    private function afterSave(Test $test): RedirectResponse
    {
        $msg = $test->status === 'submitted'
            ? "Skill test {$test->report_no} submitted — waiting for I.E & Planning."
            : "Skill test {$test->report_no} saved as draft.";

        return redirect()->route('hr-center.worker-skill-tests.show', $test->id)->with('success', $msg);
    }

    private function departments(): Collection
    {
        return HrDepartment::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']);
    }

    private function designations(): Collection
    {
        return HrDesignation::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'department_id']);
    }

    private function formData(Test $test): array
    {
        return [
            'test' => $test,
            'departments' => $this->departments(),
            'sections' => HrSection::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'department_id']),
            'designations' => $this->designations(),
            'processList' => $this->lookup('msfl_prod_processes'),
            'machineList' => $this->lookup('msfl_machine_types', true),
        ];
    }

    /** Names from Production (Operator Production processes / Machine Types) when that module is installed. */
    private function lookup(string $table, bool $activeOnly = false): Collection
    {
        if (! Schema::hasTable($table)) {
            return collect();
        }
        $q = DB::table($table)->orderBy('name');
        if (Schema::hasColumn($table, 'deleted_at')) {
            $q->whereNull('deleted_at');
        }
        if ($activeOnly && Schema::hasColumn($table, 'is_active')) {
            $q->where('is_active', true);
        }

        return $q->get(['id', 'name']);
    }

    private function validated(Request $request, ?Test $test = null): array
    {
        $num = ['nullable', 'numeric', 'min:0', 'max:99999'];
        $data = $request->validate([
            'action' => ['required', Rule::in(['draft', 'submit'])],
            'applicant_name' => ['required', 'string', 'max:150'],
            'contact_number' => ['nullable', 'string', 'max:30'],
            'present_address' => ['nullable', 'string', 'max:500'],
            'present_factory' => ['nullable', 'string', 'max:150'],
            'job_experience' => ['nullable', 'string', 'max:100'],
            'department_id' => ['nullable', Rule::exists('hr_departments', 'id')],
            'section_id' => ['nullable', Rule::exists('hr_sections', 'id')],
            'designation_id' => ['nullable', Rule::exists('hr_designations', 'id')],
            'interview_date' => ['required', 'date'],
            'joining_date' => ['nullable', 'date'],
            'overall_grade' => ['nullable', 'string', 'max:20'],
            'salary' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'processes' => ['nullable', 'array', 'max:50'],
            'processes.*.process' => ['nullable', 'string', 'max:150'],
            'processes.*.machine' => ['nullable', 'string', 'max:150'],
            'processes.*.production_qty' => $num,
            'processes.*.cycles' => ['nullable', 'array', 'max:' . Test::CYCLES],
            'processes.*.cycles.*' => $num,
            'processes.*.avg_time' => $num,
            'processes.*.capacity' => $num,
            'processes.*.std_target' => $num,
            'processes.*.remarks' => ['nullable', 'string', 'max:255'],
        ], [], [
            'applicant_name' => 'applicant name',
            'processes.*.cycles.*' => 'cycle time',
            'processes.*.std_target' => 'std target',
        ]);

        $val = fn ($v) => $v === null || $v === '' ? null : (float) $v;

        // Process rows: keep the filled ones, in order; Efficiency % worked out here.
        $rows = collect($data['processes'] ?? [])->map(function ($r) use ($val) {
            $cycles = collect(range(0, Test::CYCLES - 1))->map(fn ($i) => $val($r['cycles'][$i] ?? null))->all();
            $capacity = $val($r['capacity'] ?? null);
            $std = $val($r['std_target'] ?? null);

            return [
                'process' => trim((string) ($r['process'] ?? '')) ?: null,
                'machine' => trim((string) ($r['machine'] ?? '')) ?: null,
                'production_qty' => $val($r['production_qty'] ?? null),
                'cycles' => $cycles,
                'avg_time' => $val($r['avg_time'] ?? null),
                'capacity' => $capacity,
                'std_target' => $std,
                'efficiency' => Test::efficiency($capacity, $std),
                'remarks' => trim((string) ($r['remarks'] ?? '')) ?: null,
            ];
        })->filter(fn ($r) => $r['process'] || $r['machine'] || $r['production_qty'] !== null || $r['capacity'] !== null
            || $r['std_target'] !== null || collect($r['cycles'])->filter(fn ($c) => $c !== null)->isNotEmpty())->values();

        $submit = $data['action'] === 'submit';
        if ($submit) {
            $missing = [];
            if ($rows->isEmpty()) {
                $missing['processes'] = 'Add at least one process row before submitting (Save Draft keeps it without).';
            }
            if (empty($data['department_id'])) {
                $missing['department_id'] = 'Pick the department before submitting — the employee is added there after approval.';
            }
            if ($missing) {
                throw ValidationException::withMessages($missing);
            }
        }

        $out = [
            'applicant_name' => trim($data['applicant_name']),
            'contact_number' => $data['contact_number'] ?? null,
            'present_address' => $data['present_address'] ?? null,
            'present_factory' => $data['present_factory'] ?? null,
            'job_experience' => $data['job_experience'] ?? null,
            'department_id' => $data['department_id'] ?? null,
            'section_id' => $data['section_id'] ?? null,
            'designation_id' => $data['designation_id'] ?? null,
            'interview_date' => $data['interview_date'],
            'joining_date' => $data['joining_date'] ?? null,
            'overall_grade' => $data['overall_grade'] ?? null,
            'salary' => $data['salary'] ?? null,
            'processes' => $rows->all(),
        ];

        if ($submit) {
            // A (re)submit starts the approval again from I.E & Planning.
            $out += ['status' => 'submitted', 'submitted_at' => now(), 'submitted_by' => $request->user()?->id,
                'rejected_step' => null, 'rejected_by' => null, 'rejected_at' => null, 'reject_reason' => null];
            foreach (array_keys(Test::STEPS) as $step) {
                $out[$step . '_by'] = null;
                $out[$step . '_at'] = null;
            }
        } elseif (! $test) {
            $out['status'] = 'draft';
        }

        return $out;
    }
}
