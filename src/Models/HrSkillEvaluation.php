<?php

namespace ME\Hr\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Operator Skill Evaluation — the client's "অপারেটরের দক্ষতা মূল্যায়ন ফরম".
 *   Practical test: per operation, defective = total − good; efficiency % = SMV × good ÷ minutes × 100.
 *   Score: nine criteria (100 marks); grade from the editable scale (hr_skill_grade_scales).
 */
class HrSkillEvaluation extends BaseHrModel
{
    protected $table = 'hr_skill_evaluations';

    public const TYPES = ['new_hire' => 'নতুন নিয়োগ', 're_eval' => 'পুনর্মূল্যায়ন'];

    /** key => [label, max marks] — as on the paper form. */
    public const CRITERIA = [
        'machine' => ['মেশিন পরিচালনার দক্ষতা', 10],
        'knowledge' => ['অপারেশন সম্পর্কে জ্ঞান', 10],
        'quality' => ['সেলাইয়ের গুণগত মান', 25],
        'measurement' => ['মাপ ও সীম অ্যালাউন্স বজায় রাখা', 10],
        'speed' => ['উৎপাদনের গতি ও লক্ষ্য অর্জন', 20],
        'consistency' => ['কাজের ধারাবাহিকতা', 10],
        'safety' => ['নিরাপত্তা ও নিডেল কন্ট্রোল', 5],
        'discipline' => ['শৃঙ্খলা ও কাজের মনোভাব', 5],
        'defect' => ['ত্রুটি শনাক্ত ও সংশোধনের সক্ষমতা', 5],
    ];

    /** Operation rows on the form. */
    public const OPERATION_ROWS = 4;

    protected $fillable = [
        'employee_id', 'operator_name', 'employee_code', 'dept_line', 'eval_date', 'eval_type', 'experience', 'product_type',
        'previous_grade', 'operations', 'scores', 'avg_efficiency', 'total_score', 'grade', 'remarks', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'eval_date' => 'date',
        'operations' => 'array',
        'scores' => 'array',
        'avg_efficiency' => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrEmployee::class, 'employee_id');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->eval_type] ?? (string) $this->eval_type;
    }

    /** SMV × good ÷ minutes × 100, or null when it can't be worked out. */
    public static function efficiency($smv, $minutes, $good): ?float
    {
        return is_numeric($smv) && is_numeric($minutes) && (float) $minutes > 0 && is_numeric($good)
            ? round((float) $smv * (float) $good / (float) $minutes * 100, 2) : null;
    }

    /** grade => min score, highest first. */
    public static function scale(): Collection
    {
        return DB::table('hr_skill_grade_scales')->orderByDesc('min_score')->pluck('min_score', 'grade')->map(fn ($v) => (int) $v);
    }

    public static function gradeFor(?int $total, ?Collection $scale = null): ?string
    {
        if ($total === null) {
            return null;
        }
        foreach ($scale ?? self::scale() as $grade => $min) {
            if ($total >= $min) {
                return $grade;
            }
        }

        return null;
    }

    /** The operation rows with defective / efficiency worked out. */
    public function operationRows(): array
    {
        return collect($this->operations ?? [])->map(fn ($r) => $r + [
            'defective' => is_numeric($r['total'] ?? null) && is_numeric($r['good'] ?? null) ? (int) $r['total'] - (int) $r['good'] : null,
            'efficiency' => self::efficiency($r['smv'] ?? null, $r['minutes'] ?? null, $r['good'] ?? null),
        ])->all();
    }
}
