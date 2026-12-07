<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * hr_attendances.status was varchar(20), but the attendance status
 * "Late and Punch Missing" is 22 characters, so saving that row failed
 * with "Data too long for column 'status'". Widen it to 50.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hr_attendances', function (Blueprint $table) {
            $table->string('status', 50)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Not narrowed back: rows holding longer statuses would no longer fit.
    }
};
