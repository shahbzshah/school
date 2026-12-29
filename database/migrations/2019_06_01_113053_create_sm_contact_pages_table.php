<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateSmContactPagesTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_contact_pages')) {
            Schema::create('sm_contact_pages', function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->string('title')->nullable();
                $blueprint->text('description')->nullable();
                $blueprint->string('image')->nullable();
                $blueprint->string('button_text')->nullable();
                $blueprint->string('button_url')->nullable();
                $blueprint->string('address')->nullable();
                $blueprint->string('address_text')->nullable();
                $blueprint->string('phone')->nullable();
                $blueprint->string('phone_text')->nullable();
                $blueprint->string('email')->nullable();
                $blueprint->string('email_text')->nullable();
                $blueprint->string('latitude')->nullable();
                $blueprint->string('longitude')->nullable();
                $blueprint->integer('zoom_level')->nullable();
                $blueprint->string('google_map_address')->nullable();
                $blueprint->tinyInteger('active_status')->default(1);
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
        Schema::dropIfExists('sm_contact_pages');
    }
}
