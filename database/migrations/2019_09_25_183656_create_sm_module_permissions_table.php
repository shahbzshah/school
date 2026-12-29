<?php

use App\Models\SmModulePermission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmModulePermissionsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_module_permissions')) {
            Schema::create('sm_module_permissions', function (Blueprint $blueprint): void {
                $blueprint->increments('id')->unsigned();
                $blueprint->integer('dashboard_id')->nullable();
    
                $blueprint->string('name')->nullable();
    
                $blueprint->tinyInteger('active_status')->default(1);
                $blueprint->integer('created_by')->nullable()->default(1)->unsigned();
    
                $blueprint->integer('updated_by')->nullable()->default(1)->unsigned();
    
                $blueprint->integer('school_id')->nullable()->default(1)->unsigned();
                $blueprint->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
                $blueprint->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sm_module_permissions');
    }
}
