<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Interview → Worker Skill Test Report (the client's paper "Skill Test Report"): one row per applicant test.
 * The applicant has no employee row yet; their facts are kept as typed. Process rows (process, machine,
 * five cycle-time readings, avg time, capacity, std target, efficiency, remarks) are a JSON list.
 * Status: draft → submitted (the approval steps come later).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_worker_skill_tests', function (Blueprint $table) {
            $table->increments('id');
            $table->string('report_no', 30)->unique();
            $table->string('applicant_name', 150);
            $table->string('contact_number', 30)->nullable();
            $table->string('present_address', 500)->nullable();
            $table->string('present_factory', 150)->nullable();
            $table->string('job_experience', 100)->nullable();
            $table->unsignedInteger('department_id')->nullable();
            $table->unsignedInteger('section_id')->nullable();
            $table->date('interview_date');
            $table->date('joining_date')->nullable();
            $table->json('processes')->nullable();   // [{process, machine, production_qty, cycles[5], avg_time, capacity, std_target, efficiency, remarks}]
            $table->string('overall_grade', 20)->nullable();
            $table->decimal('salary', 12, 2)->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->index(['status', 'interview_date']);
            $table->index('contact_number');
            $table->index('department_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_worker_skill_tests');
    }
};
