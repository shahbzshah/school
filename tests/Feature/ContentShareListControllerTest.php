<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmStudent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Modules\DownloadCenter\Entities\Content;
use Modules\DownloadCenter\Entities\ContentShareList;

class ContentShareListControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role_id' => 1]);
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    public function test_can_save_group_share_when_required_fields_present()
    {
        $sampleContentId = 1;

        $data = [
            'title' => 'Group Share',
            'shareDate' => now()->toDateString(),
            'validUpto' => now()->addDay()->toDateString(),
            'content_ids' => [$sampleContentId],
            'selectTab' => 'G',
            'role' => [2],
        ];

        $response = $this->post(route('download-center.content-share-list-save'), $data);

        $response->assertStatus(200);
        $this->assertDatabaseHas('content_share_lists', ['title' => 'Group Share']);
    }

    public function test_fails_to_save_group_share_without_required_role()
    {
        $sampleContentId = 1;

        $data = [
            'title' => 'Group Share',
            'shareDate' => now()->toDateString(),
            'validUpto' => now()->addDay()->toDateString(),
            'content_ids' => [$sampleContentId],
            'selectTab' => 'G',
        ];

        $response = $this->post(route('download-center.content-share-list-save'), $data);

        $response->assertStatus(302);
        $response->assertSessionHasErrors();
    }

    public function test_can_save_individual_share_when_required_fields_present()
    {
        $sampleContentId = 1;
        $otherUser = User::factory()->create();

        $data = [
            'title' => 'Individual Share',
            'shareDate' => now()->toDateString(),
            'validUpto' => now()->addDay()->toDateString(),
            'content_ids' => [$sampleContentId],
            'selectTab' => 'I',
            'individual_content_user' => [$otherUser->id],
            'role_id' => $otherUser->id,
        ];

        $response = $this->post(route('download-center.content-share-list-save'), $data);

        $response->assertStatus(200);
        $this->assertDatabaseHas('content_share_lists', ['title' => 'Individual Share']);
    }

    public function test_fails_to_save_individual_share_without_user()
    {
        $sampleContentId = 1;

        $data = [
            'title' => 'Individual Share',
            'shareDate' => now()->toDateString(),
            'validUpto' => now()->addDay()->toDateString(),
            'content_ids' => [$sampleContentId],
            'selectTab' => 'I',
        ];

        $response = $this->post(route('download-center.content-share-list-save'), $data);

        $response->assertStatus(302);
        $response->assertSessionHasErrors();
    }

    public function test_can_save_class_share_when_required_fields_present()
    {
        $sampleContentId = 1;
        $class = SmClass::factory()->create();
        $section = SmSection::factory()->create();

        $data = [
            'title' => 'Class Share',
            'shareDate' => now()->toDateString(),
            'validUpto' => now()->addDay()->toDateString(),
            'content_ids' => [$sampleContentId],
            'selectTab' => 'C',
            'class_id' => $class->id,
            'section_ids' => [$section->id],
        ];

        $response = $this->post(route('download-center.content-share-list-save'), $data);

        $response->assertStatus(200);
        $this->assertDatabaseHas('content_share_lists', ['title' => 'Class Share']);
    }

    public function test_fails_to_save_class_share_without_class()
    {
        $sampleContentId = 1;

        $data = [
            'title' => 'Class Share',
            'shareDate' => now()->toDateString(),
            'validUpto' => now()->addDay()->toDateString(),
            'content_ids' => [$sampleContentId],
            'selectTab' => 'C',
        ];

        $response = $this->post(route('download-center.content-share-list-save'), $data);

        $response->assertStatus(302);
        $response->assertSessionHasErrors();
    }

    public function test_can_generate_public_url()
    {
        $sampleContentId = 1;

        $data = [
            'title' => 'Public Link',
            'shareDate' => now()->toDateString(),
            'validUpto' => now()->addDay()->toDateString(),
            'content_ids' => [$sampleContentId],
        ];

        $response = $this->post(route('download-center.content-generate-url-save'), $data);

        $response->assertStatus(200);
        $this->assertDatabaseHas('content_share_lists', ['title' => 'Public Link']);
    }

    public function test_can_view_shared_content_modal()
    {
        $sampleContentId = 1;

        $share = new ContentShareList();
        $share->title = 'View Test';
        $share->share_date = now()->toDateString();
        $share->valid_upto = now()->addDay()->toDateString();
        $share->content_ids = [$sampleContentId];
        $share->send_type = 'G';
        $share->gr_role_ids = [1];
        $share->shared_by = $this->user->id;
        $share->save();

        $response = $this->get(route('download-center.content-view-link-modal', $share->id));

        $response->assertStatus(200);
        $response->assertViewHas('viewContent');
    }

    public function test_can_delete_share()
    {
        $share = new ContentShareList();
        $share->title = 'Delete Test';
        $share->share_date = now()->toDateString();
        $share->valid_upto = now()->addDay()->toDateString();
        $share->content_ids = [];
        $share->send_type = 'G';
        $share->gr_role_ids = [1];
        $share->shared_by = $this->user->id;
        $share->save();

        $response = $this->get(route('download-center.content-share-list-delete', $share->id));

        $response->assertRedirect(route('download-center.content-share-list'));
        $this->assertDatabaseMissing('content_share_lists', ['id' => $share->id]);
    }
}
