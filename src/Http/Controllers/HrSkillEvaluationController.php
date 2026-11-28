<?php

namespace ME\Hr\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use ME\Hr\Models\HrEmployee;
use ME\Hr\Models\HrSkillEvaluation as Evaluation;

/**
 * Operator Skill Evaluation: list, form (employee facts and operation SMV / machine filled in
 * from HR and the Operations Library), print (the client's Bengali paper form) and the grade scale.
 */
class HrSkillEvaluationController extends Controller
{
    use AuthorizesRequests;

    private const PERM = 'hr_skill_evaluation';

    public function index(Request $request): View
    {
        $this->authorize(self::PERM . '.list');

        $evaluations = Evaluation::query()->with('employee:id,employee_id,name')
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($q) => $q
                ->where('operator_name', 'like', '%' . $request->search . '%')->orWhere('employee_code', 'like', '%' . $request->search . '%')))
            ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->employee_id))
            ->when($request->filled('eval_type'), fn ($q) => $q->where('eval_type', $request->eval_type))
            ->when($request->filled('grade'), fn ($q) => $q->where('grade', $request->grade))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('eval_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('eval_date', '<=', $request->to))
            ->latest('eval_date')->latest('id')
            ->paginate(20)->appends($request->query());

        return view('hr::skill-evaluations.index', [
            'evaluations' => $evaluations,
            'request' => $request,
            'employees' => HrEmployee::naturalOrderById()->get(['id', 'employee_id', 'name']),
            'scale' => Evaluation::scale(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize(self::PERM . '.add');

        $evaluation = new Evaluation(['eval_date' => today(), 'eval_type' => 'new_hire', 'employee_id' => $request->integer('employee_id') ?: null]);

        return view('hr::skill-evaluations.form', $this->formData($evaluation));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize(self::PERM . '.add');
        $evaluation = Evaluation::create($this->validated($request));

        return redirect()->route('hr-center.skill-evaluations.index')
            ->with('success', 'Skill evaluation saved — grade ' . ($evaluation->grade ?? '—') . '.')
            ->with('printed_evaluation_id', $evaluation->id);
    }

    public function edit(int $id): View
    {
        $this->authorize(self::PERM . '.edit');

        return view('hr::skill-evaluations.form', $this->formData(Evaluation::findOrFail($id)));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $this->authorize(self::PERM . '.edit');
        $evaluation = Evaluation::findOrFail($id);
        $evaluation->update($this->validated($request));

        return redirect()->route('hr-center.skill-evaluations.index')->with('success', 'Skill evaluation updated — grade ' . ($evaluation->grade ?? '—') . '.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->authorize(self::PERM . '.delete');
        Evaluation::findOrFail($id)->delete();

        return redirect()->route('hr-center.skill-evaluations.index')->with('success', 'Skill evaluation deleted.');
    }

    public function print(int $id): View
    {
        $this->authorize(self::PERM . '.view');

        return view('hr::skill-evaluations.print', ['evaluation' => Evaluation::findOrFail($id), 'scale' => Evaluation::scale()]);
    }

    /** Grade scale: minimum total marks for each grade (A > B > C; D is whatever is left). */
    public function saveScale(Request $request): RedirectResponse
    {
        $this->authorize(self::PERM . '.edit');
        $grades = Evaluation::scale()->keys();
        $data = $request->validate(['scale' => ['required', 'array'], 'scale.*' => ['required', 'integer', 'min:0', 'max:100']]);
        $mins = collect($grades)->mapWithKeys(fn ($g) => [$g => (int) ($data['scale'][$g] ?? 0)]);
        // Each grade must need more marks than the one below it.
        $prev = null;
        foreach ($mins as $g => $min) {
            if ($prev !== null && $min >= $prev) {
                throw ValidationException::withMessages(['scale' => "Grade {$g} must need fewer marks than the grade above it."]);
            }
            $prev = $min;
        }
        foreach ($mins as $g => $min) {
            DB::table('hr_skill_grade_scales')->where('grade', $g)->update(['min_score' => $min, 'updated_at' => now()]);
        }

        return back()->with('success', 'Grade scale saved. It applies to evaluations saved from now on.');
    }

    // ── helpers ──────────────────────────────────────────────────────────────

    private function formData(Evaluation $evaluation): array
    {
        $employees = HrEmployee::query()->with(['department:id,name', 'section:id,name', 'floorLine:id,line_name'])
            ->naturalOrderById()->get(['id', 'employee_id', 'name', 'department_id', 'section_id', 'floor_line_id', 'join_date']);
        // Latest grade of each employee (other than this evaluation) = "previous grade".
        $lastGrades = Evaluation::query()->whereNotNull('employee_id')->whereNotNull('grade')
            ->when($evaluation->exists, fn ($q) => $q->where('id', '!=', $evaluation->id))
            ->orderBy('eval_date')->orderBy('id')->get(['employee_id', 'grade'])->pluck('grade', 'employee_id');

        return [
            'evaluation' => $evaluation,
            'employees' => $employees->map(fn ($e) => [
                'id' => $e->id, 'code' => $e->employee_id, 'name' => $e->name,
                'line' => collect([$e->section->name ?? $e->department->name ?? null, $e->floorLine->line_name ?? null])->filter()->implode(' / '),
                'service' => $e->serviceTimeText(),
                'prev' => $lastGrades[$e->id] ?? null,
            ]),
            'operations' => $this->operationLibrary(),
            'scale' => Evaluation::scale(),
        ];
    }

    /** Production → Operations Library (name, SMV, machine) when that module is installed. */
    private function operationLibrary()
    {
        if (! Schema::hasTable('msfl_operations')) {
            return collect();
        }

        return DB::table('msfl_operations as o')->leftJoin('msfl_machine_types as m', 'm.id', '=', 'o.machine_type_id')
            ->whereNull('o.deleted_at')->where('o.is_active', true)->orderBy('o.name')
            ->get(['o.id', 'o.code', 'o.name', 'o.default_smv as smv', 'm.name as machine']);
    }

    private function validated(Request $request): array
    {
        $rules = [
            'employee_id' => ['nullable', Rule::exists('hr_employees', 'id')],
            'operator_name' => ['required', 'string', 'max:150'],
            'employee_code' => ['nullable', 'string', 'max:50'],
            'dept_line' => ['nullable', 'string', 'max:150'],
            'eval_date' => ['required', 'date'],
            'eval_type' => ['required', Rule::in(array_keys(Evaluation::TYPES))],
            'experience' => ['nullable', 'string', 'max:100'],
            'product_type' => ['nullable', 'string', 'max:100'],
            'previous_grade' => ['nullable', 'string', 'max:5'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'operations' => ['nullable', 'array', 'max:' . Evaluation::OPERATION_ROWS],
            'operations.*.operation_id' => ['nullable', 'integer'],
            'operations.*.name' => ['nullable', 'string', 'max:150'],
            'operations.*.machine' => ['nullable', 'string', 'max:150'],
            'operations.*.smv' => ['nullable', 'numeric', 'min:0', 'max:99'],
            'operations.*.minutes' => ['nullable', 'numeric', 'min:1', 'max:600'],
            'operations.*.total' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'operations.*.good' => ['nullable', 'integer', 'min:0', 'max:100000', 'lte:operations.*.total'],
            'scores' => ['nullable', 'array'],
        ];
        foreach (Evaluation::CRITERIA as $k => [$label, $max]) {
            $rules["scores.$k"] = ['nullable', 'numeric', 'min:0', "max:$max"];
        }
        $names = ['operations.*.good' => 'good pieces', 'operations.*.minutes' => 'time (minutes)', 'operator_name' => 'operator name'];
        foreach (Evaluation::CRITERIA as $k => [$label]) {
            $names["scores.$k"] = $label;
        }
        $data = $request->validate($rules, ['operations.*.good.lte' => 'Good pieces can\'t be more than the total pieces.'], $names);

        // Operation rows: keep the filled ones, in order.
        $ops = collect($data['operations'] ?? [])->map(fn ($r) => [
            'operation_id' => ! empty($r['operation_id']) ? (int) $r['operation_id'] : null,
            'name' => trim((string) ($r['name'] ?? '')) ?: null,
            'machine' => trim((string) ($r['machine'] ?? '')) ?: null,
            'smv' => isset($r['smv']) && $r['smv'] !== '' ? (float) $r['smv'] : null,
            'minutes' => isset($r['minutes']) && $r['minutes'] !== '' ? (float) $r['minutes'] : null,
            'total' => isset($r['total']) && $r['total'] !== '' ? (int) $r['total'] : null,
            'good' => isset($r['good']) && $r['good'] !== '' ? (int) $r['good'] : null,
        ])->filter(fn ($r) => $r['name'] || $r['smv'] !== null || $r['total'] !== null || $r['good'] !== null)->values();
        $effs = $ops->map(fn ($r) => Evaluation::efficiency($r['smv'], $r['minutes'], $r['good']))->filter(fn ($e) => $e !== null);

        // Scores: only the known criteria; total and grade only once a mark is entered (as the sheet).
        $scores = collect(Evaluation::CRITERIA)->map(fn ($c, $k) => isset($data['scores'][$k]) && $data['scores'][$k] !== '' ? (float) $data['scores'][$k] : null);
        $any = $scores->filter(fn ($v) => $v !== null)->isNotEmpty();
        $total = $any ? (int) round($scores->sum()) : null;

        return [
            'employee_id' => $data['employee_id'] ?? null,
            'operator_name' => trim($data['operator_name']),
            'employee_code' => $data['employee_code'] ?? null,
            'dept_line' => $data['dept_line'] ?? null,
            'eval_date' => $data['eval_date'],
            'eval_type' => $data['eval_type'],
            'experience' => $data['experience'] ?? null,
            'product_type' => $data['product_type'] ?? null,
            'previous_grade' => $data['previous_grade'] ?? null,
            'remarks' => $data['remarks'] ?? null,
            'operations' => $ops->all(),
            'scores' => $scores->all(),
            'avg_efficiency' => $effs->isNotEmpty() ? round($effs->avg(), 2) : null,
            'total_score' => $total,
            'grade' => Evaluation::gradeFor($total),
        ];
    }
}
