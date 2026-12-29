<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\RolePermission\Entities\AssignPermission;
use Modules\RolePermission\Entities\Permission;

class CreateAssignPermissionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (! Schema::hasTable('assign_permissions')) {
            Schema::create('assign_permissions', function (Blueprint $table) {
                $table->id();
                $table->integer('permission_id')->nullable();
                $table->integer('role_id')->nullable()->unsigned();
                $table->boolean('status')->default(1);
                $table->boolean('menu_status')->default(1);
                $table->text('saas_schools')->nullable();
                $table->integer('created_by')->default(1)->unsigned();
                $table->integer('updated_by')->default(1)->unsigned();
                $table->integer('school_id')->nullable()->default(1)->unsigned();
                $table->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('assign_permissions');
    }
}
