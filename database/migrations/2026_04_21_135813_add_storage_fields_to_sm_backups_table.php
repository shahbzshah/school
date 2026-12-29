<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sm_backups', function (Blueprint $table) {
            if (!Schema::hasColumn('sm_backups', 'storage_type')) {
                $table->string('storage_type')->nullable()->after('file_type')->comment('local, google, contabo');
            }
            if (!Schema::hasColumn('sm_backups', 'storage_link')) {
                $table->text('storage_link')->nullable()->after('storage_type');
            }
            if (!Schema::hasColumn('sm_backups', 'is_asset')) {
                $table->boolean('is_asset')->default(0)->after('storage_link')->comment('0=DB, 1=Files');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sm_backups', function (Blueprint $table) {
            $table->dropColumn(['storage_type', 'storage_link', 'is_asset']);
        });
    }
};
