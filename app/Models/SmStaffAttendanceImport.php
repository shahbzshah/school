<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmStaffAttendanceImport extends Model
{
    use \App\Models\Concerns\ScopedByTenant;
    protected $fillable = ['attendence_date', 'in_time', 'out_time', 'attendance_type', 'notes', 'staff_id'];
}

