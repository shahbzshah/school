<?php

use App\Models\InfixModuleManager;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class CreateInfixModuleManagersTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('infix_module_managers')) {
            Schema::create('infix_module_managers', function (Blueprint $blueprint): void {
                $blueprint->bigIncrements('id');
                $blueprint->string('name', 200)->nullable();
                $blueprint->string('email', 200)->nullable();
                $blueprint->string('notes', 255)->nullable();
                $blueprint->string('version', 200)->nullable();
                $blueprint->string('update_url', 200)->nullable();
                $blueprint->string('purchase_code', 200)->nullable();
                $blueprint->string('checksum', 200)->nullable();
                $blueprint->string('installed_domain', 200)->nullable();
                $blueprint->boolean('is_default')->default(0);
                $blueprint->string('addon_url')->nullable();
                $blueprint->date('activated_date')->nullable();
                $blueprint->integer('lang_type')->nullable();
                $blueprint->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('infix_module_managers');
    }
}
