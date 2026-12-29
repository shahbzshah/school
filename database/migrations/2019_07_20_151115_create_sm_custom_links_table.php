<?php

use App\Models\SmCustomLink;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmCustomLinksTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_custom_links')) {
            Schema::create('sm_custom_links', function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->string('title1', 255)->nullable();
                $blueprint->string('title2', 255)->nullable();
                $blueprint->string('title3', 255)->nullable();
                $blueprint->string('title4', 255)->nullable();
    
                $blueprint->string('link_label1', 255)->nullable();
                $blueprint->string('link_href1', 255)->nullable();
                $blueprint->string('link_label2', 255)->nullable();
                $blueprint->string('link_href2', 255)->nullable();
                $blueprint->string('link_label3', 255)->nullable();
                $blueprint->string('link_href3', 255)->nullable();
                $blueprint->string('link_label4', 255)->nullable();
                $blueprint->string('link_href4', 255)->nullable();
    
                $blueprint->string('link_label5', 255)->nullable();
                $blueprint->string('link_href5', 255)->nullable();
                $blueprint->string('link_label6', 255)->nullable();
                $blueprint->string('link_href6', 255)->nullable();
                $blueprint->string('link_label7', 255)->nullable();
                $blueprint->string('link_href7', 255)->nullable();
                $blueprint->string('link_label8', 255)->nullable();
                $blueprint->string('link_href8', 255)->nullable();
    
                $blueprint->string('link_label9', 255)->nullable();
                $blueprint->string('link_href9', 255)->nullable();
                $blueprint->string('link_label10', 255)->nullable();
                $blueprint->string('link_href10', 255)->nullable();
                $blueprint->string('link_label11', 255)->nullable();
                $blueprint->string('link_href11', 255)->nullable();
                $blueprint->string('link_label12', 255)->nullable();
                $blueprint->string('link_href12', 255)->nullable();
    
                $blueprint->string('link_label13', 255)->nullable();
                $blueprint->string('link_href13', 255)->nullable();
                $blueprint->string('link_label14', 255)->nullable();
                $blueprint->string('link_href14', 255)->nullable();
                $blueprint->string('link_label15', 255)->nullable();
                $blueprint->string('link_href15', 255)->nullable();
                $blueprint->string('link_label16', 255)->nullable();
                $blueprint->string('link_href16', 255)->nullable();
    
                $blueprint->string('facebook_url', 255)->nullable();
                $blueprint->string('twitter_url', 255)->nullable();
                $blueprint->string('dribble_url', 255)->nullable();
                $blueprint->string('linkedin_url', 255)->nullable();
                $blueprint->string('behance_url', 255)->nullable();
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
        Schema::dropIfExists('sm_custom_links');
    }
}
