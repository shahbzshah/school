<?php

use App\Models\SmPage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmPagesTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_pages')) {
            Schema::create('sm_pages', function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->string('title')->nullable();
                $blueprint->string('sub_title')->unique()->nullable();
                $blueprint->string('slug')->nullable();
                $blueprint->text('header_image')->nullable();
                $blueprint->longText('details')->nullable();
                $blueprint->tinyInteger('active_status')->default(1);
                $blueprint->tinyInteger('is_dynamic')->default(1);
    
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
        Schema::dropIfExists('sm_pages');
    }
}
