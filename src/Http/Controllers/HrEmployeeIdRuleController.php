<?php

namespace ME\Hr\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use ME\Hr\Models\HrEmployeeIdRule as R;
use ME\Hr\Services\EmployeeIdAuto;

/**
 * HR → Basic Info → Employee ID Rules: Classification(s) · Department · Designation(s) → number range(s),
 * and the "next ID" lookup the Employee form's Auto ID uses. Permission hr_employee_id_rule.
 */
class HrEmployeeIdRuleController extends Controller
{
    use AuthorizesRequests;

    private const PERM = 'hr_employee_id_rule';

    public function __construct(private readonly EmployeeIdAuto $auto)
    {
    }

    public function index(): View
    {
        $this->authorize(self::PERM . '.list');

        $rules = R::query()->with('department:id,name')->orderBy('sort')->orderBy('id')->get();
        $classes = DB::table('hr_classifications')->orderBy('name')->pluck('name', 'id');
        $departments = DB::table('hr_departments')->orderBy('name')->pluck('name', 'id');
        $designations = DB::table('hr_designations')->orderBy('name')->pluck('name', 'id');

        // Next ID of each rule (first range with room), for the list.
        $next = $rules->mapWithKeys(function (R $r) {
            foreach ($r->ranges ?? [] as $range) {
                if (($n = $this->auto->nextIn((int) $range['start'], (int) $range['end'])) !== null) {
                    return [$r->id => $n];
                }
            }

            return [$r->id => null];
        });

        return view('hr::employee-id-rules.index', compact('rules', 'classes', 'departments', 'designations', 'next'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize(self::PERM . '.add');
        $rule = R::create($this->data($request) + ['sort' => (int) R::query()->max('sort') + 1]);

        return redirect()->route('hr-center.employee-id-rules.index')->with('success', "Rule #{$rule->sort} added.");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $this->authorize(self::PERM . '.edit');
        $rule = R::query()->findOrFail($id);
        $rule->update($this->data($request, $rule->id));

        return redirect()->route('hr-center.employee-id-rules.index')->with('success', "Rule #{$rule->sort} saved.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->authorize(self::PERM . '.delete');
        $rule = R::query()->findOrFail($id);
        $rule->delete();

        return redirect()->route('hr-center.employee-id-rules.index')->with('success', "Rule #{$rule->sort} deleted.");
    }

    /** Employee form → Auto ID: {id, message} for the chosen classification / department / designation. */
    public function next(Request $request): JsonResponse
    {
        $int = fn (string $k) => $request->filled($k) ? (int) $request->input($k) : null;
        $res = $this->auto->next($int('classification_id'), $int('department_id'), $int('designation_id'));

        return response()->json(['id' => $res['id'], 'message' => $res['message']]);
    }

    private function data(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'classification_ids' => ['nullable', 'array'],
            'classification_ids.*' => ['integer', 'exists:hr_classifications,id'],
            'department_id' => ['nullable', 'integer', 'exists:hr_departments,id'],
            'designation_ids' => ['nullable', 'array'],
            'designation_ids.*' => ['integer', 'exists:hr_designations,id'],
            'ranges' => ['required', 'array', 'min:1'],
            'ranges.*.start' => ['nullable', 'integer', 'min:1'],
            'ranges.*.end' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        // Ranges: blank rows dropped; start ≤ end; no overlap inside the rule or with another rule.
        $ranges = collect($data['ranges'])->filter(fn ($r) => filled($r['start'] ?? null) || filled($r['end'] ?? null))
            ->map(fn ($r) => ['start' => (int) ($r['start'] ?? 0), 'end' => (int) ($r['end'] ?? 0)])->values()->all();
        if (! $ranges) {
            throw ValidationException::withMessages(['ranges' => 'Give at least one range (start – end).']);
        }
        foreach ($ranges as $r) {
            if ($r['start'] < 1 || $r['end'] < $r['start']) {
                throw ValidationException::withMessages(['ranges' => "Range {$r['start']}–{$r['end']}: the end must be at least the start."]);
            }
        }
        if ($errors = $this->auto->overlaps($ranges, $ignoreId)) {
            throw ValidationException::withMessages(['ranges' => implode(' ', $errors)]);
        }

        return [
            'classification_ids' => array_values(array_map('intval', $data['classification_ids'] ?? [])) ?: null,
            'department_id' => $data['department_id'] ?? null,
            'designation_ids' => array_values(array_map('intval', $data['designation_ids'] ?? [])) ?: null,
            'ranges' => $ranges,
            'is_active' => $request->boolean('is_active'),
            'remarks' => $data['remarks'] ?? null,
        ];
    }
}
