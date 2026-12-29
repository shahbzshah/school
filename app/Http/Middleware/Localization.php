<?php

namespace App\Http\Middleware;

use App\Support\ModuleRegistry;
use Carbon\Carbon;
use Closure;
use File;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class Localization
{
    /**
     * Translation cache TTL: 6 hours.
     *
     * The compiled payload is written to disk (storage/framework/cache/translations)
     * instead of relying on Cache::remember(). With CACHE_DRIVER=array every
     * remember() call is a guaranteed miss, so the previous implementation rebuilt
     * every core + module lang file on every request (~120ms of CPU). Reading a
     * single compiled file is <1ms.
     */
    private const TRANSLATION_CACHE_TTL_HOURS = 6;

    /**
     * Handle an incoming request.
     */
    public function handle($request, Closure $next)
    {
        if (Storage::exists('.app_installed') && Storage::get('.app_installed')) {
            $locale = getUserLanguage() ?: config('app.locale', 'en');
            App::setLocale($locale);

            // Make the compiled payload available to the current request through
            // the default cache store (views read it via cache('translations_'.$locale)).
            Cache::put(
                'translations_'.$locale,
                $this->compiledTranslations($locale),
                Carbon::now()->addHours(self::TRANSLATION_CACHE_TTL_HOURS)
            );

            // Timezone from generalSetting() — which itself uses Cache::remember (see Helper.php fix)
            $generalSettings = generalSetting();
            $timeZone = $generalSettings->timeZone->time_zone ?? 'Asia/Dhaka';
            date_default_timezone_set($timeZone);
        }

        return $next($request);
    }

    /**
     * Path of the compiled translations file for a locale.
     */
    public static function cachePath(string $locale): string
    {
        return storage_path('framework/cache/translations/'.$locale.'.json');
    }

    /**
     * Return the compiled translations JSON, rebuilding the file on miss/expiry.
     */
    private function compiledTranslations(string $locale): string
    {
        $path = self::cachePath($locale);

        if (is_file($path) && (time() - (int) filemtime($path)) < self::TRANSLATION_CACHE_TTL_HOURS * 3600) {
            $cached = file_get_contents($path);

            if ($cached !== false) {
                return $cached;
            }
        }

        $json = json_encode($this->getTranslations(), JSON_UNESCAPED_UNICODE);

        $dir = dirname($path);
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        @file_put_contents($path, $json, LOCK_EX);

        return $json;
    }

    /**
     * Build translation arrays for all active locales.
     * Only called on cache miss (once per 6-hour window).
     *
     * @return array<string, array{json: string, php: mixed}>
     */
    public function getTranslations(): array
    {
        $locales = ['en'];
        $userLang = getUserLanguage();

        if ($userLang !== null && $userLang !== 'en') {
            $locales[] = $userLang;
        }

        $translations = [];
        foreach ($locales as $locale) {
            $translations[$locale] = [
                'json' => $this->jsonTranslations($locale),
                'php' => $this->phpTranslations($locale),
            ];
        }

        return $translations;
    }

    /**
     * Collect translations from core + active module lang files.
     *
     * FIX: Uses ModuleRegistry::activeModules() instead of looping all modules
     * and calling moduleStatusCheck() on each (which was a DB + filesystem hit per module).
     */
    private function jsonTranslations(?string $locale): string
    {
        if ($locale === null) {
            $locale = 'en';
        }
        $files = glob(resource_path('lang/'.$locale.'/*.php')) ?: [];

        foreach (ModuleRegistry::activeModules() as $moduleName) {
            $moduleFiles = glob(module_path($moduleName).'/Resources/lang/'.$locale.'/*.php') ?: [];
            $files = array_merge($files, $moduleFiles);
        }

        $lang = [];
        foreach ($files as $file) {
            $fileName = basename($file, '.php');
            if ($fileName !== 'lang' && file_exists($file) && is_array(include $file)) {
                $lang = array_merge($lang, include $file);
            }
        }

        return json_encode($lang, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Load PHP translation arrays for a given locale.
     */
    private function phpTranslations(string $locale)
    {
        $path = resource_path('lang/'.$locale);

        if (! file_exists($path)) {
            return null;
        }

        return collect(File::allFiles($path))
            ->flatMap(fn ($file) => [$file->getBasename('.php') => trans($file->getBasename('.php'), [], $locale)])
            ;
    }
}
