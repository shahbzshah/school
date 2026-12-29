<?php

namespace App\Support;

use Nwidart\Modules\Laravel\LaravelFileRepository;

/**
 * Module repository that scans the Modules directory once per request.
 *
 * nwidart/laravel-modules 8.x calls scan() (glob + json_decode of every
 * module.json) on every all()/find() call when its cache is disabled. Each
 * module_path() call goes through find(), so a single page load triggered
 * ~130 full directory scans. This keeps the scan result for the lifetime of
 * the repository instance (one HTTP request under PHP-FPM), so newly uploaded
 * modules are still picked up on the next request.
 */
class MemoizedModuleRepository extends LaravelFileRepository
{
    private ?array $scanned = null;

    public function scan()
    {
        return $this->scanned ??= parent::scan();
    }

    public function find(string $name)
    {
        $module = parent::find($name);

        // A module installed earlier in this same request is not in the
        // memoized list yet: rescan once before giving up.
        if ($module === null && $this->scanned !== null) {
            $this->flushScan();
            $module = parent::find($name);
        }

        return $module;
    }

    public function flushScan(): void
    {
        $this->scanned = null;
    }
}
