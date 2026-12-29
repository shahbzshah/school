<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreatePermissionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (! Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table) {
                $table->id();
                $table->string('module')->nullable();
                $table->string('sidebar_menu')->nullable();
                $table->integer('old_id')->nullable();
                $table->integer('section_id')->nullable()->default(1);
                $table->integer('parent_id')->nullable()->default(0);
                $table->string('name')->nullable();
                $table->string('route')->nullable();
                $table->string('parent_route')->nullable();
                $table->integer('type')->nullable()->comment('1 = menu, 2 = submenu, 3 = action');
                $table->string('lang_name')->nullable();
                $table->text('icon')->nullable();
                $table->text('svg')->nullable();
                $table->tinyInteger('status')->default(1);
                $table->tinyInteger('menu_status')->default(1);
                $table->integer('position')->default(1);
                $table->tinyInteger('is_saas')->default(0);
                $table->tinyInteger('relate_to_child')->nullable()->default(0);
                $table->tinyInteger('is_menu')->nullable();
                $table->tinyInteger('is_admin')->nullable()->default(0);
                $table->tinyInteger('is_teacher')->nullable()->default(0);
                $table->tinyInteger('is_student')->nullable()->default(0);
                $table->tinyInteger('is_parent')->nullable()->default(0);
                $table->integer('created_by')->nullable()->default(1)->unsigned();
                $table->integer('updated_by')->nullable()->default(1)->unsigned();
                $table->tinyInteger('permission_section')->nullable();
                $table->string('alternate_module')->nullable();
                $table->integer('user_id')->nullable();
                $table->integer('role_id')->nullable();
                $table->integer('school_id')->nullable()->unsigned();
                $table->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
                $table->timestamps();
            });
        }

        // Seed the id=1 root/sentinel permission row up front. Later migrations
        // (and 7.2.1) assume id=1 exists, and inserting it first stops those
        // auto-increment inserts from claiming id=1 and colliding.
        if (! app()->environment('testing') && DB::table('permissions')->count() === 0) {
            DB::table('permissions')->insert([
                'id' => 1,
                'module' => null,
                'sidebar_menu' => null,
                'old_id' => null,
                'section_id' => 1,
                'parent_id' => 0,
                'name' => null,
                'route' => null,
                'parent_route' => null,
                'type' => null,
                'lang_name' => null,
                'icon' => null,
                'svg' => null,
                'status' => 1,
                'menu_status' => 1,
                'position' => 1,
                'is_saas' => 0,
                'relate_to_child' => 0,
                'is_menu' => 1,
                'is_admin' => 1,
                'is_teacher' => 0,
                'is_student' => 1,
                'is_parent' => 1,
                'created_by' => 1,
                'updated_by' => 1,
                'permission_section' => 1,
                'alternate_module' => null,
                'user_id' => null,
                'school_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('permissions');
    }
}
