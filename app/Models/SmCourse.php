<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmCourse extends Model
{
    use HasFactory;
    use \App\Models\Concerns\FlushesFrontendCache;
    use \App\Models\Concerns\ScopedByTenant;

    public function courseCategory()
    {
        return $this->belongsTo(SmCourseCategory::class, 'category_id', 'id')->withDefault();
    }
}


