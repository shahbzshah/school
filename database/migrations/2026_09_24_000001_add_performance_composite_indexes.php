<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Student records (most queried table)
        if (Schema::hasTable('student_records')) {
            Schema::table('student_records', function (Blueprint $table) {
                $this->addIndex($table, ['school_id', 'academic_id', 'active_status'], 'idx_rec_school_academic_status');
                $this->addIndex($table, ['student_id', 'school_id'], 'idx_rec_student_school');
                $this->addIndex($table, ['class_id', 'section_id', 'academic_id'], 'idx_rec_class_section_academic');
            });
        }

        // 2. Students
        if (Schema::hasTable('sm_students')) {
            Schema::table('sm_students', function (Blueprint $table) {
                $this->addIndex($table, ['school_id', 'active_status'], 'idx_stud_school_status');
                $this->addIndex($table, ['user_id', 'school_id'], 'idx_stud_user_school');
                $this->addIndex($table, ['parent_id', 'school_id'], 'idx_stud_parent_school');
                $this->addIndex($table, ['admission_no', 'school_id'], 'idx_stud_admission_school');
            });
        }

        // 3. Attendance
        if (Schema::hasTable('sm_student_attendances')) {
            Schema::table('sm_student_attendances', function (Blueprint $table) {
                $this->addIndex($table, ['school_id', 'attendance_date', 'student_record_id'], 'idx_att_date_record');
                $this->addIndex($table, ['school_id', 'academic_id', 'attendance_date'], 'idx_att_school_academic_date');
            });
        }

        if (Schema::hasTable('sm_subject_attendances')) {
            Schema::table('sm_subject_attendances', function (Blueprint $table) {
                $this->addIndex($table, ['school_id', 'attendance_date', 'subject_id', 'student_record_id'], 'idx_sub_att_composite');
            });
        }

        // 5. Exam / results
        if (Schema::hasTable('sm_mark_stores')) {
            Schema::table('sm_mark_stores', function (Blueprint $table) {
                $this->addIndex($table, ['school_id', 'exam_term_id', 'student_record_id', 'subject_id'], 'idx_marks_lookup');
            });
        }

        if (Schema::hasTable('sm_result_stores')) {
            Schema::table('sm_result_stores', function (Blueprint $table) {
                $this->addIndex($table, ['school_id', 'exam_type_id', 'student_record_id'], 'idx_results_lookup');
            });
        }
    }

    public function down(): void
    {
        // FK-safe drop: InnoDB repoints FKs whose leftmost column a composite
        // covers and drops the redundant single-column FK index. The helper
        // below drops the FK first, then the index, then restores FK + its
        // dedicated single-column index.
        $this->dropIndexes('student_records', [
            'idx_rec_school_academic_status', 'idx_rec_student_school', 'idx_rec_class_section_academic',
        ]);
        $this->dropIndexes('sm_students', [
            'idx_stud_school_status', 'idx_stud_user_school', 'idx_stud_parent_school', 'idx_stud_admission_school',
        ]);
        $this->dropIndexes('sm_student_attendances', ['idx_att_date_record', 'idx_att_school_academic_date']);
        $this->dropIndexes('sm_subject_attendances', ['idx_sub_att_composite']);
        $this->dropIndexes('sm_mark_stores', ['idx_marks_lookup']);
        $this->dropIndexes('sm_result_stores', ['idx_results_lookup']);
    }

    private function addIndex(Blueprint $table, array $columns, string $name): void
    {
        $existing = array_column(Schema::getIndexes($table->getTable()), 'name');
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