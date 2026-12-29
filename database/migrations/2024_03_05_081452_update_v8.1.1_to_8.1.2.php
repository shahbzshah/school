<?php

use App\Models\SmGeneralSettings;
use App\Models\SmHeaderMenuManager;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $extraContactPage = SmHeaderMenuManager::where([
            ['type', 'sPages'],
            ['title', 'Contact'],
            ['link', '/contact-us'],
            ['parent_id', null],
        ])->latest()->first();
        if ($extraContactPage) {
            $extraContactPage->delete();
        }

        $generalSettings = SmGeneralSettings::first();
        if ($generalSettings) {
            $generalSettings->software_version = '8.1.2';
            $generalSettings->update();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
