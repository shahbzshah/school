<?php

use App\Models\SmModuleLink;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmModuleLinksTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_module_links')) {
            Schema::create('sm_module_links', function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->integer('module_id')->nullable()->unsigned();
                $blueprint->foreign('module_id')->references('id')->on('sm_modules')->onDelete('cascade');
    
                $blueprint->string('name')->nullable();
                $blueprint->string('route')->nullable();
                $blueprint->tinyInteger('active_status')->default(1);
                $blueprint->integer('created_by')->nullable()->default(1)->unsigned();
                $blueprint->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
    
                $blueprint->integer('updated_by')->nullable()->default(1)->unsigned();
                $blueprint->foreign('updated_by')->references('id')->on('users')->onDelete('cascade');
    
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
        Schema::dropIfExists('sm_module_links');
    }
}
