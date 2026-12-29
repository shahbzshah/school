<?php

namespace Tests\Feature\Support;

use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ModuleRegistryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        ModuleRegistry::reset();
    }

    public function test_unknown_module_is_not_active(): void
    {
        $this->assertFalse(ModuleRegistry::isActive('ThisModuleDoesNotExist123'));
    }

    public function test_active_modules_returns_a_list_of_names(): void
    {
        $modules = ModuleRegistry::activeModules();

        $this->assertIsArray($modules);

        foreach ($modules as $module) {
            $this->assertIsString($module);
            $this->assertTrue(ModuleRegistry::isActive($module));
        }
    }

    public function test_dependencies_returns_an_array_for_any_module(): void
    {
        $this->assertIsArray(ModuleRegistry::dependencies('Saas'));
        $this->assertIsArray(ModuleRegistry::dependencies('ThisModuleDoesNotExist123'));
    }

    public function test_global_helper_delegates_to_registry(): void
    {
        $this->assertSame(
            ModuleRegistry::isActive('ThisModuleDoesNotExist123'),
            moduleStatusCheck('ThisModuleDoesNotExist123')
        );
    }

    public function test_reset_recomputes_statuses(): void
    {
        ModuleRegistry::isActive('Saas');
        ModuleRegistry::reset();

        $this->assertIsArray(ModuleRegistry::activeModules());
    }

    public function test_invalidate_clears_cached_module_data(): void
    {
        Cache::put('module_registry_modules', ['cached'], 60);

        ModuleRegistry::invalidate();

        $this->assertNotSame(['cached'], Cache::get('module_registry_modules'));
    }
}
