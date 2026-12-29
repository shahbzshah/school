<?php

namespace Database\Seeders;

use App\Models\SmAcademicYear;
use App\Models\SmSchool;
use Database\Seeders\Academics\SmAssignClassTeacherTableSeeder;
use Database\Seeders\Academics\SmAssignSubjectsTableSeeder;
use Database\Seeders\Academics\SmClassesTableSeeder;
use Database\Seeders\Academics\SmClassRoomsTableSeeder;
use Database\Seeders\Academics\SmClassRoutineUpdatesTableSeeder;
use Database\Seeders\Academics\SmSectionsTableSeeder;
use Database\Seeders\Academics\SmSubjectsTableSeeder;
use Database\Seeders\Accounts\SmBankAccountsTableSeeder;
use Database\Seeders\Accounts\SmExpenseHeadsTableSeeder;
use Database\Seeders\Accounts\SmIncomeHeadsTableSeeder;
use Database\Seeders\Admin\ExpertTeacherSeeder;
use Database\Seeders\Admin\SmComplaintsTableSeeder;
use Database\Seeders\Admin\SmContactMessagesTableSeeder;
use Database\Seeders\Admin\SmPostalDispatchTableSeeder;
use Database\Seeders\Admin\SmPostalReceiveTableSeeder;
use Database\Seeders\Admin\SmVisitorsTableSeeder;
use Database\Seeders\Communicate\SmEmailSmsLogsTableSeeder;
use Database\Seeders\Communicate\SmNoticeBoardTableSeeder;
use Database\Seeders\Communicate\SmSendMessageTableSeeder;
use Database\Seeders\Communicate\SmSmTodoTableSeeder;
use Database\Seeders\Dormitory\SmDormitoryListsTableSeeder;
use Database\Seeders\Dormitory\SmRoomListsTableSeeder;
use Database\Seeders\Dormitory\SmRoomTypesTableSeeder;
use Database\Seeders\Exam\SmExamAttendancesTableSeeder;
use Database\Seeders\Exam\SmExamMarksRegistersTableSeeder;
use Database\Seeders\Exam\SmExamSchedulesTableSeeder;
use Database\Seeders\Exam\SmExamTypesTableSeeder;
use Database\Seeders\Fees\SmFeesAssignDiscountTableSeeder;
use Database\Seeders\Fees\SmFeesAssignTableSeeder;
use Database\Seeders\Fees\SmFeesCarryForwardTableSeeder;
use Database\Seeders\Fees\SmFeesDiscountTableSeeder;
use Database\Seeders\Fees\SmFeesGroupsTableSeeder;
use Database\Seeders\Fees\SmFeesPaymentTableSeeder;
use Database\Seeders\FrontendCMS\FrontAcademicCalendarSeeder;
use Database\Seeders\FrontendCMS\FrontClassRoutineSeeder;
use Database\Seeders\FrontendCMS\FrontExamRoutineSeeder;
use Database\Seeders\FrontendCMS\SmCourseTableSeeder;
use Database\Seeders\FrontendCMS\SmEventTableSeeder;
use Database\Seeders\FrontendCMS\SmNewsSeeder;
use Database\Seeders\FrontendCMS\SmPhotoGalleryTableSeeder;
use Database\Seeders\FrontendCMS\SpeechSliderTableSeeder;
use Database\Seeders\FrontSettings\SmBackgroundSettingsTableSeeder;
use Database\Seeders\FrontSettings\SmFrontendPermissionTableSeeder;
use Database\Seeders\HomeWork\SmHomeworksTableSeeder;
use Database\Seeders\HomeWork\SmHomeworkStudentsTableSeeder;
use Database\Seeders\HumanResources\SmDesignationsTableSeeder;
use Database\Seeders\HumanResources\StaffsTableSeeder;
use Database\Seeders\Inventory\SmItemCategoriesTableSeeder;
use Database\Seeders\Inventory\SmItemStoreTableSeeder;
use Database\Seeders\Inventory\SmSupplierTableSeeder;
use Database\Seeders\Leave\SmLeaveTypesTableSeeder;
use Database\Seeders\Lesson\SmLessonPlansTableSeeder;
use Database\Seeders\Lesson\SmLessonsTableSeeder;
use Database\Seeders\Lesson\SmTopicsTableSeeder;
use Database\Seeders\OnlineExam\SmOnlineExamTableSeeder;
use Database\Seeders\OnlineExam\SmQuestionGroupsTableSeeder;
use Database\Seeders\Student\SmOptionSubjectTableSeeder;
use Database\Seeders\Student\SmStudentCategoriesTableSeeder;
use Database\Seeders\Student\SmStudentGroupTableSeeder;
use Database\Seeders\SystemSettings\SmHolidayTableSeeder;
use Database\Seeders\Transport\SmAssignVehiclesTableSeeder;
use Database\Seeders\Transport\SmRoutesTableSeeder;
use Database\Seeders\Transport\SmVehiclesTableSeeder;
use Database\Seeders\UploadContent\SmUploadContentTableSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Fees\Database\Seeders\FmFeesInvoiceTableSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->seedDefaultRoles();

        if (moduleStatusCheck('Saas')) {
            $this->runSeed(SmSchoolSeeder::class);
        }
        $schools = SmSchool::query()->get();

        foreach ($schools as $school) {
            $params = [];
            $params['school_id'] = $school->id;

            $this->runSeed(SmNewsSeeder::class, array_merge($params, ['count' => 4]));

            $this->runSeed(SmVisitorsTableSeeder::class, array_merge($params, ['count' => 10]));

            $this->runSeed(SmDesignationsTableSeeder::class, array_merge($params, ['count' => 5]));
            $this->runSeed(SmVehiclesTableSeeder::class, array_merge($params, ['count' => 5]));

            // $this->runSeed(SmAcademicYearsTableSeeder::class, array_merge($params, ['count' => 1]));

            $this->runSeed(SmExpenseHeadsTableSeeder::class, array_merge($params, ['count' => 10]));
            $this->runSeed(SmIncomeHeadsTableSeeder::class, array_merge($params, ['count' => 10]));
            $this->runSeed(SmBankAccountsTableSeeder::class, array_merge($params, ['count' => 10]));
            //            $this->runSeed(SmBookCategoriesTableSeeder::class, array_merge($params, ['count' => 10]));
            $this->runSeed(SmContactMessagesTableSeeder::class, array_merge($params, ['count' => 10]));
            $this->runSeed(SmDormitoryListsTableSeeder::class, array_merge($params, ['count' => 7]));
            $this->runSeed(SmRoomTypesTableSeeder::class, array_merge($params, ['count' => 6]));
            $this->runSeed(SmRoomListsTableSeeder::class, array_merge($params, ['count' => 10]));

            $this->runSeed(SmStudentCategoriesTableSeeder::class, array_merge($params, ['count' => 6]));

            $this->runSeed(StaffsTableSeeder::class, array_merge($params, ['count' => 5]));
            $parameter = ['school_id' => $school->id, 'count' => 4];
            $this->runSeed(ExpertTeacherSeeder::class, $parameter);
            $this->runSeed(SmBackgroundSettingsTableSeeder::class, array_merge($params, ['count' => 2]));
            $this->runSeed(SmFrontendPermissionTableSeeder::class, array_merge($params, ['count' => 2]));
            $this->runSeed(SmPhotoGalleryTableSeeder::class, array_merge($params, ['count' => 4]));
            $this->runSeed(SpeechSliderTableSeeder::class, array_merge($params, ['count' => 3]));
            $this->runSeed(SmEventTableSeeder::class, array_merge($params, ['count' => 4]));
            $this->runSeed(SmCourseTableSeeder::class, array_merge($params, ['count' => 2]));

            $academicYears = SmAcademicYear::where('school_id', $school->id)->get();
            Log::info('Academic Years Count: '.count($academicYears).' for School ID: '.$school->id);

            foreach ($academicYears as $academicYear) {
                $params['academic_id'] = $academicYear->id;
                $this->runSeed(SmStudentGroupTableSeeder::class, array_merge($params, ['count' => 6]));
                $this->runSeed(SmSectionsTableSeeder::class, array_merge($params, ['count' => config('app.demo_seed_fast') ? 2 : 5]));

                $this->runSeed(SmSubjectsTableSeeder::class, array_merge($params, ['count' => 10]));
                $this->runSeed(SmClassesTableSeeder::class, array_merge($params, ['count' => 1]));

                $this->runSeed(FrontAcademicCalendarSeeder::class, array_merge($params, ['count' => 5]));
                $this->runSeed(FrontClassRoutineSeeder::class, array_merge($params, ['count' => 5]));

                // $this->runSeed(SmStudentAttendanceTableSeeder::class, array_merge($params, ['count' => 10]));

                $this->runSeed(SmRoutesTableSeeder::class, array_merge($params, ['count' => 10]));
                $this->runSeed(SmClassRoomsTableSeeder::class, array_merge($params, ['count' => 10]));
                $this->runSeed(SmComplaintsTableSeeder::class, array_merge($params, ['count' => 10]));
                $this->runSeed(SmComplaintsTableSeeder::class, array_merge($params, ['count' => 10]));
                $this->runSeed(SmEmailSmsLogsTableSeeder::class, array_merge($params, ['count' => 10]));

                if (! config('app.demo_seed_fast')) {
                    $this->runSeed(SmExamTypesTableSeeder::class, array_merge($params, ['count' => 3]));
                }
                // $this->runSeed(SmStaffAttendancesTableSeeder::class, array_merge($params, ['count' => 1]));
                $this->runSeed(SmAssignSubjectsTableSeeder::class, array_merge($params, ['count' => 1]));
                $this->runSeed(SmAssignVehiclesTableSeeder::class, array_merge($params, ['count' => 1]));
                $this->runSeed(SmClassRoutineUpdatesTableSeeder::class, array_merge($params, ['count' => 1]));

                if (! config('app.demo_seed_fast')) {
                    $this->runSeed(SmExamSchedulesTableSeeder::class, array_merge($params, ['count' => 1]));
                    $this->runSeed(SmExamAttendancesTableSeeder::class, array_merge($params, ['count' => 1]));
                    $this->runSeed(SmExamMarksRegistersTableSeeder::class, array_merge($params, ['count' => 1]));
                }

                $this->runSeed(SmFeesGroupsTableSeeder::class, array_merge($params, ['count' => 5]));

                $this->runSeed(SmFeesDiscountTableSeeder::class, array_merge($params, ['count' => 5]));
                $this->runSeed(SmFeesAssignDiscountTableSeeder::class, array_merge($params, ['count' => 5]));
                $this->runSeed(SmFeesAssignTableSeeder::class, array_merge($params, ['count' => 5]));
                $this->runSeed(SmFeesPaymentTableSeeder::class, array_merge($params, ['count' => 5]));
                $this->runSeed(SmFeesCarryForwardTableSeeder::class, array_merge($params, ['count' => 5]));

                // if (class_exists(FmFeesInvoiceTableSeeder::class)) {
                //     $this->runSeed(FmFeesIn::class, array_merge($params, ['count' => 5]));
                // }

                $this->runSeed(SmLeaveTypesTableSeeder::class, array_merge($params, ['count' => 5]));

                $this->runSeed(SmLessonsTableSeeder::class, array_merge($params, ['count' => 5]));
                $this->runSeed(SmTopicsTableSeeder::class, array_merge($params, ['count' => 5]));
                $this->runSeed(SmLessonPlansTableSeeder::class, array_merge($params, ['count' => 5]));

                if (! config('app.demo_seed_fast')) {
                    $this->runSeed(SmHomeworksTableSeeder::class, array_merge($params, ['count' => 5]));
                                    $this->runSeed(SmHomeworkStudentsTableSeeder::class, array_merge($params, ['count' => 5]));
                }

                $this->runSeed(SmItemCategoriesTableSeeder::class, array_merge($params, ['count' => 5]));
                $this->runSeed(SmItemStoreTableSeeder::class, array_merge($params, ['count' => 5]));
                $this->runSeed(SmSupplierTableSeeder::class, array_merge($params, ['count' => 5]));

                if (! config('app.demo_seed_fast')) {
                    $this->runSeed(SmQuestionGroupsTableSeeder::class, array_merge($params, ['count' => 5]));
                    $this->runSeed(SmQuestionGroupsTableSeeder::class, array_merge($params, ['count' => 5]));
                    $this->runSeed(SmOnlineExamTableSeeder::class, array_merge($params, ['count' => 5]));
                }

                $this->runSeed(SmHolidayTableSeeder::class, array_merge($params, ['count' => 5]));
                $this->runSeed(SmNoticeBoardTableSeeder::class, array_merge($params, ['count' => 5]));
                $this->runSeed(SmPostalDispatchTableSeeder::class, array_merge($params, ['count' => 5]));
                $this->runSeed(SmPostalReceiveTableSeeder::class, array_merge($params, ['count' => 5]));
                $this->runSeed(SmSendMessageTableSeeder::class, array_merge($params, ['count' => 5]));

                if (! config('app.demo_seed_fast')) {
                    $this->runSeed(SmUploadContentTableSeeder::class, array_merge($params, ['count' => 20]));
                }

                // $this->runSeed(SmStudentCertificateTableSeeder::class, array_merge($params, ['count' => 5]));
                $this->runSeed(SmSmTodoTableSeeder::class, array_merge($params, ['count' => 5]));
                $this->runSeed(SmOptionSubjectTableSeeder::class, array_merge($params, ['count' => 5]));
                $this->runSeed(SmAssignClassTeacherTableSeeder::class, array_merge($params, ['count' => 5]));

                $this->runSeed(FrontExamRoutineSeeder::class, array_merge($params, ['count' => 5]));

                //                $this->runSeed(DemoDataSeeder::class, array_merge($params, ['count' => 5]));
            }
        }
        // if (moduleStatusCheck('QRCodeAttendance')) {
        //     $this->runSeed(\Modules\QRCodeAttendance\Database\Seeders\QRCodeAttendanceDatabaseSeeder::class);
        // }
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

    }

    private function seedDefaultRoles(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('infix_roles')) {
            return;
        }

        $roles = [
            1 => 'Super admin', 2 => 'Student', 3 => 'Parents', 4 => 'Teacher', 5 => 'Admin',
            6 => 'Accountant', 7 => 'Receptionist', 8 => 'Librarian', 9 => 'Driver',
        ];

        foreach ($roles as $id => $name) {
            \Illuminate\Support\Facades\DB::table('infix_roles')->updateOrInsert(
                ['id' => $id],
                [
                    'name' => $name,
                    'type' => 'System',
                    'active_status' => 1,
                    'is_saas' => 0,
                    'school_id' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('roles')) {
            foreach ($roles as $id => $name) {
                \Illuminate\Support\Facades\DB::table('roles')->updateOrInsert(
                    ['id' => $id],
                    ['name' => $name, 'type' => 'System', 'active_status' => 1, 'school_id' => 1, 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }

    private function runSeed(string $class, array $params = []): void
    {
        $this->seedLog('seeder_running', $class);

        try {
            $this->callWith($class, $params);
            $this->seedLog('seeder_done', $class);
        } catch (\Throwable $e) {
            $this->seedLog('seeder_failed', $class.' | '.$e->getMessage());

            throw $e;
        }
    }

    private function seedLog(string $step, string $message): void
    {
        try {
            \Illuminate\Support\Facades\File::append(
                storage_path('logs/install.log'),
                '['.date('c').'] '.$step.': '.$message.PHP_EOL
            );
            \Illuminate\Support\Facades\Storage::put('.install_step', $step.': '.$message);
        } catch (\Throwable $e) {
            // logging must never break seeding
        }
    }
}