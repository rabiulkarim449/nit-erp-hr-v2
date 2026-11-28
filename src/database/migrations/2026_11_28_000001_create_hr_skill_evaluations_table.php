<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Operator Skill Evaluation (অপারেটরের দক্ষতা মূল্যায়ন ফরম): one row per practical test.
 * Name / ID / department-line are kept as they were on the test day (a new-hire candidate has
 * no employee row yet). The grade scale (A / B / C / D minimum marks) is editable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_skill_evaluations', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('employee_id')->nullable();
            $table->string('operator_name', 150);
            $table->string('employee_code', 50)->nullable();
            $table->string('dept_line', 150)->nullable();
            $table->date('eval_date');
            $table->string('eval_type', 20)->default('new_hire');
            $table->string('experience', 100)->nullable();
            $table->string('product_type', 100)->nullable();
            $table->string('previous_grade', 5)->nullable();
            $table->json('operations')->nullable();   // [{operation_id, name, machine, smv, minutes, total, good}]
            $table->json('scores')->nullable();       // {criterion key: marks}
            $table->decimal('avg_efficiency', 6, 2)->nullable();
            $table->unsignedSmallInteger('total_score')->nullable();
            $table->string('grade', 5)->nullable();
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->foreign('employee_id')->references('id')->on('hr_employees')->nullOnDelete();
            $table->index(['employee_id', 'eval_date']);
        });

        Schema::create('hr_skill_grade_scales', function (Blueprint $table) {
            $table->increments('id');
            $table->string('grade', 5)->unique();
            $table->unsignedSmallInteger('min_score');
            $table->timestamps();
        });

        $now = now();
        DB::table('hr_skill_grade_scales')->insert(collect(['A' => 90, 'B' => 80, 'C' => 70, 'D' => 0])
            ->map(fn ($min, $grade) => ['grade' => $grade, 'min_score' => $min, 'created_at' => $now, 'updated_at' => $now])->values()->all());
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_skill_grade_scales');
        Schema::dropIfExists('hr_skill_evaluations');
    }
};
