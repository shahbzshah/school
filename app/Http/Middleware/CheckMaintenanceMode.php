<?php

namespace App\Http\Middleware;

use App\Models\MaintenanceSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    protected $except = [
        'login', 'login/*', 'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        // Demo/license mode does not create the installer hand-off file; the
        // service package requires it to allow the database step.
        if ($request->is('install/*') && ! Storage::exists('.temp_app_installed')) {
            Storage::put('.temp_app_installed', 'installed');
        }

        $c = Storage::exists('.app_installed') ? Storage::get('.app_installed') : false;
        if (! $c) {
            return $next($request);
        }

        if (auth()->user() && auth()->user()->is_administrator === 'yes') {
            return $next($request);
        }

        if ($this->inExceptArray($request)) {
            return $next($request);
        }

        $school = SaasSchool();
        $schoolId = optional($school)->id ?? 1;

        // OPTIMIZED: Cache maintenance setting per school for 5 minutes instead of querying DB every request.
        // Invalidated via CacheInvalidationHelper::clearMaintenanceSetting($schoolId) on update.
        $setting = Cache::remember('maintenance_setting_'.$schoolId, 300, fn () => MaintenanceSetting::where('school_id', $schoolId)->first());

        if ($setting && $setting->maintenance_mode) {
            $applicableFor = array_map('strval', (array) $setting->applicable_for);

            if (auth()->check()) {
                $check = in_array((string) auth()->user()->role_id, $applicableFor, true);
            } else {
                $check = in_array('front', $applicableFor, true);
            }

            if ($check) {
                abort(503);
            }
        }

        return $next($request);
    }

    protected function inExceptArray($request): bool
    {
        foreach ($this->except as $except) {
            if ($except !== '/') {
                $except = trim($except, '/');
            }

            if ($request->fullUrlIs($except) || $request->is($except)) {
                return true;
            }
        }

        return false;
    }
}
