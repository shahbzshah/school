<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\RolePermission\Entities\InfixModuleStudentParentInfo;

class CreateInfixModuleStudentParentInfosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (! Schema::hasTable('infix_module_student_parent_infos')) {
            Schema::create('infix_module_student_parent_infos', function (Blueprint $table) {
                $table->increments('id');
    
                $table->integer('module_id')->nullable();
    
                $table->integer('parent_id')->nullable()->default(0);
    
                $table->string('name')->nullable();
                $table->string('route')->nullable()->comment('url');
                $table->string('lang_name')->nullable();
                $table->string('icon_class')->nullable();
                $table->tinyInteger('active_status')->default(1);
                $table->integer('created_by')->nullable()->default(1)->unsigned();
                $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
    
                $table->integer('updated_by')->nullable()->default(1)->unsigned();
                $table->foreign('updated_by')->references('id')->on('users')->onDelete('cascade');
    
                $table->integer('school_id')->nullable()->default(1)->unsigned();
                $table->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
    
                $table->integer('type')->nullable()->comment('1 for module, 2 for module link, 3 for module options');
                $table->integer('user_type')->nullable()->comment('1 for student, 2 for parent');
    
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
        Schema::dropIfExists('infix_module_student_parent_infos');
    }
}
