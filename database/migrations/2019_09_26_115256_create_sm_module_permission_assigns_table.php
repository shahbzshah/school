<?php

use App\Models\SmModulePermissionAssign;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmModulePermissionAssignsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_module_permission_assigns')) {
            Schema::create('sm_module_permission_assigns', function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->tinyInteger('active_status')->default(1);
                $blueprint->timestamps();
    
                $blueprint->integer('module_id')->nullable()->unsigned();
                $blueprint->foreign('module_id')->references('id')->on('sm_module_permissions')->onDelete('cascade');
    
                $blueprint->integer('role_id')->nullable()->unsigned();
                $blueprint->foreign('role_id')->references('id')->on('roles')->onDelete('cascade');
    
                $blueprint->integer('created_by')->nullable()->default(1)->unsigned();
    
                $blueprint->integer('updated_by')->nullable()->default(1)->unsigned();
    
                $blueprint->integer('school_id')->nullable()->default(1)->unsigned();
                $blueprint->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sm_module_permission_assigns');
    }
}
