<?php

use App\Models\SmCourse;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmCoursesTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_courses')) {
            Schema::create('sm_courses', function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->string('title');
                $blueprint->text('image');
                $blueprint->integer('category_id')->nullable();
                $blueprint->text('overview')->nullable();
                $blueprint->text('outline')->nullable();
                $blueprint->text('prerequisites')->nullable();
                $blueprint->text('resources')->nullable();
                $blueprint->text('stats')->nullable();
                $blueprint->integer('active_status')->default(1);
                $blueprint->timestamps();
    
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
        Schema::dropIfExists('sm_courses');
    }
}
