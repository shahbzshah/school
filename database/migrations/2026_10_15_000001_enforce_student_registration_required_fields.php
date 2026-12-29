<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Keep the student registration field flags consistent:
     *  - A field that is always required (is_system_required) must be marked required.
     *  - A required field must always be shown (it can never be hidden).
     *
     * Idempotent — safe to run on any existing installation.
     */
    public function up(): void
    {
        DB::table('sm_student_registration_fields')
            ->where('is_system_required', 1)
            ->update(['is_required' => 1]);

        DB::table('sm_student_registration_fields')
            ->where('is_required', 1)
            ->update(['is_show' => 1]);
    }

    public function down(): void
    {
        // Intentionally left blank — this only normalises existing data.
    }
};
