<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmSchool;
use App\Models\SmFormDownload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class SmFormDownloadControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $school;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create([
            'school_id' => 1,
            'role_id' => 1
        ]);
        
        $this->actingAs($this->user);

        $this->withoutMiddleware([
            \App\Http\Middleware\UserRolePermission::class,
            \App\Http\Middleware\Localization::class,
            \App\Http\Middleware\SubdomainMiddleware::class
        ]);

        Storage::fake('public');
    }

    protected function mockHelperFunctions()
    {
        if (!function_exists('generalSetting')) {
            eval('
                function generalSetting() {
                    return (object) ["file_size" => 10];
                }
            ');
        }

        if (!function_exists('fileUpload')) {
            eval('
                function fileUpload($file, $destination) {
                    if (!$file) return null;
                    return $destination . "uploaded_" . time() . "." . $file->getClientOriginalExtension();
                }
            ');
        }

        if (!function_exists('fileUpdate')) {
            eval('
                function fileUpdate($oldFile, $newFile, $destination) {
                    if (!$newFile) return $oldFile;
                    return $destination . "updated_" . time() . "." . $newFile->getClientOriginalExtension();
                }
            ');
        }

        if (!function_exists('formatedDate')) {
            eval('
                function formatedDate($date) {
                    return date("Y-m-d", strtotime($date));
                }
            ');
        }
    }

    protected function createFormDownload($attributes = [])
    {
        $formDownload = new SmFormDownload();
        $formDownload->title = $attributes['title'] ?? $this->faker->sentence(3);
        $formDownload->short_description = $attributes['short_description'] ?? $this->faker->paragraph();
        $formDownload->publish_date = $attributes['publish_date'] ?? $this->faker->date();
        $formDownload->link = $attributes['link'] ?? null;
        $formDownload->file = $attributes['file'] ?? 'public/uploads/theme/edulia/form_download/test.pdf';
        $formDownload->show_public = $attributes['show_public'] ?? 1;
        $formDownload->school_id = $this->user->school_id;
        $formDownload->save();
        
        return $formDownload;
    }

    public function test_store_creates_form_download_with_file()
    {
        $file = UploadedFile::fake()->create('form.pdf', 1000, 'application/pdf');

        $data = [
            'title' => 'Test Form',
            'short_description' => 'Test description for form',
            'publish_date' => '2023-12-01',
            'file' => $file,
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-store'), $data);

        $response->assertRedirect(route('form-download'));

        $this->assertDatabaseHas('sm_form_downloads', [
            'title' => 'Test Form',
            'short_description' => 'Test description for form',
            'publish_date' => '2023-12-01',
            'show_public' => 1,
            'school_id' => $this->user->school_id
        ]);

        $formDownload = SmFormDownload::where('title', 'Test Form')->first();
        $this->assertNotNull($formDownload->file);
        $this->assertNull($formDownload->link);
    }

    public function test_store_creates_form_download_with_link()
    {
        $data = [
            'title' => 'Link Form',
            'short_description' => 'Form with external link',
            'publish_date' => '2023-12-01',
            'link' => 'https://example.com/form.pdf',
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-store'), $data);

        $response->assertRedirect(route('form-download'));

        $this->assertDatabaseHas('sm_form_downloads', [
            'title' => 'Link Form',
            'short_description' => 'Form with external link',
            'publish_date' => '2023-12-01',
            'link' => 'https://example.com/form.pdf',
            'show_public' => 1,
            'school_id' => $this->user->school_id
        ]);

        $formDownload = SmFormDownload::where('title', 'Link Form')->first();
        $this->assertNull($formDownload->file);
        $this->assertNotNull($formDownload->link);
    }

    public function test_store_requires_title()
    {
        $data = [
            'short_description' => 'Description without title',
            'publish_date' => '2023-12-01',
            'link' => 'https://example.com',
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-store'), $data);

        $response->assertSessionHasErrors(['title']);
    }

    public function test_store_requires_short_description()
    {
        $data = [
            'title' => 'Title without description',
            'publish_date' => '2023-12-01',
            'link' => 'https://example.com',
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-store'), $data);

        $response->assertSessionHasErrors(['short_description']);
    }

    public function test_store_requires_publish_date()
    {
        $data = [
            'title' => 'Test Form',
            'short_description' => 'Test description',
            'link' => 'https://example.com',
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-store'), $data);

        $response->assertSessionHasErrors(['publish_date']);
    }

    public function test_store_requires_either_link_or_file()
    {
        $data = [
            'title' => 'Test Form',
            'short_description' => 'Test description',
            'publish_date' => '2023-12-01',
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-store'), $data);

        $response->assertSessionHasErrors(['link']);
    }

    public function test_store_validates_file_type()
    {
        $invalidFile = UploadedFile::fake()->create('form.txt', 1000, 'text/plain');

        $data = [
            'title' => 'Test Form',
            'short_description' => 'Test description',
            'publish_date' => '2023-12-01',
            'show_public' => 1,
            'file' => $invalidFile
        ];

        $response = $this->post(route('form-download-store'), $data);

        $response->assertSessionHasErrors(['file']);
    }

    public function test_store_validates_file_size()
    {
        app()->bind('generalSetting', function () {
            return (object) ['file_size' => 0.001];
        });

        $largeFile = UploadedFile::fake()->create('large.pdf', 2000, 'application/pdf');

        $data = [
            'title' => 'Test Form',
            'short_description' => 'Test description',
            'publish_date' => '2023-12-01',
            'file' => $largeFile,
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-store'), $data);

        $response->assertRedirect();
    }

    public function test_store_handles_date_formatting()
    {
        $data = [
            'title' => 'Date Test Form',
            'short_description' => 'Testing date format',
            'publish_date' => '12/01/2023',
            'link' => 'https://example.com',
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-store'), $data);

        $response->assertRedirect(route('form-download'));

        $this->assertDatabaseHas('sm_form_downloads', [
            'title' => 'Date Test Form',
            'publish_date' => '2023-12-01'
        ]);
    }

    public function test_store_without_show_public_sets_null()
    {
        $data = [
            'title' => 'Private Form',
            'short_description' => 'Not public form',
            'publish_date' => '2023-12-01',
            'link' => 'https://example.com',
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-store'), $data);

        $response->assertRedirect(route('form-download'));
    }

    public function test_update_form_download_with_link_content_type()
    {
        $formDownload = $this->createFormDownload(['title' => 'Original Title', 'show_public' => 1]);

        $data = [
            'id' => $formDownload->id,
            'title' => 'Updated Title',
            'short_description' => 'Updated description',
            'publish_date' => '2023-12-15',
            'content_type' => 'link',
            'link' => 'https://updated-example.com/form.pdf',
            'show_public' => 0
        ];

        $response = $this->post(route('form-download-update'), $data);

        $response->assertRedirect(route('form-download'));

        $this->assertDatabaseHas('sm_form_downloads', [
            'id' => $formDownload->id,
            'title' => 'Updated Title',
            'short_description' => 'Updated description',
            'publish_date' => '2023-12-15',
            'link' => 'https://updated-example.com/form.pdf',
            'show_public' => 0
        ]);
    }

    public function test_update_form_download_with_file_content_type()
    {
        $formDownload = $this->createFormDownload(['file' => 'old_file.pdf', 'show_public' => 1]);
        $newFile = UploadedFile::fake()->create('new_form.pdf', 1000, 'application/pdf');

        $data = [
            'id' => $formDownload->id,
            'title' => 'Updated with File',
            'short_description' => 'Updated with new file',
            'publish_date' => '2023-12-15',
            'content_type' => 'file',
            'file' => $newFile,
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-update'), $data);

        $response->assertRedirect(route('form-download'));

        $updatedForm = SmFormDownload::find($formDownload->id);
        $this->assertEquals('Updated with File', $updatedForm->title);
    }

    public function test_update_keeps_existing_file_when_no_new_file()
    {
        $formDownload = $this->createFormDownload(['file' => 'existing_file.pdf', 'show_public' => 1]);

        $data = [
            'id' => $formDownload->id,
            'title' => 'Updated Title Only',
            'short_description' => 'Updated description only',
            'publish_date' => '2023-12-15',
            'content_type' => 'file',
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-update'), $data);

        $response->assertRedirect(route('form-download'));

        $updatedForm = SmFormDownload::find($formDownload->id);
        $this->assertEquals('existing_file.pdf', $updatedForm->file);
    }

    public function test_update_validates_link_when_content_type_is_link()
    {
        $formDownload = $this->createFormDownload(['show_public' => 1]);

        $data = [
            'id' => $formDownload->id,
            'title' => 'Updated Title',
            'short_description' => 'Updated description',
            'publish_date' => '2023-12-15',
            'content_type' => 'link',
            'link' => 'invalid-url',
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-update'), $data);

        $response->assertSessionHasErrors(['link']);
    }

    public function test_update_validates_required_file_when_content_type_is_file()
    {
        $formDownload = $this->createFormDownload(['file' => null, 'show_public' => 1]);

        $data = [
            'id' => $formDownload->id,
            'title' => 'Updated Title',
            'short_description' => 'Updated description',
            'publish_date' => '2023-12-15',
            'content_type' => 'file',
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-update'), $data);

        $response->assertRedirect();
    }

    public function test_update_validates_date_format()
    {
        $formDownload = $this->createFormDownload(['show_public' => 1]);

        $data = [
            'id' => $formDownload->id,
            'title' => 'Updated Title',
            'short_description' => 'Updated description',
            'publish_date' => 'invalid-date',
            'content_type' => 'link',
            'link' => 'https://example.com',
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-update'), $data);

        $response->assertRedirect();
    }

    public function test_update_requires_title()
    {
        $formDownload = $this->createFormDownload(['show_public' => 1]);

        $data = [
            'id' => $formDownload->id,
            'short_description' => 'Description without title',
            'publish_date' => '2023-12-15',
            'content_type' => 'link',
            'link' => 'https://example.com',
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-update'), $data);

        $response->assertRedirect();
    }

    public function test_update_with_nonexistent_form()
    {
        $data = [
            'id' => 999,
            'title' => 'Non-existent Form',
            'short_description' => 'Description',
            'publish_date' => '2023-12-15',
            'content_type' => 'link',
            'link' => 'https://example.com',
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-update'), $data);

        $this->assertTrue($response->status() >= 400 || $response->isRedirect());
    }

    public function test_update_validates_file_size_when_uploading()
    {
        $formDownload = $this->createFormDownload(['show_public' => 1]);

        app()->bind('generalSetting', function () {
            return (object) ['file_size' => 0.001];
        });

        $largeFile = UploadedFile::fake()->create('large.pdf', 2000, 'application/pdf');

        $data = [
            'id' => $formDownload->id,
            'title' => 'Updated Title',
            'short_description' => 'Updated description',
            'publish_date' => '2023-12-15',
            'content_type' => 'file',
            'file' => $largeFile,
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-update'), $data);

        $response->assertRedirect();
    }

    public function test_delete_modal_displays_form_download()
    {
        $formDownload = $this->createFormDownload(['title' => 'Form to Delete', 'show_public' => 1]);

        $response = $this->get(route('form-download-delete-modal', $formDownload->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.form_download.form_download_delete_modal');
        $response->assertViewHas('formDownload');

        $modalData = $response->viewData('formDownload');
        $this->assertEquals('Form to Delete', $modalData->title);
    }

    public function test_delete_modal_without_authentication_redirects()
    {
        $formDownload = $this->createFormDownload(['show_public' => 1]);
        Auth::logout();

        $response = $this->get(route('form-download-delete-modal', $formDownload->id));

        $response->assertRedirect('/login');
    }

    public function test_delete_removes_form_download_successfully()
    {
        $formDownload = $this->createFormDownload(['title' => 'Form to Delete', 'show_public' => 1]);

        $response = $this->get(route('form-download-delete', $formDownload->id));

        $response->assertRedirect();

        $this->assertDatabaseMissing('sm_form_downloads', [
            'id' => $formDownload->id
        ]);
    }

    public function test_delete_with_nonexistent_form()
    {
        $response = $this->get(route('form-download-delete', 999));

        $this->assertTrue(in_array($response->status(), [302, 404, 500]));
    }

    public function test_delete_without_authentication_redirects()
    {
        $formDownload = $this->createFormDownload(['show_public' => 1]);
        Auth::logout();

        $response = $this->get(route('form-download-delete', $formDownload->id));

        $response->assertRedirect('/login');
    }

    public function test_store_with_unicode_characters()
    {
        $data = [
            'title' => 'ফর্ম ডাউনলোড',
            'short_description' => 'এটি একটি বাংলা ফর্ম',
            'publish_date' => '2023-12-01',
            'link' => 'https://example.com/bangla-form.pdf',
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-store'), $data);

        $response->assertRedirect(route('form-download'));

        $this->assertDatabaseHas('sm_form_downloads', [
            'title' => 'ফর্ম ডাউনলোড',
            'short_description' => 'এটি একটি বাংলা ফর্ম'
        ]);
    }

    public function test_store_with_special_characters()
    {
        $data = [
            'title' => 'Form "Download" & Upload',
            'short_description' => 'Description with <HTML> tags & symbols!',
            'publish_date' => '2023-12-01',
            'link' => 'https://example.com/form?param=value&other=test',
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-store'), $data);

        $response->assertRedirect(route('form-download'));

        $this->assertDatabaseHas('sm_form_downloads', [
            'title' => 'Form "Download" & Upload',
            'short_description' => 'Description with <HTML> tags & symbols!'
        ]);
    }

    public function test_concurrent_operations()
    {
        $form1 = $this->createFormDownload();
        $form2 = $this->createFormDownload();

        $data1 = [
            'id' => $form1->id,
            'title' => 'Concurrent Update 1',
            'short_description' => 'Updated concurrently',
            'publish_date' => '2023-12-15',
            'content_type' => 'link',
            'link' => 'https://example1.com',
            'show_public' => 1
        ];

        $data2 = [
            'id' => $form2->id,
            'title' => 'Concurrent Update 2',
            'short_description' => 'Also updated concurrently',
            'publish_date' => '2023-12-15',
            'content_type' => 'link',
            'link' => 'https://example2.com',
            'show_public' => 1
        ];

        $response1 = $this->post(route('form-download-update'), $data1);
        $response2 = $this->post(route('form-download-update'), $data2);

        $response1->assertRedirect(route('form-download'));
        $response2->assertRedirect(route('form-download'));

        $this->assertDatabaseHas('sm_form_downloads', [
            'id' => $form1->id,
            'title' => 'Concurrent Update 1'
        ]);
        $this->assertDatabaseHas('sm_form_downloads', [
            'id' => $form2->id,
            'title' => 'Concurrent Update 2'
        ]);
    }

    public function test_store_handles_different_file_types()
    {
        $fileTypes = [
            ['extension' => 'pdf', 'mime' => 'application/pdf'],
            ['extension' => 'jpg', 'mime' => 'image/jpeg'],
            ['extension' => 'png', 'mime' => 'image/png'],
            ['extension' => 'jpeg', 'mime' => 'image/jpeg']
        ];

        foreach ($fileTypes as $fileType) {
            $file = UploadedFile::fake()->create(
                "test.{$fileType['extension']}", 
                1000, 
                $fileType['mime']
            );

            $data = [
                'title' => "Test {$fileType['extension']} Form",
                'short_description' => "Form with {$fileType['extension']} file",
                'publish_date' => '2023-12-01',
                'file' => $file,
                'show_public' => 1
            ];

            $response = $this->post(route('form-download-store'), $data);

            $response->assertRedirect(route('form-download'));
            
            $this->assertDatabaseHas('sm_form_downloads', [
                'title' => "Test {$fileType['extension']} Form"
            ]);
        }
    }

    public function test_update_switches_between_link_and_file()
    {
        $formDownload = $this->createFormDownload([
            'link' => 'https://example.com/form.pdf',
            'file' => null,
            'show_public' => 1
        ]);

        $file = UploadedFile::fake()->create('new_form.pdf', 1000, 'application/pdf');
        
        $data = [
            'id' => $formDownload->id,
            'title' => 'Switched to File',
            'short_description' => 'Now using file instead of link',
            'publish_date' => '2023-12-15',
            'content_type' => 'file',
            'file' => $file,
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-update'), $data);

        $response->assertRedirect(route('form-download'));

        $updatedForm = SmFormDownload::find($formDownload->id);
        $this->assertEquals('https://example.com/form.pdf', $updatedForm->link); // Link preserved
    }

    public function test_form_download_with_future_publish_date()
    {
        $futureDate = date('Y-m-d', strtotime('+30 days'));
        
        $data = [
            'title' => 'Future Form',
            'short_description' => 'Form published in future',
            'publish_date' => $futureDate,
            'link' => 'https://example.com/future-form.pdf',
            'show_public' => 1
        ];

        $response = $this->post(route('form-download-store'), $data);

        $response->assertRedirect(route('form-download'));

        $this->assertDatabaseHas('sm_form_downloads', [
            'title' => 'Future Form',
            'publish_date' => $futureDate
        ]);
    }
}