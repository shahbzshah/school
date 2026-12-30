<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        if (Schema::hasTable('sm_schools')) {
            DB::table('sm_schools')
                ->whereIn('school_name', ['MegahEnt', 'InfixEdu', 'MegahEnt ERP'])
                ->update(['school_name' => 'Megah School', 'updated_at' => $now]);
        }

        if (Schema::hasTable('sm_general_settings')) {
            $rows = DB::table('sm_general_settings')->get();
            foreach ($rows as $row) {
                $updates = [];
                if (in_array($row->school_name, ['MegahEnt', 'InfixEdu', 'MegahEnt ERP'], true)) {
                    $updates['school_name'] = 'Megah School';
                }
                if (in_array($row->site_title, ['MegahEnt', 'InfixEdu', 'MegahEnt ERP'], true)) {
                    $updates['site_title'] = 'Megah School';
                }
                if (empty($row->logo)) {
                    $updates['logo'] = 'public/uploads/settings/logo.png';
                }
                if (empty($row->favicon)) {
                    $updates['favicon'] = 'public/uploads/settings/favicon.ico';
                }
                $copyright = (string) ($row->copyright_text ?? '');
                if ($copyright === '' || stripos($copyright, 'Codethemes') !== false || stripos($copyright, 'MegahEnt') !== false || stripos($copyright, 'Infix') !== false) {
                    $updates['copyright_text'] = 'Copyright © 2026 Megah School. All rights reserved.';
                }
                if ($updates) {
                    $updates['updated_at'] = $now;
                    DB::table('sm_general_settings')->where('id', $row->id)->update($updates);
                }
            }
        }
    }

    public function down(): void
    {
        // Branding migration is intentionally not reverted.
    }
};
