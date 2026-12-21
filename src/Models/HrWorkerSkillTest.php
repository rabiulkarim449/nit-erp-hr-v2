<?php

namespace ME\Hr\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Interview → Worker Skill Test Report (the client's paper "Skill Test Report").
 *   Per process row: five cycle-time readings (seconds), Avg Time and Capacity typed by hand,
 *   Efficiency % = Capacity ÷ Std Target × 100. One Overall Grade and Salary per report.
 *   Report No. WST-<year>-0001.
 *   Approval: I.E & Planning → Line Chief → Production Manager → General Manager; each step's
 *   name and time are kept. The last approval locks the report and makes the employee.
 *   A reject (any step) sends it back to be fixed and submitted again.
 */
class HrWorkerSkillTest extends BaseHrModel
{
    protected $table = 'hr_worker_skill_tests';

    /** Approval steps in order: key => [label, status it waits on, status after approval]. */
    public const STEPS = [
        'ie' => ['I.E & Planning', 'submitted', 'ie_approved'],
        'lc' => ['Line Chief', 'ie_approved', 'lc_approved'],
        'pm' => ['Production Manager', 'lc_approved', 'pm_approved'],
        'gm' => ['General Manager', 'pm_approved', 'approved'],
    ];

    public const STATUSES = [
        'draft' => 'Draft',
        'submitted' => 'Waiting I.E & Planning',
        'ie_approved' => 'Waiting Line Chief',
        'lc_approved' => 'Waiting Production Manager',
        'pm_approved' => 'Waiting General Manager',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ];

    /** Cycle-time readings per process row. */
    public const CYCLES = 5;

    /** Process rows printed (blank rows fill up to this, like the paper form). */
    public const PRINT_ROWS = 10;

    protected $casts = [
        'interview_date' => 'date',
        'joining_date' => 'date',
        'processes' => 'array',
        'salary' => 'decimal:2',
        'submitted_at' => 'datetime',
        'ie_at' => 'datetime',
        'lc_at' => 'datetime',
        'pm_at' => 'datetime',
        'gm_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrDepartment::class, 'department_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(HrSection::class, 'section_id');
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(HrDesignation::class, 'designation_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrEmployee::class, 'hr_employee_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'submitted_by');
    }

    public function rejecter(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'rejected_by');
    }

    /** Draft or rejected: the report can be edited and (re)submitted. */
    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'rejected'], true);
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    /** The step waiting for approval now ('ie', 'lc', 'pm', 'gm') or null. */
    public function currentStep(): ?string
    {
        foreach (self::STEPS as $key => [, $waits]) {
            if ($this->status === $waits) {
                return $key;
            }
        }

        return null;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'badge-secondary',
            'approved' => 'badge-success',
            'rejected' => 'badge-danger',
            default => 'badge-warning',
        };
    }

    /** "Production / Sewing A" */
    public function getDeptSectionAttribute(): string
    {
        return collect([$this->department->name ?? null, $this->section->name ?? null])->filter()->implode(' / ');
    }

    /** Who approved each step and when: key => ['label', 'name', 'at'] (name / at null until done). */
    public function approvalTrail(): array
    {
        $ids = collect(array_keys(self::STEPS))->map(fn ($k) => $this->{$k . '_by'})->filter()->unique();
        $names = $ids->isEmpty() ? collect() : \App\Models\User::query()->whereIn('id', $ids)->pluck('name', 'id');

        return collect(self::STEPS)->map(fn ($s, $k) => [
            'label' => $s[0],
            'name' => $this->{$k . '_by'} ? ($names[$this->{$k . '_by'}] ?? '—') : null,
            'at' => $this->{$k . '_at'},
        ])->all();
    }

    /** Efficiency % = Capacity ÷ Std Target × 100 (null until both are known). */
    public static function efficiency(?float $capacity, ?float $stdTarget): ?float
    {
        return $capacity !== null && $stdTarget ? round($capacity / $stdTarget * 100, 2) : null;
    }

    /** Next report number for the year: WST-2026-0001, WST-2026-0002, ... */
    public static function nextReportNo(?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        $prefix = "WST-{$year}-";
        $last = static::query()->where('report_no', 'like', $prefix . '%')->orderByDesc('report_no')->value('report_no');
        $n = $last ? (int) substr($last, strlen($prefix)) + 1 : 1;

        return $prefix . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Suggested Employee ID for a new worker of a department: the department's highest numeric ID + 1
     * (the whole factory's when the department has none yet), skipping IDs already taken.
     */
    public static function suggestEmployeeId(?int $departmentId): ?string
    {
        $numeric = fn ($q) => $q->whereRaw("employee_id REGEXP '^[0-9]+$'")->orderByRaw('CAST(employee_id AS UNSIGNED) DESC')->value('employee_id');
        $last = $departmentId ? $numeric(HrEmployee::query()->where('department_id', $departmentId)) : null;
        $last ??= $numeric(HrEmployee::query());
        if ($last === null) {
            return null;
        }
        $next = (int) $last + 1;
        while (HrEmployee::query()->where('employee_id', (string) $next)->exists()) {
            $next++;
        }

        return (string) $next;
    }
}
