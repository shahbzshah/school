<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2026_09_24_000003_dedupe_exact_duplicate_sm_menus extends Seeder
{
    public function run(): void
    {
        $keyColumns = [
            'name',
            'module',
            'route',
            'lang_name',
            'section_id',
            'icon',
            'status',
            'is_saas',
            'role_id',
            'is_alumni',
            'menu_status',
            'permission_section',
            'position',
            'default_position',
            'parent',
            'parent_id',
            'school_id',
            'alternate_module',
            'permission_id',
            'ignore',
        ];

        $groups = DB::table('sm_menus')
                    ->select($keyColumns)
                    ->groupBy($keyColumns)
                    ->havingRaw('COUNT(*) > 1')
                    ->get();

        foreach ($groups as $group) {
                    $query = DB::table('sm_menus');
                    foreach ($keyColumns as $col) {
                        $query->where($col, $group->$col);
                    }
        
                    $ids = $query->orderBy('id')->pluck('id')->all();
                    array_shift($ids);  
        
                    if ($ids !== []) {
                        DB::table('sm_menus')->whereIn('id', $ids)->delete();
                    }
                }

    }
}
