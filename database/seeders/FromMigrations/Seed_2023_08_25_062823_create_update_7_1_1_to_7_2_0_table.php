<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;

/**
 * Historical 7.1.1 → 7.2.0 upgrade cleanup.
 *
 * The original migration deleted every permission outside a small module
 * whitelist AND every system permission (module = null), then truncated the
 * sidebar table:
 *
 *   Permission::whereNotIn('module', [...whitelist...])
 *       ->orWhereNull('module')->delete();
 *
 * Because SystemDataSeeder executes this seeder on module enable, running it on
 * a modern install wiped the entire system permission set (≈926 rows → ≈70).
 * It also threw on Sidebar::truncate(), so it never got recorded in
 * `seed_records` and re-ran on every module enable.
 *
 * Permissions and menus are now managed declaratively by
 * App\Support\PermissionSync (files/permission/*.json + Modules/<Name>/files),
 * so this destructive cleanup is no longer needed. Kept as a no-op so it
 * completes and is recorded, and so it can never delete system permission data
 * again.
 */
class Seed_2023_08_25_062823_create_update_7_1_1_to_7_2_0_table extends Seeder
{
    public function run(): void
    {
        // Intentionally a no-op. See class docblock.
    }
}
