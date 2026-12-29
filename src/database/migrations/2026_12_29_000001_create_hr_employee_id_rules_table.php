<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Employee ID Rules (HR → Basic Info → Employee ID Rules): which Classification · Department · Designation
 * gets its Employee ID from which number range. The Employee form's Auto ID picks the next free number.
 * Filled with the factory's 12 rules; a name not found here is left inactive with a note to check it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hr_employee_id_rules')) {
            Schema::create('hr_employee_id_rules', function (Blueprint $table) {
                $table->increments('id');
                $table->json('classification_ids')->nullable();   // null = all classifications
                $table->unsignedInteger('department_id')->nullable(); // null = all departments
                $table->json('designation_ids')->nullable();      // null = all designations
                $table->json('ranges');                           // [{"start":4000,"end":4999}, ...] used in order
                $table->unsignedSmallInteger('sort')->default(0);
                $table->boolean('is_active')->default(true);
                $table->string('remarks', 255)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (DB::table('hr_employee_id_rules')->exists()) {
            return;
        }

        $norm = fn (?string $s) => preg_replace('/[^a-z0-9]/', '', str_replace(['jr.', 'jr ', 'asst.', 'asst '], ['junior', 'junior ', 'assistant', 'assistant '], strtolower(trim((string) $s) . ' ')));
        $index = fn (string $table) => Schema::hasTable($table)
            ? DB::table($table)->get(['id', 'name'])->groupBy(fn ($r) => $norm($r->name))->map(fn ($g) => (int) $g->first()->id)
            : collect();
        $classes = $index('hr_classifications');
        $depts = $index('hr_departments');
        $desigs = $index('hr_designations');

        // [classifications (null = all), department (null = all), designations (null = all), start]
        $rules = [
            [['Officer', 'Executive'], null, null, 1000],
            [['Staff'], null, null, 2000],
            [['Worker'], 'Cutting', null, 3000],
            [['Worker'], 'Sewing', ['Operator', 'Junior Operator', 'Assistant Operator'], 4000],
            [['Worker'], ['Embroidery', 'Emb'], null, 5000],
            [['Worker'], 'Sewing', ['Iron Man', 'Junior Iron Man', 'Assistant Iron Man'], 6000],
            [['Worker'], 'Quality Control', ['Quality Inspector', 'Junior Quality Inspector', 'Assistant Quality Inspector'], 7000],
            [['Worker'], 'Finishing', null, 8000],
            [['Worker'], 'Sewing', ['Helper'], 9000],
            [null, 'Sample', ['Helper'], 10000],      // Sample Worker
            [['Worker', 'Staff'], 'Jacquard', null, 11000],
            [['Admin Staff'], 'Admin', null, 12000],
        ];

        foreach ($rules as $i => [$classNames, $deptName, $desigNames, $start]) {
            $missing = [];
            $classIds = null;
            if ($classNames) {
                $classIds = collect($classNames)->map(fn ($n) => $classes->get($norm($n)))->filter()->values()->all();
                foreach ($classNames as $n) {
                    if (! $classes->has($norm($n))) {
                        $missing[] = "classification '{$n}'";
                    }
                }
            }
            $deptId = null;
            if ($deptName) {
                $names = (array) $deptName;
                $deptId = collect($names)->map(fn ($n) => $depts->get($norm($n)))->filter()->first();
                if (! $deptId) {
                    $missing[] = "department '{$names[0]}'";
                }
            }
            $desigIds = null;
            if ($desigNames) {
                $desigIds = collect($desigNames)->map(fn ($n) => $desigs->get($norm($n)))->filter()->unique()->values()->all();
                foreach ($desigNames as $n) {
                    if (! $desigs->has($norm($n))) {
                        $missing[] = "designation '{$n}'";
                    }
                }
            }
            // Something the rule narrows on is not here at all: off until it is checked (it would match too widely).
            $broken = ($classNames && ! $classIds) || ($deptName && ! $deptId) || ($desigNames && ! $desigIds);

            DB::table('hr_employee_id_rules')->insert([
                'classification_ids' => $classIds ? json_encode($classIds) : null,
                'department_id' => $deptId,
                'designation_ids' => $desigIds ? json_encode($desigIds) : null,
                'ranges' => json_encode([['start' => $start, 'end' => $start + 999]]),
                'sort' => $i + 1,
                'is_active' => ! $broken,
                'remarks' => $missing ? 'Not found — check: ' . implode(', ', $missing) : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_employee_id_rules');
    }
};
