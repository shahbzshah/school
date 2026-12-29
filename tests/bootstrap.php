<?php
ini_set("memory_limit", "-1");

// Keep PHPUnit's provider manifests isolated from the application's shared cache.
// Laravel boots a fresh application repeatedly in one process, and parallel/long
// runs can otherwise race while replacing bootstrap/cache/services.php.
$testCacheDirectory = __DIR__.'/../storage/framework/testing-cache/'.getmypid();
if (! is_dir($testCacheDirectory)) {
    @mkdir($testCacheDirectory, 0755, true);
}
putenv('APP_SERVICES_CACHE=storage/framework/testing-cache/'.getmypid().'/services.php');
putenv('APP_PACKAGES_CACHE=storage/framework/testing-cache/'.getmypid().'/packages.php');

require __DIR__ . "/../vendor/autoload.php";

