<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Seat plan storage writes a `date` value to both the parent seat plan and
     * its room children, but the original tables never had that column. This
     * caused every seat plan save with a date to roll back.
     */
    public function up(): void
    {
        if (Schema::hasTable('sm_seat_plans') && ! Schema::hasColumn('sm_seat_plans', 'date')) {
            Schema::table('sm_seat_plans', function (Blueprint $table) {
                $table->date('date')->nullable()->index();
            });
        }

        if (Schema::hasTable('sm_seat_plan_children') && ! Schema::hasColumn('sm_seat_plan_children', 'date')) {
            Schema::table('sm_seat_plan_children', function (Blueprint $table) {
                $table->date('date')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sm_seat_plans') && Schema::hasColumn('sm_seat_plans', 'date')) {
            Schema::table('sm_seat_plans', function (Blueprint $table) {
                $table->dropColumn('date');
            });
        }

        if (Schema::hasTable('sm_seat_plan_children') && Schema::hasColumn('sm_seat_plan_children', 'date')) {
            Schema::table('sm_seat_plan_children', function (Blueprint $table) {
                $table->dropColumn('date');
            });
        }
    }
};
