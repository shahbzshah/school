<?php

namespace App\Models;

use App\Scopes\ActiveStatusSchoolScope;
use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmAcademicYear extends Model
{
    use HasFactory;
    use \App\Models\Concerns\ScopedByTenant;

    public static function API_ACADEMIC_YEAR($school_id)
    {
        static $cache = [];

        if (array_key_exists($school_id, $cache)) {
            return $cache[$school_id];
        }

        try {
            $settings = SmGeneralSettings::where('school_id', $school_id)->first();
//            if (moduleStatusCheck('University')) {
//                return $settings->un_academic_id;
//            }

            return $cache[$school_id] = $settings->session_id;
        } catch (Exception $exception) {
            return $cache[$school_id] = 1;
        }

    }

    public static function SINGLE_SCHOOL_API_ACADEMIC_YEAR()
    {
        static $resolved = false;
        static $cached = null;

        if ($resolved) {
            return $cached;
        }

        try {
            $settings = SmGeneralSettings::where('school_id', 1)->first();
//            if (moduleStatusCheck('University')) {
//                return $settings->un_academic_id;
//            }

            $cached = $settings->session_id;

        } catch (Exception $exception) {
            $cached = 1;
        }

        $resolved = true;

        return $cached;
    }

    public function scopeActive($query)
    {

        return $query->where('active_status', 1);
    }

    protected static function boot()
    {
        parent::boot();

        return static::addGlobalScope(new ActiveStatusSchoolScope);
    }
}

