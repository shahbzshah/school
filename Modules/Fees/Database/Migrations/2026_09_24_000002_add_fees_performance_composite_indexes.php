<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fm_fees_invoices')) {
            Schema::table('fm_fees_invoices', function (Blueprint $table) {
                $this->addIndex($table, ['school_id', 'student_id'], 'idx_inv_school_student');
                $this->addIndex($table, ['school_id', 'record_id'], 'idx_inv_school_record');
                $this->addIndex($table, ['school_id', 'academic_id', 'payment_status'], 'idx_inv_school_academic_status');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('fm_fees_invoices')) {
            return;
        }
        $indexes = array_values(array_intersect(
            ['idx_inv_school_student', 'idx_inv_school_record', 'idx_inv_school_academic_status'],
            array_column(Schema::getIndexes('fm_fees_invoices'), 'name')
        ));
        if ($indexes === []) {
            return;
        }
        Schema::table('fm_fees_invoices', function (Blueprint $blueprint) use ($indexes) {
            foreach ($indexes as $index) {
                $blueprint->dropIndex($index);
            }
        });
    }

    private function addIndex(Blueprint $table, array $columns, string $name): void
    {
        $existing = array_column(Schema::getIndexes($table->getTable()), 'name');
        if (! in_array($name, $existing, true)) {
            $table->index($columns, $name);
        }
    }
};