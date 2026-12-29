<?php

namespace ME\Hr\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One Employee ID rule: Classification(s) · Department · Designation(s) → number range(s).
 * Empty classifications / department / designations = all. Ranges are used in order (the next one once one is full).
 */
class HrEmployeeIdRule extends BaseHrModel
{
    protected $table = 'hr_employee_id_rules';

    protected $casts = [
        'classification_ids' => 'array',
        'designation_ids' => 'array',
        'ranges' => 'array',
        'is_active' => 'boolean',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrDepartment::class, 'department_id');
    }

    /** How narrow the rule is — the narrowest matching rule wins (designation > department > classification). */
    public function specificity(): int
    {
        return ($this->designation_ids ? 4 : 0) + ($this->department_id ? 2 : 0) + ($this->classification_ids ? 1 : 0);
    }

    public function matches(?int $classificationId, ?int $departmentId, ?int $designationId): bool
    {
        if ($this->classification_ids && ! in_array($classificationId, array_map('intval', $this->classification_ids), true)) {
            return false;
        }
        if ($this->department_id && (int) $this->department_id !== $departmentId) {
            return false;
        }
        if ($this->designation_ids && ! in_array($designationId, array_map('intval', $this->designation_ids), true)) {
            return false;
        }

        return true;
    }

    /** "4000–4999, 14000–14999" */
    public function rangesText(): string
    {
        return collect($this->ranges ?? [])->map(fn ($r) => $r['start'] . '–' . $r['end'])->implode(', ');
    }
}
