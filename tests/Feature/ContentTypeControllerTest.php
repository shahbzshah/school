<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Modules\DownloadCenter\Entities\ContentType;
use App\User;

class ContentTypeControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected array $validData;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validData = [
            'name' => 'Lecture Notes',
            'description' => 'PDF and DOC files for study',
        ];

        $this->user = User::factory()->create([
            'role_id' => 1,
        ]);

        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }
    public function test_index_page()
    {
        $content = new ContentType();
        $content->name = 'Assignments';
        $content->save();

        $response = $this->get(route('download-center.content-type'));

        $response->assertStatus(200);
        $response->assertSee('Assignments');
    }

    public function test_saves_valid_data()
    {
        $response = $this->post(route('download-center.content-type-save'), $this->validData);

        $response->assertRedirect(route('download-center.content-type'));
        $this->assertDatabaseHas('content_types', ['name' => 'Lecture Notes']);
    }

    public function test_save_without_name()
    {
        $response = $this->post(route('download-center.content-type-save'), [
            'description' => 'Missing name field',
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseMissing('content_types', ['description' => 'Missing name field']);
    }

    public function test_loads_edtest_page_with_valid_id()
    {
        $type = new ContentType();
        $type->name = 'Old Name';
        $type->save();

        $response = $this->get(route('download-center.content-type-edit', $type->id));

        $response->assertStatus(200);
        $response->assertSee('Old Name');
    }

    public function test_updates_valid_data()
    {
        $type = new ContentType();
        $type->name = 'Old Name';
        $type->save();

        $response = $this->post(route('download-center.content-type-update'), [
            'type_id' => $type->id,
            'name' => 'New Name',
            'description' => 'Updated description',
        ]);

        $response->assertRedirect(route('download-center.content-type'));
        $this->assertDatabaseHas('content_types', ['id' => $type->id, 'name' => 'New Name']);
    }

    public function test_update_without_name()
    {
        $type = new ContentType();
        $type->name = 'Assignments';
        $type->save();

        $response = $this->post(route('download-center.content-type-update'), [
            'type_id' => $type->id,
            'description' => 'Missing name field',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_deletes_valid_id()
    {
        $type = new ContentType();
        $type->name = 'Assignments';
        $type->save();

        $response = $this->get(route('download-center.content-type-delete', $type->id));

        $response->assertRedirect(route('download-center.content-type'));
        $this->assertDatabaseMissing('content_types', ['id' => $type->id]);
    }
}
