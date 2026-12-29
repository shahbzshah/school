<?php

use App\Models\SmRolePermission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmRolePermissionsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_role_permissions')) {
            Schema::create('sm_role_permissions', function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->tinyInteger('active_status')->default(1);
                $blueprint->timestamps();
    
                $blueprint->integer('module_link_id')->nullable()->unsigned();
                $blueprint->foreign('module_link_id')->references('id')->on('sm_module_links')->onDelete('cascade');
    
                $blueprint->integer('role_id')->nullable()->unsigned();
                $blueprint->foreign('role_id')->references('id')->on('roles')->onDelete('cascade')->onUpdate('cascade');
    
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
        Schema::dropIfExists('sm_role_permissions');
    }
}
