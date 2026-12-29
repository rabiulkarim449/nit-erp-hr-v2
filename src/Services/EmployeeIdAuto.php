<?php

namespace ME\Hr\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ME\Hr\Models\HrEmployeeIdRule;

/**
 * Auto Employee ID: the rule matching Classification · Department · Designation (the narrowest one wins),
 * then the number after the highest one used in its range — next range once a range is full.
 * "Used" = every employee's ID plus the IDs of deleted employees (from the Data Change Log), so an old
 * ID is never handed out again.
 */
class EmployeeIdAuto
{
    /** @return array{id: ?string, rule: ?HrEmployeeIdRule, message: string} */
    public function next(?int $classificationId, ?int $departmentId, ?int $designationId, array $skip = []): array
    {
        $rule = $this->rule($classificationId, $departmentId, $designationId);
        if (! $rule) {
            return ['id' => null, 'rule' => null, 'message' => 'No Employee ID rule for this classification / department / designation — type the ID.'];
        }

        foreach ($rule->ranges ?? [] as $range) {
            $id = $this->nextIn((int) $range['start'], (int) $range['end'], $skip);
            if ($id !== null) {
                return ['id' => (string) $id, 'rule' => $rule, 'message' => 'Next free ID in ' . $range['start'] . '–' . $range['end'] . '.'];
            }
        }

        return ['id' => null, 'rule' => $rule, 'message' => 'The range ' . $rule->rangesText() . ' is full — add a new range in HR → Basic Info → Employee ID Rules.'];
    }

    public function rule(?int $classificationId, ?int $departmentId, ?int $designationId): ?HrEmployeeIdRule
    {
        return HrEmployeeIdRule::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->get()
            ->filter(fn (HrEmployeeIdRule $r) => $r->matches($classificationId, $departmentId, $designationId))
            ->sortByDesc(fn (HrEmployeeIdRule $r) => $r->specificity())   // stable: equal ones keep their sort order
            ->first();
    }

    /** The number after the highest used one in [start, end]; null when the range is full. */
    public function nextIn(int $start, int $end, array $skip = []): ?int
    {
        $used = $this->usedIn($start, $end)->merge(collect($skip)->map(fn ($v) => (int) $v)->filter(fn ($n) => $n >= $start && $n <= $end));
        $next = $used->isEmpty() ? $start : $used->max() + 1;

        return $next <= $end ? $next : null;
    }

    /** Numeric IDs in [start, end]: employees, plus deleted employees. */
    public function usedIn(int $start, int $end): Collection
    {
        $live = DB::table('hr_employees')->whereRaw("employee_id REGEXP '^[0-9]+$'")
            ->whereRaw('CAST(employee_id AS UNSIGNED) BETWEEN ? AND ?', [$start, $end])
            ->pluck('employee_id')->map(fn ($v) => (int) $v);

        return $live->merge($this->deletedIds()->filter(fn ($n) => $n >= $start && $n <= $end))->unique()->values();
    }

    /** Numeric IDs of deleted employees (kept in the Data Change Log). */
    private function deletedIds(): Collection
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        if (! Schema::hasTable('activity_logs')) {
            return $cache = collect();
        }

        return $cache = DB::table('activity_logs')->where('event', 'delete')->where('loggable_type', 'like', '%\\\\HrEmployee')
            ->pluck('data')
            ->map(fn ($d) => (string) (json_decode((string) $d, true)['old']['employee_id'] ?? ''))
            ->filter(fn ($v) => preg_match('/^[0-9]+$/', $v))
            ->map(fn ($v) => (int) $v)->unique()->values();
    }

    /** Ranges that overlap another active rule's ranges: "4000–4999 overlaps 4500–5500 (rule #6)". */
    public function overlaps(array $ranges, ?int $ignoreRuleId = null): array
    {
        $errors = [];
        foreach ($ranges as $i => $a) {
            foreach ($ranges as $j => $b) {
                if ($j > $i && $a['start'] <= $b['end'] && $b['start'] <= $a['end']) {
                    $errors[] = "{$a['start']}–{$a['end']} overlaps {$b['start']}–{$b['end']} in this rule.";
                }
            }
        }
        $others = HrEmployeeIdRule::query()->when($ignoreRuleId, fn ($q) => $q->whereKeyNot($ignoreRuleId))->get();
        foreach ($ranges as $a) {
            foreach ($others as $rule) {
                foreach ($rule->ranges ?? [] as $b) {
                    if ($a['start'] <= $b['end'] && $b['start'] <= $a['end']) {
                        $errors[] = "{$a['start']}–{$a['end']} overlaps {$b['start']}–{$b['end']} of rule #{$rule->sort}.";
                    }
                }
            }
        }

        return $errors;
    }
}
