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
use ME\Hr\Models\HrSection;
use ME\Hr\Models\HrWorkerSkillTest as Test;

/**
 * Interview → Worker Skill Test Report: list (search by name, contact, date, department),
 * form (Save Draft / Submit), print in the paper layout. Approval steps come later.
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

    public function edit(int $id): View|RedirectResponse
    {
        $this->authorize(self::PERM . '.edit');

        return view('hr::worker-skill-tests.form', $this->formData(Test::findOrFail($id)));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $this->authorize(self::PERM . '.edit');
        $test = Test::findOrFail($id);
        $test->update($this->validated($request, $test));

        return $this->afterSave($test);
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->authorize(self::PERM . '.delete');
        $test = Test::findOrFail($id);
        abort_unless($test->isDraft(), 403, 'Only a draft can be deleted.');
        $test->delete();

        return redirect()->route('hr-center.worker-skill-tests.index')->with('success', "Skill test {$test->report_no} deleted.");
    }

    public function print(int $id): View
    {
        $this->authorize(self::PERM . '.view');

        return view('hr::worker-skill-tests.print', ['test' => Test::with(['department:id,name', 'section:id,name'])->findOrFail($id)]);
    }

    // ── helpers ──────────────────────────────────────────────────────────────

    private function afterSave(Test $test): RedirectResponse
    {
        $msg = $test->isDraft()
            ? "Skill test {$test->report_no} saved as draft."
            : "Skill test {$test->report_no} submitted.";

        return redirect()->route('hr-center.worker-skill-tests.index')->with('success', $msg);
    }

    private function departments(): Collection
    {
        return HrDepartment::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']);
    }

    private function formData(Test $test): array
    {
        return [
            'test' => $test,
            'departments' => $this->departments(),
            'sections' => HrSection::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'department_id']),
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
        if ($submit && $rows->isEmpty()) {
            throw ValidationException::withMessages(['processes' => 'Add at least one process row before submitting (Save Draft keeps it without).']);
        }
        $out = [
            'applicant_name' => trim($data['applicant_name']),
            'contact_number' => $data['contact_number'] ?? null,
            'present_address' => $data['present_address'] ?? null,
            'present_factory' => $data['present_factory'] ?? null,
            'job_experience' => $data['job_experience'] ?? null,
            'department_id' => $data['department_id'] ?? null,
            'section_id' => $data['section_id'] ?? null,
            'interview_date' => $data['interview_date'],
            'joining_date' => $data['joining_date'] ?? null,
            'overall_grade' => $data['overall_grade'] ?? null,
            'salary' => $data['salary'] ?? null,
            'processes' => $rows->all(),
        ];

        // Save Draft keeps a submitted report submitted; Submit marks it submitted (once).
        if ($submit && (! $test || $test->isDraft())) {
            $out += ['status' => 'submitted', 'submitted_at' => now(), 'submitted_by' => $request->user()?->id];
        } elseif (! $test) {
            $out['status'] = 'draft';
        }

        return $out;
    }
}
