<?php

namespace Tests\Unit\Helpers;

use Tests\TestCase;

class SaasHelpersTest extends TestCase
{
    public function test_get_var_reads_existing_json_file(): void
    {
        $data = getVar('defaults');

        $this->assertIsArray($data);
        $this->assertNotEmpty($data);
        $this->assertContains('assign_permissions', $data);
    }

    public function test_get_var_returns_empty_array_for_missing_file(): void
    {
        $this->assertSame([], getVar('this_list_does_not_exist_123'));
    }

    public function test_get_module_var_returns_empty_array_for_unknown_module(): void
    {
        $this->assertSame([], getModuleVar('ThisModuleDoesNotExist123', 'list'));
    }
}
