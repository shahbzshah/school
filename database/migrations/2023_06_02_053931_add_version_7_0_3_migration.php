<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\RolePermission\Entities\Permission;

class AddVersion703Migration extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sm_temporary_meritlists', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('sm_temporary_meritlists', 'roll_no')) {
                $blueprint->integer('roll_no')->nullable();
            }
        });
    }

    public function down(): void
    {
        //
    }
}
