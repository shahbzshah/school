<?php

namespace Database\Seeders;

use App\Models\InfixModuleManager;
use Illuminate\Database\Seeder;

/**
 * Seeds/updates the module manager rows (infix_module_managers) from the single
 * central definition file files/modules.json.
 *
 * Idempotent: upserts by module name and only refreshes the descriptive fields
 * (version, update_url, addon_url, notes, is_default). Runtime/licence fields
 * (purchase_code, email, activated_date, installed_domain) are never touched so
 * a re-run can't wipe an activation.
 */
class ModuleManagerSeeder extends Seeder
{
    public function run(): void
    {
        $path = base_path('files/modules.json');

        if (! is_file($path)) {
            return;
        }

        $modules = json_decode((string) file_get_contents($path), true);

        if (! is_array($modules)) {
            return;
        }

        foreach ($modules as $name => $meta) {
            if (! is_array($meta) || $name === '') {
                continue;
            }

            $row = InfixModuleManager::firstOrNew(['name' => $name]);

            $row->version = $meta['version'] ?? $row->version;
            $row->update_url = $meta['update_url'] ?? $row->update_url;
            $row->addon_url = $meta['addon_url'] ?? $row->addon_url;
            $row->notes = $meta['notes'] ?? $row->notes;
            $row->is_default = (int) ($meta['is_default'] ?? 0);

            $row->save();
        }
    }
}
