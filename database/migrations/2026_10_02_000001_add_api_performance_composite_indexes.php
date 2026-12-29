<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $definitions = [
            'sm_homeworks' => [
                [['school_id', 'academic_id', 'class_id', 'section_id'], 'idx_hw_lookup'],
            ],
            'sm_teacher_upload_contents' => [
                [['school_id', 'academic_id', 'content_type', 'class', 'section'], 'idx_tuc_lookup'],
            ],
            'sm_exam_schedules' => [
                [['school_id', 'class_id', 'section_id', 'exam_term_id'], 'idx_exam_sched_lookup'],
            ],
            'sm_leave_requests' => [
                [['school_id', 'staff_id', 'role_id', 'approve_status'], 'idx_leave_req_lookup'],
            ],
            'wallet_transactions' => [
                [['school_id', 'user_id'], 'idx_wallet_user_school'],
            ],
            'sm_notice_boards' => [
                [['school_id', 'academic_id', 'active_status'], 'idx_notice_lookup'],
            ],
        ];

        foreach ($definitions as $tableName => $indexes) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($indexes): void {
                foreach ($indexes as [$columns, $name]) {
                    $this->addIndex($table, $columns, $name);
                }
            });
        }
    }

    public function down(): void
    {
        $this->dropIndexes('sm_homeworks', ['idx_hw_lookup']);
        $this->dropIndexes('sm_teacher_upload_contents', ['idx_tuc_lookup']);
        $this->dropIndexes('sm_exam_schedules', ['idx_exam_sched_lookup']);
        $this->dropIndexes('sm_leave_requests', ['idx_leave_req_lookup']);
        $this->dropIndexes('wallet_transactions', ['idx_wallet_user_school']);
        $this->dropIndexes('sm_notice_boards', ['idx_notice_lookup']);
    }

    private function addIndex(Blueprint $table, array $columns, string $name): void
    {
        $tableName = $table->getTable();

        foreach ($columns as $column) {
            if (! Schema::hasColumn($tableName, $column)) {
                return;
            }
        }

        $existing = array_column(Schema::getIndexes($tableName), 'name');
        if (! in_array($name, $existing, true)) {
            $table->index($columns, $name);
        }
    }

    private function dropIndexes(string $table, array $indexes): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }
        $indexes = array_values(array_intersect($indexes, array_column(Schema::getIndexes($table), 'name')));
        if ($indexes === []) {
            return;
        }

        // Find FKs whose dedicated single-col index is gone because InnoDB
        // repointed them onto our composites.
        $fks = array_values(array_filter(Schema::getForeignKeys($table), function (array $fk) use ($table, $indexes) {
            $col = $fk['columns'][0];
            $fkIndex = $table.'_'.$col.'_foreign';
            $indexNames = array_column(Schema::getIndexes($table), 'name');
            $coveredByComposite = in_array($fkIndex, $indexNames, true) === false;
            $leftmostOfPlanned = in_array($col, array_map(fn ($n) => $this->indexFirstColumn($table, $n), $indexes), true);
            return $coveredByComposite && $leftmostOfPlanned;
        }));

        foreach ($fks as $fk) {
            Schema::table($table, fn (Blueprint $b) => $b->dropForeign($fk['name']));
        }

        Schema::table($table, function (Blueprint $blueprint) use ($indexes) {
            foreach ($indexes as $index) {
                $blueprint->dropIndex($index);
            }
        });

        foreach ($fks as $fk) {
            $col = $fk['columns'][0];
            Schema::table($table, function (Blueprint $blueprint) use ($col, $fk) {
                $blueprint->index([$col], $fk['name']);
                $blueprint->foreign($fk['columns'])
                    ->references($fk['foreign_columns'])
                    ->on($fk['foreign_table'])
                    ->onUpdate($fk['on_update'])
                    ->onDelete($fk['on_delete']);
            });
        }
    }

    private function indexFirstColumn(string $table, string $index): ?string
    {
        foreach (Schema::getIndexes($table) as $i) {
            if ($i['name'] === $index) {
                return $i['columns'][0] ?? null;
            }
        }

        return null;
    }
};
