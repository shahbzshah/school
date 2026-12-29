<?php

namespace App\Support;

use Illuminate\Cache\CacheManager;
use Illuminate\Config\Repository as Config;
use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Nwidart\Modules\Activators\FileActivator;
use Nwidart\Modules\Contracts\ActivatorInterface;
use Nwidart\Modules\Module;

/**
 * FileActivator replacement that writes modules_statuses.json atomically and
 * tolerates an empty/partially written status file.
 *
 * The vendor activator writes with a plain file_put_contents(), so a concurrent
 * request reading the file at that moment received an empty string, which made
 * json_decode() return null and FileActivator::readJson() throw a TypeError.
 * Writes now go through Filesystem::replace() (temp file + rename) and reads
 * fall back to an empty array instead of throwing.
 */
class SafeFileActivator implements ActivatorInterface
{
    private CacheManager $cache;

    private Filesystem $files;

    private Config $config;

    private string $cacheKey;

    private int $cacheLifetime;

    /** @var array<string,bool> */
    private array $modulesStatuses;

    private string $statusesFile;

    public function __construct(Container $app)
    {
        $this->cache = $app['cache'];
        $this->files = $app['files'];
        $this->config = $app['config'];
        $this->statusesFile = (string) $this->config('statuses-file');
        $this->cacheKey = (string) $this->config('cache-key');
        $this->cacheLifetime = (int) $this->config('cache-lifetime');
        $this->modulesStatuses = $this->getModulesStatuses();
    }

    public function getStatusesFilePath(): string
    {
        return $this->statusesFile;
    }

    public function reset(): void
    {
        if ($this->files->exists($this->statusesFile)) {
            $this->files->delete($this->statusesFile);
        }

        $this->modulesStatuses = [];
        $this->flushCache();
    }

    public function enable(Module $module): void
    {
        $this->setActiveByName($module->getName(), true);
    }

    public function disable(Module $module): void
    {
        $this->setActiveByName($module->getName(), false);
    }

    public function hasStatus(Module $module, bool $status): bool
    {
        if (! isset($this->modulesStatuses[$module->getName()])) {
            return $status === false;
        }

        return $this->modulesStatuses[$module->getName()] === $status;
    }

    public function setActive(Module $module, bool $active): void
    {
        $this->setActiveByName($module->getName(), $active);
    }

    public function setActiveByName(string $name, bool $active): void
    {
        $this->modulesStatuses[$name] = $active;
        $this->writeJson();
        $this->flushCache();
    }

    public function delete(Module $module): void
    {
        if (! isset($this->modulesStatuses[$module->getName()])) {
            return;
        }

        unset($this->modulesStatuses[$module->getName()]);
        $this->writeJson();
        $this->flushCache();
    }

    private function writeJson(): void
    {
        $json = json_encode($this->modulesStatuses, JSON_PRETTY_PRINT);

        if ($json === false) {
            return;
        }

        $this->files->replace($this->statusesFile, $json);
    }

    /**
     * @return array<string,bool>
     */
    private function readJson(): array
    {
        if (! $this->files->exists($this->statusesFile)) {
            return [];
        }

        $contents = $this->files->get($this->statusesFile);

        if (! is_string($contents) || trim($contents) === '') {
            return [];
        }

        $decoded = json_decode($contents, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<string,bool>
     */
    private function getModulesStatuses(): array
    {
        if (! $this->config->get('modules.cache.enabled')) {
            return $this->readJson();
        }

        $cached = $this->cache->remember($this->cacheKey, $this->cacheLifetime, function () {
            return $this->readJson();
        });

        return is_array($cached) ? $cached : [];
    }

    private function config(string $key, $default = null)
    {
        return $this->config->get('modules.activators.file.'.$key, $default);
    }

    private function flushCache(): void
    {
        $this->cache->forget($this->cacheKey);
    }
}
