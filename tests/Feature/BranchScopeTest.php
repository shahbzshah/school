<?php

namespace Tests\Feature;

use App\Support\BranchContext;
use App\Support\BranchSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use App\User;

class BranchScopedItem extends Model
{
    protected $table = 'branch_scope_items';

    public $timestamps = false;

    protected $guarded = [];
}

class BranchScopedExcludedItem extends Model
{
    protected $table = 'branch_scope_excluded';

    public $timestamps = false;

    protected $guarded = [];
}

class BranchScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'branch.scope_enabled' => true,
            'branch.assume_active' => true,
            'branch.except_tables' => ['branch_scope_excluded'],
            'branch.except_models' => [],
        ]);

        BranchContext::reset();
        BranchSchema::flush();

        foreach (['branch_scope_items', 'branch_scope_excluded'] as $table) {
            Schema::dropIfExists($table);
            Schema::create($table, function ($blueprint): void {
                $blueprint->increments('id');
                $blueprint->unsignedBigInteger('branch_id')->nullable();
                $blueprint->string('name')->nullable();
            });
        }

        Schema::dropIfExists('branches');
        Schema::create('branches', function ($blueprint): void {
            $blueprint->increments('id');
            $blueprint->unsignedBigInteger('school_id');
            $blueprint->string('branch_name');
        });
        DB::table('branches')->insert([
            ['id' => 1, 'school_id' => 1, 'branch_name' => 'Default'],
            ['id' => 2, 'school_id' => 1, 'branch_name' => 'Branch 2'],
        ]);

        BranchScopedItem::insert([
            ['id' => 1, 'branch_id' => 1, 'name' => 'b1'],
            ['id' => 2, 'branch_id' => 2, 'name' => 'b2'],
            ['id' => 3, 'branch_id' => null, 'name' => 'shared-null'],
            ['id' => 4, 'branch_id' => 0, 'name' => 'shared-zero'],
        ]);

        BranchScopedExcludedItem::insert([
            ['id' => 1, 'branch_id' => 1, 'name' => 'x1'],
            ['id' => 2, 'branch_id' => 2, 'name' => 'x2'],
        ]);

        BranchSchema::flush();
        BranchContext::reset();
    }

    protected function tearDown(): void
    {
        BranchContext::reset();
        BranchSchema::flush();

        parent::tearDown();
    }

    private function user(int $roleId, $branchId = null): User
    {
        $user = new User;
        $user->role_id = $roleId;
        $user->branch_id = $branchId;
        $user->school_id = 1;

        return $user;
    }

    public function test_scope_offline_when_module_inactive(): void
    {
        config(['branch.assume_active' => false]);
        BranchContext::reset();

        Auth::setUser($this->user(2, 1));

        $this->assertFalse(BranchContext::enabled());
        $this->assertSame([1, 3, 4], BranchScopedItem::query()->orderBy('id')->pluck('id')->all());

        Auth::setUser($this->user(1));
        BranchContext::reset();

        $this->assertSame([1, 3, 4], BranchScopedItem::query()->orderBy('id')->pluck('id')->all());
    }

    public function test_branchwise_query_builder_shows_default_and_unassigned_when_module_inactive(): void
    {
        config(['branch.assume_active' => false]);
        BranchContext::reset();

        Auth::setUser($this->user(1));

        $ids = branchWise(DB::table('branch_scope_items')->orderBy('id'))->pluck('id')->all();

        $this->assertSame([1, 3, 4], $ids);
    }

    public function test_non_admin_sees_own_branch_plus_shared_rows(): void
    {
        Auth::setUser($this->user(2, 1));

        $ids = BranchScopedItem::query()->orderBy('id')->pluck('id')->all();

        $this->assertSame([1, 3, 4], $ids);
    }

    public function test_admin_sees_all_branches(): void
    {
        Auth::setUser($this->user(1, 1));

        $this->assertSame(4, BranchScopedItem::query()->count());
    }

    public function test_multiple_branches_via_request_input(): void
    {
        Auth::setUser($this->user(2, 1));

        $this->app['request']->merge(['branch_id' => [1, 2]]);
        BranchContext::reset();

        $this->assertSame([1, 2, 3, 4], BranchScopedItem::query()->orderBy('id')->pluck('id')->all());
    }

    public function test_excluded_table_is_not_filtered(): void
    {
        Auth::setUser($this->user(2, 1));

        $this->assertSame(2, BranchScopedExcludedItem::query()->count());
    }

    public function test_branch_schema_missing_respects_except_list(): void
    {
        config(['branch.except_tables' => ['branch_scope_missing_skip']]);
        BranchContext::reset();
        BranchSchema::flush();

        Schema::dropIfExists('branch_scope_missing_skip');
        Schema::create('branch_scope_missing_skip', function ($blueprint): void {
            $blueprint->increments('id');
        });

        $missing = BranchSchema::missingTables();

        $this->assertNotContains('branch_scope_missing_skip', $missing);
        $this->assertNotContains('branch_scope_excluded', $missing);
    }

    public function test_context_id_resolution_priority(): void
    {
        $this->assertNull(BranchContext::ids());

        Auth::setUser($this->user(2, 5));
        BranchContext::reset();
        $this->assertSame([5], BranchContext::ids());

        Auth::setUser($this->user(1, 5));
        BranchContext::reset();
        $this->assertNull(BranchContext::ids());
    }
}
