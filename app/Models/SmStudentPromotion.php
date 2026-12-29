<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmStudentPromotion extends Model
{
    use \App\Models\Concerns\ScopedByTenant;
    public function student()
    {
        return $this->belongsTo(SmStudent::class, 'student_id', 'id');
    }

    public function class()
    {
        return $this->belongsTo(SmClass::class, 'previous_class_id', 'id');
    }
}

