<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sm_students') && ! Schema::hasColumn('sm_students', 'shift_id')) {
            Schema::table('sm_students', function (Blueprint $table): void {
                $table->unsignedBigInteger('shift_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sm_students') && Schema::hasColumn('sm_students', 'shift_id')) {
            Schema::table('sm_students', function (Blueprint $table): void {
                $table->dropIndex(['shift_id']);
                $table->dropColumn('shift_id');
            });
        }
    }
};
