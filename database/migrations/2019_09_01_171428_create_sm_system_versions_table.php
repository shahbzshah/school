<?php

use App\Models\SmSystemVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmSystemVersionsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sm_system_versions')) {
            Schema::create('sm_system_versions', function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->string('version_name', 255);
                $blueprint->string('title', 255);
                $blueprint->string('features', 255);
                $blueprint->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sm_system_versions');
    }
}
