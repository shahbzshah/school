<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Only `first_name` is an "always required" (system required) field.
     * Every other field stays required by default but its "required" switch can
     * be turned off. Keeps the flag set consistent across existing installs.
     *
     * Idempotent — safe to run repeatedly.
     */
    public function up(): void
    {
        DB::table('sm_student_registration_fields')->update(['is_system_required' => 0]);

        DB::table('sm_student_registration_fields')
            ->where('field_name', 'first_name')
            ->update(['is_system_required' => 1, 'is_required' => 1, 'is_show' => 1]);
    }

    public function down(): void
    {
        // Intentionally left blank — this only normalises existing data.
    }
};
