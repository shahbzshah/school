<?php

namespace App\Console\Commands;

use App\Models\SmClass;
use App\Models\SmMarkStore;
use App\Models\SmResultStore;
use App\Models\SmStaff;
use App\Models\SmStudent;
use App\Models\SmStudentAttendance;
use App\Models\StudentRecord;
use App\Support\ModuleRegistry;
use App\Support\SchemaCache;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ScopeParityCommand extends Command
{
    protected $signature = 'scope:parity';

    protected $description = 'Verify global-scope academic-column resolution is identical to the legacy Schema::getColumnListing logic (Phase 2 gate).';

    private array $models = [
        StudentRecord::class,
        SmStudent::class,
        SmStaff::class,
        SmClass::class,
        SmStudentAttendance::class,
        SmMarkStore::class,
        SmResultStore::class,
    ];

    public function handle(): int
    {
        SchemaCache::flush();
        $universityActive = ModuleRegistry::isActive('University');
        $failures = 0;
        $checked = 0;

        foreach ($this->models as $class) {
            $table = (new $class)->getTable();
            if (! Schema::hasTable($table)) {
                $this->warn("skip {$table}: no table");
                continue;
            }

            // Legacy logic: Schema::getColumnListing + in_array
            $oldCol = $table.'.academic_id';
            if ($universityActive) {
                $columns = Schema::getColumnListing($table);
                if (in_array('un_academic_id', $columns, true)) {
                    $oldCol = $table.'.un_academic_id';
                }
            }

            // New logic: SchemaCache::hasColumn
            $newCol = $table.'.academic_id';
            if ($universityActive && SchemaCache::hasColumn($table, 'un_academic_id')) {
                $newCol = $table.'.un_academic_id';
            }

            $checked++;
            if ($oldCol === $newCol) {
                $this->info("OK   {$table} => {$newCol}");
            } else {
                $this->error("FAIL {$table}: old={$oldCol} new={$newCol}");
                $failures++;
            }
        }

        // Reflection query check on a repeatable hot path
        DB::flushQueryLog();
        DB::enableQueryLog();
        StudentRecord::limit(1)->get();
        StudentRecord::limit(1)->get();
        SmStudent::limit(1)->get();
        DB::disableQueryLog();
        $reflection = array_filter(DB::getQueryLog(), fn ($q) => stripos($q['query'], 'information_schema') !== false || stripos($q['query'], 'SHOW COLUMNS') !== false);
        $this->info('schema-reflection queries after 3 model queries: '.count($reflection));
        if ($reflection) {
            $failures++;
        }

        $this->info("checked {$checked} models; university active: ".($universityActive ? 'yes' : 'no'));

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }
}