<?php

use App\Models\SmHeaderMenuManager;
use App\Models\SmPage;
use App\Models\SmsTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\RolePermission\Entities\AssignPermission;
use Modules\RolePermission\Entities\Permission;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sm_fees_carry_forwards', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('sm_fees_carry_forwards', 'balance_type')) {
                $blueprint->string('balance_type')->nullable();
            }

            if (! Schema::hasColumn('sm_fees_carry_forwards', 'due_date')) {
                $blueprint->timestamp('due_date')->nullable();
            }
        });
        Schema::table('sm_exam_types', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('sm_exam_types', 'is_average')) {
                $blueprint->tinyInteger('is_average')->default(0)->nullable();
            }

            if (! Schema::hasColumn('sm_exam_types', 'average_mark')) {
                $blueprint->float('average_mark')->default(0)->nullable();
            }

            if (! Schema::hasColumn('sm_exam_types', 'percantage')) {
                $blueprint->float('percantage')->default(100)->nullable();
            }
        });
        Schema::table('sm_general_settings', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('sm_general_settings', 'InAppLiveClass')) {
                $blueprint->tinyInteger('InAppLiveClass')->default(0);
            }

            if (! Schema::hasColumn('sm_general_settings', 'BehaviourRecords')) {
                $blueprint->tinyInteger('BehaviourRecords')->default(1);
            }

        });
        Schema::table('sm_events', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('sm_events', 'role_ids')) {
                $blueprint->text('role_ids')->nullable();
            }

            if (! Schema::hasColumn('sm_events', 'url')) {
                $blueprint->text('url')->nullable();
            }
        });
        Schema::table('sm_general_settings', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('sm_general_settings', 'BehaviourRecords')) {
                $blueprint->integer('BehaviourRecords')->default(0)->nullable();
            }
        });
    }

    public function down(): void
    {
        //
    }
};
