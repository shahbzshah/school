<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Enforce the staff settings invariant: a field that is required must also
     * be visible/editable (staff_edit = 1). Previously the settings screen
     * allowed a field to be "required" and "hidden" at the same time, which
     * silently dropped the required rule in the add/edit staff forms.
     *
     * Idempotent and safe to run on any existing installation.
     */
    public function up(): void
    {
        DB::table('sm_staff_registration_fields')
            ->where('is_required', 1)
            ->update(['staff_edit' => 1]);
    }

    public function down(): void
    {
        // Data normalisation only — nothing to reverse.
    }
};
