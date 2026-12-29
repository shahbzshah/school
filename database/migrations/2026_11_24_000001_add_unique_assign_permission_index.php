<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = ['permission_id', 'role_id', 'school_id'];

    private const INDEX = 'uniq_assign_permission_role_school';

    public function up(): void
    {
        if (! Schema::hasTable('assign_permissions')) {
            return;
        }

        foreach (self::COLUMNS as $column) {
            if (! Schema::hasColumn('assign_permissions', $column)) {
                return;
            }
        }

        $columns = self::COLUMNS;
        $index = self::INDEX;

        $seen = [];
        $deleteIds = [];

        DB::table('assign_permissions')
            ->select(array_merge(['id'], $columns))
            ->chunkById(1000, function ($rows) use ($columns, &$seen, &$deleteIds): void {
                foreach ($rows as $row) {
                    $values = [];
                    foreach ($columns as $column) {
                        $values[] = $row->{$column};
                    }

                    $key = json_encode($values);

                    if (isset($seen[$key])) {
                        $deleteIds[] = $row->id;
                    } else {
                        $seen[$key] = true;
                    }
                }
            });

        foreach (array_chunk($deleteIds, 500) as $ids) {
            DB::table('assign_permissions')->whereIn('id', $ids)->delete();
        }

        $indexes = array_column(Schema::getIndexes('assign_permissions'), 'name');

        if (! in_array($index, $indexes, true)) {
            Schema::table('assign_permissions', function (Blueprint $table) use ($columns, $index): void {
                $table->unique($columns, $index);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('assign_permissions')) {
            return;
        }

        $indexes = array_column(Schema::getIndexes('assign_permissions'), 'name');

        if (in_array(self::INDEX, $indexes, true)) {
            Schema::table('assign_permissions', function (Blueprint $table): void {
                $table->dropUnique(self::INDEX);
            });
        }
    }
};
