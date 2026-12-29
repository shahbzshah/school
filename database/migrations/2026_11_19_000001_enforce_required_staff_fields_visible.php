<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sm_staff_registration_fields')) {
            return;
        }

        DB::table('sm_staff_registration_fields')
            ->where('is_required', 1)
            ->where('staff_edit', 0)
            ->update(['staff_edit' => 1]);
    }

    public function down(): void
    {
    }
};
