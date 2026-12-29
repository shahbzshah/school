<?php

use App\Models\SmSchool;
use App\Models\SmsTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddVersion700Migration extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $alter = static function (string $table, \Closure $callback): void {
            if (Schema::hasTable($table)) {
                Schema::table($table, $callback);
            }
        };

        $alter('student_attendance_bulks', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('student_attendance_bulks', 'student_record_id')) {
                $blueprint->integer('student_record_id')->after('student_id')->nullable();
            }
        });
        $alter('student_record_temporaries', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('student_record_temporaries', 'active_status')) {
                $blueprint->integer('active_status')->nullable();
            }
        });
        $alter('exam_merit_positions', function (Blueprint $blueprint): void {
            if (Schema::hasColumn('exam_merit_positions', 'grade')) {
                $blueprint->string('grade')->nullable()->change();
            }
        });
        $alter('sm_item_receives', function (Blueprint $blueprint): void {
            if (Schema::hasColumn('sm_item_receives', 'grand_total')) {
                $blueprint->float('grand_total')->nullable()->change();
            }
        });
        $alter('sm_item_receives', function (Blueprint $blueprint): void {
            if (Schema::hasColumn('sm_item_receives', 'total_quantity')) {
                $blueprint->float('total_quantity')->nullable()->change();
            }
        });
        $alter('sm_item_receives', function (Blueprint $blueprint): void {
            if (Schema::hasColumn('sm_item_receives', 'total_paid')) {
                $blueprint->float('total_paid')->nullable()->change();
            }
        });
        $alter('sm_item_receives', function (Blueprint $blueprint): void {
            if (Schema::hasColumn('sm_item_receives', 'total_due')) {
                $blueprint->float('total_due')->nullable()->change();
            }
        });
        $alter('sm_item_receive_children', function (Blueprint $blueprint): void {
            if (Schema::hasColumn('sm_item_receive_children', 'unit_price')) {
                $blueprint->float('unit_price')->nullable()->change();
            }
        });
        $alter('sm_item_receive_children', function (Blueprint $blueprint): void {
            if (Schema::hasColumn('sm_item_receive_children', 'quantity')) {
                $blueprint->float('quantity')->nullable()->change();
            }
        });
        $alter('sm_item_receive_children', function (Blueprint $blueprint): void {
            if (Schema::hasColumn('sm_item_receive_children', 'sub_total')) {
                $blueprint->float('sub_total')->nullable()->change();
            }
        });
        $alter('custom_sms_settings', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('custom_sms_settings', 'school_id')) {
                $blueprint->integer('school_id')->default(1);
            }
        });
        $alter('lesson_planners', function (Blueprint $blueprint): void {
            if (Schema::hasColumn('lesson_planners', 'topic_detail_id')) {
                $blueprint->integer('topic_detail_id')->nullable()->change();
            }
        });
        $alter('sm_item_sells', function (Blueprint $blueprint): void {
            if (Schema::hasColumn('sm_item_sells', 'grand_total')) {
                $blueprint->float('grand_total')->nullable()->change();
            }
        });
        $alter('sm_item_sells', function (Blueprint $blueprint): void {
            if (Schema::hasColumn('sm_item_sells', 'total_quantity')) {
                $blueprint->float('total_quantity')->nullable()->change();
            }
        });
        $alter('sm_item_sells', function (Blueprint $blueprint): void {
            if (Schema::hasColumn('sm_item_sells', 'total_paid')) {
                $blueprint->float('total_paid')->nullable()->change();
            }
        });
        $alter('sm_item_sells', function (Blueprint $blueprint): void {
            if (Schema::hasColumn('sm_item_sells', 'total_due')) {
                $blueprint->float('total_due')->nullable()->change();
            }
        });
        $alter('infix_module_managers', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('infix_module_managers', 'lang_type')) {
                $blueprint->integer('lang_type')->nullable();
            }
        });
        $alter('sm_exams', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('sm_exams', 'parent_id')) {
                $blueprint->integer('parent_id')->nullable()->default(0)->unsigned();
            }
        });
        $alter('fm_fees_transactions', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('fm_fees_transactions', 'total_paid_amount')) {
                $blueprint->string('total_paid_amount')->nullable();
            }
        });
        $alter('sm_class_sections', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('sm_class_sections', 'class_id') && ! Schema::hasColumn('sm_class_sections', 'section_id')) {
                $blueprint->index(['class_id', 'section_id']);
            }
        });
        $alter('sm_exam_types', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('sm_exam_types', 'parent_id')) {
                $blueprint->integer('parent_id')->nullable()->default(0)->unsigned();
            }
        });
        $alter('sm_student_certificates', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('sm_student_certificates', 'body_two')) {
                $blueprint->text('body_two')->nullable();
            }
        });
        $alter('sm_student_certificates', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('sm_student_certificates', 'certificate_no')) {
                $blueprint->text('certificate_no')->nullable();
            }
        });
        $alter('sm_student_certificates', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('sm_student_certificates', 'type')) {
                $blueprint->string('type')->nullable()->default('school');
            }
        });
    }

    public function down(): void
    {
        //
    }
}
