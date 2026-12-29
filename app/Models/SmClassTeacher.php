<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmClassTeacher extends Model
{
    use HasFactory;
    use \App\Models\Concerns\ScopedByTenant;

    public function teacher()
    {
        return $this->belongsTo(SmStaff::class, 'teacher_id', 'id');
    }

    public function teacherClass()
    {
        return $this->belongsTo(SmAssignClassTeacher::class, 'assign_class_teacher_id', 'id');
    }
}

