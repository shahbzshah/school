<?php

namespace App\Console\Commands;

use App\Services\Messaging\MessageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\StudentAbsentNotification\Entities\AbsentNotificationTimeSetup;

class SendAbsentNotification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'absent_notification:sms';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send sms for student absent';

    public function handle(MessageService $messages): int
    {
        date_default_timezone_set(timeZone());

        $currentTime = date('H:i');
        $date = date('Y-m-d');

        $setups = AbsentNotificationTimeSetup::where('active_status', 1)
            ->where('time_from', $currentTime)
            ->get();

        foreach ($setups as $setup) {
            $schoolId = (int) ($setup->school_id ?: 1);

            $isSchoolDay = DB::table('sm_subject_attendances')
                ->where('attendance_type', 'P')
                ->where('attendance_date', $date)
                ->where('school_id', $schoolId)
                ->exists();

            if (! $isSchoolDay) {
                continue;
            }

            $absentStudentIds = DB::table('sm_subject_attendances')
                ->where('attendance_type', 'A')
                ->where('attendance_date', $date)
                ->where('school_id', $schoolId)
                ->pluck('student_id')
                ->unique();

            foreach ($absentStudentIds as $studentId) {
                $student = DB::table('sm_students')
                    ->where('id', $studentId)
                    ->where('school_id', $schoolId)
                    ->first();

                if (! $student) {
                    continue;
                }

                $guardian = $student->parent_id
                    ? DB::table('sm_parents')
                        ->where('id', $student->parent_id)
                        ->where('school_id', $schoolId)
                        ->first()
                    : null;

                $phone = $student->mobile ?: ($guardian->guardians_mobile ?? null);
                if (! $phone) {
                    continue;
                }

                $studentName = trim(($student->first_name ?? '').' '.($student->last_name ?? ''))
                    ?: ($student->full_name ?? 'Student');

                $messages->absentAlert(
                    $schoolId,
                    $phone,
                    ['student_name' => $studentName, 'date' => $date],
                    (int) $student->id,
                    $guardian->guardians_name ?? $studentName
                );
            }
        }

        return self::SUCCESS;
    }
}
