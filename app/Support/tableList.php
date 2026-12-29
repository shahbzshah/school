<?php

namespace App\Support;

use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class tableList extends Model
{
    public static function getTableList($colunm_name_id, $id): ?string
    {

        try {
            $db_name = config('database.connections.'.config('database.default').'.database');
            if (DB::getDriverName() === 'sqlite') {
                $table_list = collect(DB::select("SELECT name AS TABLE_NAME FROM sqlite_master WHERE type = 'table'"))
                    ->filter(fn ($row) => SchemaCache::hasColumn($row->TABLE_NAME, $colunm_name_id))
                    ->all();
            } else {
                $table_list = DB::select("SELECT TABLE_NAME
                    FROM INFORMATION_SCHEMA.COLUMNS
                    WHERE COLUMN_NAME = ?
                        AND TABLE_SCHEMA = ?", [$colunm_name_id, $db_name]);
            }
            $tables = '';

            foreach ($table_list as $row) {
                // exists() instead of select('*')->first(); SchemaCache instead of per-table reflection.
                $data_test = DB::table($row->TABLE_NAME)
                    ->where($colunm_name_id, $id)
                    ->when(SchemaCache::hasColumn($row->TABLE_NAME, 'school_id'), function ($q): void {
                        $q->where('school_id', Auth::user()->school_id);
                    })
                    ->exists();
                if ($data_test) {
                    $name = str_replace('sm_', '', $row->TABLE_NAME);
                    $name = str_replace('_', ' ', $name);
                    $name = ucfirst($name);
                    $tables .= $name.', ';
                }
            }

            return $tables;
        } catch (Exception $exception) {
            return null;
        }
    }

    public static function ONLY_TABLE_LIST($id)
    {
        try {
            $db_name = config('database.connections.'.config('database.default').'.database');
            $table_list = DB::select('SELECT TABLE_NAME
			FROM INFORMATION_SCHEMA.COLUMNS
			WHERE COLUMN_NAME = ?
				AND TABLE_SCHEMA = ?', [$id, $db_name]);
            $tables = [];
            foreach ($table_list as $row) {
                $tables[] = $row->TABLE_NAME;
            }

            return $tables;

        } catch (Exception $exception) {
            return [];
        }

    }

    public static function allTableList($column)
    {

        // this function not working
        try {
            return env('DB_DATABASE', null);
        } catch (Exception $exception) {
            return [];
        }
    }
}
