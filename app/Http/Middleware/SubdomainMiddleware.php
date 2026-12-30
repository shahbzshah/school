<?php

namespace App\Http\Middleware;

use App\Models\SmCustomLink;
use App\Models\SmFrontendPersmission;
use App\Models\SmHeaderMenuManager;
use App\Models\SmSocialMediaIcon;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Spatie\Valuestore\Valuestore;

class SubdomainMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return mixed
     */
    public function handle($request, Closure $next)
    {

        // Fresh branch resolution per request (statics survive under Octane).
        \App\Support\BranchContext::reset();

        $school = SaasSchool();

  

        if (! $school) {
            app()->scoped('general_settings', function () {
                return generalSetting();
            });

            return $next($request);
        }

        // Tenant isolation: a signed-in user may only use their own school's host.
        if (Auth::check() && (int) Auth::user()->school_id !== (int) $school->id) {
            Auth::logout();
            abort(403, 'This account does not belong to this school.');
        }

        Session::put('domain', $school->domain ?? 'localhost');
        app()->forgetInstance('school');
        app()->instance('school', $school);

        $settings_prefix = Str::lower(str_replace(' ', '_', $school->domain ?? 'localhost'));
        $chat_settings = storage_path('app/chat/'.$settings_prefix.'_settings.json');
        if (! file_exists($chat_settings)) {
            copy(storage_path('app/chat/default_settings.json'), $chat_settings);
        }

        app()->scoped('general_settings', function () use ($chat_settings): Valuestore {
            return Valuestore::make($chat_settings);
        });
        if (! $request->is('api/*')) {
            view()->composer('frontEnd.home.front_master', function ($view) use ($school): void {

                if (activeTheme() && activeTheme() === 'edulia') {
                    $menus = SmHeaderMenuManager::with('childs')->when(activeTheme(), function ($q): void {
                        $q->where('theme', activeTheme());
                    })->when(activeTheme() === null, function ($q): void {
                        $q->where('theme', 'default');
                    })->whereNull('parent_id')->where('school_id', app('school')->id)->orderBy('position')->get();
                } else {
                    $menus = SmHeaderMenuManager::with('childs')->where('theme', 'default')->whereNull('parent_id')->where('school_id', app('school')->id)->orderBy('position')->get();
                }

                $data = [
                    'social_permission' => SmFrontendPersmission::where('name', 'Social Icons')->where('parent_id', 1)->where('is_published', 1)->where('school_id', app('school')->id)->first(),
                    'menus' => $menus,
                    'custom_link' => SmCustomLink::where('school_id', app('school')->id)->first(),
                    'social_icons' => SmSocialMediaIcon::where('school_id', app('school')->id)->where('status', 1)->get(),
                    'school' => $school,
                ];

                $view->with($data);

            });

            config(['broadcasting.default' => saasEnv('chatting_method')]);
            config(['broadcasting.connections.pusher.key' => saasEnv('pusher_app_key')]);
            config(['broadcasting.connections.pusher.secret' => saasEnv('pusher_app_secret')]);
            config(['broadcasting.connections.pusher.app_id' => saasEnv('pusher_app_id')]);
            config(['broadcasting.connections.pusher.options.cluster' => saasEnv('pusher_app_cluster')]);
        }

        return $next($request);
    }
}
