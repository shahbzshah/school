<?php

use App\Models\SmStyle;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmStylesTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {

        if (! Schema::hasTable('sm_styles')) {
            Schema::create('sm_styles', function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->string('style_name', 255)->nullable();
                $blueprint->string('path_main_style', 255)->nullable();
                $blueprint->string('path_infix_style', 255)->nullable();
                $blueprint->string('primary_color', 255)->nullable();
                $blueprint->string('primary_color2', 255)->nullable();
                $blueprint->string('title_color', 255)->nullable();
                $blueprint->string('text_color', 255)->nullable();
                $blueprint->string('white', 255)->nullable();
                $blueprint->string('black', 255)->nullable();
                $blueprint->string('sidebar_bg', 255)->nullable();
                $blueprint->string('barchart1', 255)->nullable();
                $blueprint->string('barchart2', 255)->nullable();
                $blueprint->string('barcharttextcolor', 255)->nullable();
                $blueprint->string('barcharttextfamily', 255)->nullable();
                $blueprint->string('areachartlinecolor1', 255)->nullable();
                $blueprint->string('areachartlinecolor2', 255)->nullable();
                $blueprint->string('dashboardbackground', 255)->nullable();
    
                $blueprint->tinyInteger('active_status')->default(1);
                $blueprint->tinyInteger('is_active')->default(0);
                $blueprint->tinyInteger('is_default')->default(0)->comment('if 1 then yes, if 0 then no');
                $blueprint->timestamps();
    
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
        Schema::dropIfExists('sm_styles');
    }
}
