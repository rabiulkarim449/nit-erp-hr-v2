<?php

namespace ME\Hr\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Interview → Worker Skill Test Report (the client's paper "Skill Test Report").
 *   Per process row: five cycle-time readings (seconds), Avg Time and Capacity typed by hand,
 *   Efficiency % = Capacity ÷ Std Target × 100.
 *   One Overall Grade and Salary per report. Report No. WST-<year>-0001.
 */
class HrWorkerSkillTest extends BaseHrModel
{
    protected $table = 'hr_worker_skill_tests';

    public const STATUSES = ['draft' => 'Draft', 'submitted' => 'Submitted'];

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
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrDepartment::class, 'department_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(HrSection::class, 'section_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'submitted_by');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    /** "Production / Sewing A" */
    public function getDeptSectionAttribute(): string
    {
        return collect([$this->department->name ?? null, $this->section->name ?? null])->filter()->implode(' / ');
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
}
