<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Databases created before show-cause notices have deduction_days NOT NULL, so saving a
 * Show Cause notice (no deduction) failed with a 500. Make it nullable everywhere.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('hr_disciplinary_notices', 'deduction_days')) {
            Schema::table('hr_disciplinary_notices', function (Blueprint $table) {
                $table->unsignedInteger('deduction_days')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Left nullable: show-cause notices have no deduction days.
    }
};
