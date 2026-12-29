<?php

use App\Support\ShiftDataMigrator;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        ShiftDataMigrator::backfillForEnabledSchools();
    }

    public function down(): void
    {
        // Data normalisation only — legacy null/zero shift ids are not restored.
    }
};
