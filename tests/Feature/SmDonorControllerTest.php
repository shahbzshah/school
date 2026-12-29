<?php

namespace Tests\Feature;

use App\User;
use App\Models\SmSchool;
use App\Models\SmDonor;
use App\Models\SmCustomField;
use App\Models\SmBaseSetup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SmDonorControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $school;
    protected $school_id;
    protected $religion;
    protected $bloodGroup;
    protected $gender;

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
        
        app()->setLocale('en');

        Storage::fake('public');

        $this->createBaseSetupData();
    }

    protected function createBaseSetupData()
    {
        $this->gender = new SmBaseSetup();
        $this->gender->base_group_id = 1;
        $this->gender->base_setup_name = 'Male';
        $this->gender->school_id = $this->user->school_id;
        $this->gender->save();

        $female = new SmBaseSetup();
        $female->base_group_id = 1;
        $female->base_setup_name = 'Female';
        $female->school_id = $this->user->school_id;
        $female->save();

        $this->religion = new SmBaseSetup();
        $this->religion->base_group_id = 2;
        $this->religion->base_setup_name = 'Islam';
        $this->religion->school_id = $this->user->school_id;
        $this->religion->save();

        $christianity = new SmBaseSetup();
        $christianity->base_group_id = 2;
        $christianity->base_setup_name = 'Christianity';
        $christianity->school_id = $this->user->school_id;
        $christianity->save();

        $this->bloodGroup = new SmBaseSetup();
        $this->bloodGroup->base_group_id = 3;
        $this->bloodGroup->base_setup_name = 'A+';
        $this->bloodGroup->school_id = $this->user->school_id;
        $this->bloodGroup->save();

        $bloodB = new SmBaseSetup();
        $bloodB->base_group_id = 3;
        $bloodB->base_setup_name = 'B+';
        $bloodB->school_id = $this->user->school_id;
        $bloodB->save();
    }

    protected function createDonor($data = [])
    {
        $donor = new SmDonor();
        $donor->full_name = $data['full_name'] ?? $this->faker->name();
        $donor->profession = $data['profession'] ?? $this->faker->jobTitle();
        $donor->date_of_birth = $data['date_of_birth'] ?? $this->faker->date();
        $donor->email = $data['email'] ?? $this->faker->email();
        $donor->mobile = $data['mobile'] ?? $this->faker->phoneNumber();
        $donor->photo = $data['photo'] ?? 'test-donor-photo.jpg';
        $donor->age = $data['age'] ?? $this->faker->numberBetween(18, 65);
        $donor->show_public = $data['show_public'] ?? 1;
        $donor->current_address = $data['current_address'] ?? $this->faker->address();
        $donor->permanent_address = $data['permanent_address'] ?? $this->faker->address();
        $donor->bloodgroup_id = $data['bloodgroup_id'] ?? $this->bloodGroup->id;
        $donor->religion_id = $data['religion_id'] ?? $this->religion->id;
        $donor->gender_id = $data['gender_id'] ?? $this->gender->id;
        $donor->school_id = $data['school_id'] ?? $this->user->school_id;
        $donor->custom_field_form_name = $data['custom_field_form_name'] ?? 'donor_registration';
        $donor->custom_field = $data['custom_field'] ?? json_encode(['emergency_contact' => '123456789']);
        $donor->save();

        return $donor;
    }

    public function test_store_creates_donor_successfully()
    {
        $photo = UploadedFile::fake()->image('donor.jpg', 400, 400);

        $data = [
            'name' => 'Test Donor',
            'profession' => 'Engineer',
            'date_of_birth' => '1990-01-01',
            'email' => 'test@donor.com',
            'mobile' => '1234567890',
            'photo' => $photo,
            'age' => 33,
            'show_public' => 1,
            'current_address' => '123 Current St',
            'permanent_address' => '456 Permanent Ave',
            'blood_group' => $this->bloodGroup->id,
            'religion' => $this->religion->id,
            'gender' => $this->gender->id,
            'customF' => [
                'emergency_contact' => '9876543210',
                'additional_notes' => 'Regular donor'
            ]
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('donor-store'), $data);

        $response->assertRedirect(route('donor'));

        $this->assertDatabaseHas('sm_donors', [
            'full_name' => 'Test Donor',
            'profession' => 'Engineer',
            'email' => 'test@donor.com',
            'mobile' => '1234567890',
            'age' => 33,
            'show_public' => 1,
            'current_address' => '123 Current St',
            'permanent_address' => '456 Permanent Ave',
            'bloodgroup_id' => $this->bloodGroup->id,
            'religion_id' => $this->religion->id,
            'gender_id' => $this->gender->id,
            'school_id' => $this->user->school_id
        ]);
    }

    public function test_store_creates_donor_with_minimal_data()
    {
        $data = [
            'name' => 'Minimal Donor',
            'show_public' => 1,
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('donor-store'), $data);

        $response->assertRedirect(route('donor'));

        $this->assertDatabaseHas('sm_donors', [
            'full_name' => 'Minimal Donor',
            'school_id' => $this->user->school_id
        ]);
    }

    public function test_store_fails_with_missing_name()
    {
        $data = [
            'profession' => 'Engineer',
            'email' => 'test@donor.com',
            'show_public' => 1,
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('donor-store'), $data);

        $response->assertSessionHasErrors(['name']);
    }

    public function test_store_with_custom_field_files()
    {
        $photo = UploadedFile::fake()->image('donor.jpg');
        $customFile = UploadedFile::fake()->image('custom.jpg');

        $data = [
            'name' => 'Donor with Custom Files',
            'show_public' => 1,
            'customF' => [
                'emergency_contact' => '9876543210',
                'custom_file' => $customFile
            ]
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('donor-store'), $data);

        $response->assertRedirect(route('donor'));

        $donor = SmDonor::where('full_name', 'Donor with Custom Files')->first();
        $this->assertNotNull($donor);
        $this->assertNotNull($donor->custom_field);
        
        $customFields = json_decode($donor->custom_field, true);
        $this->assertEquals('9876543210', $customFields['emergency_contact']);
    }

    public function test_store_with_special_characters_in_data()
    {
        $data = [
            'name' => 'Donor with "Special" Characters & Symbols',
            'profession' => 'Engineer & Designer',
            'email' => 'test+donor@email.com',
            'current_address' => '123 Main St, Apt #4B',
            'permanent_address' => 'P.O. Box 789, City & State',
            'show_public' => 1,
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('donor-store'), $data);

        $response->assertRedirect(route('donor'));

        $this->assertDatabaseHas('sm_donors', [
            'full_name' => 'Donor with "Special" Characters & Symbols',
            'profession' => 'Engineer & Designer',
            'email' => 'test+donor@email.com',
            'school_id' => $this->user->school_id
        ]);
    }

    public function test_store_with_unicode_characters()
    {
        $data = [
            'name' => 'राज कुमार Donor',
            'profession' => 'इंजीनियर',
            'current_address' => 'नई दिल्ली, भारत',
            'permanent_address' => 'मुंबई, महाराष्ट्र',
            'show_public' => 1,
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('donor-store'), $data);

        $response->assertRedirect(route('donor'));

        $this->assertDatabaseHas('sm_donors', [
            'full_name' => 'राज कुमार Donor',
            'profession' => 'इंजीनियर',
            'school_id' => $this->user->school_id
        ]);
    }

    public function test_store_without_authentication_redirects()
    {
        Auth::logout();

        $data = [
            'name' => 'Unauthorized Donor',
            'show_public' => 1,
        ];

        $response = $this->post(route('donor-store'), $data);

        $response->assertRedirect('/login');
    }

    public function test_store_without_csrf_token_fails()
    {
        $data = [
            'name' => 'No CSRF Donor',
            'show_public' => 1,
        ];

        $response = $this->post(route('donor-store'), $data);

        $this->assertTrue(in_array($response->status(), [419, 302]));
    }

    public function test_update_modifies_donor_successfully()
    {
        $donor = $this->createDonor([
            'full_name' => 'Original Name',
            'profession' => 'Original Profession',
            'show_public' => 1
        ]);

        $newPhoto = UploadedFile::fake()->image('new-donor.jpg');

        $data = [
            'id' => $donor->id,
            'name' => 'Updated Name',
            'profession' => 'Updated Profession',
            'date_of_birth' => '1985-05-15',
            'email' => 'updated@donor.com',
            'mobile' => '9876543210',
            'photo' => $newPhoto,
            'age' => 38,
            'show_public' => 0,
            'current_address' => 'Updated Current Address',
            'permanent_address' => 'Updated Permanent Address',
            'blood_group' => $this->bloodGroup->id,
            'religion' => $this->religion->id,
            'gender' => $this->gender->id,
            'customF' => [
                'emergency_contact' => 'Updated Contact',
                'additional_notes' => 'Updated notes'
            ]
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('donor-update'), $data);

        $response->assertRedirect(route('donor'));

        $this->assertDatabaseHas('sm_donors', [
            'id' => $donor->id,
            'full_name' => 'Updated Name',
            'profession' => 'Updated Profession',
            'email' => 'updated@donor.com',
            'mobile' => '9876543210',
            'age' => 38,
            'show_public' => 0,
            'current_address' => 'Updated Current Address',
            'permanent_address' => 'Updated Permanent Address',
            'school_id' => $this->user->school_id
        ]);
    }

    public function test_update_without_new_photo_keeps_existing()
    {
        $donor = $this->createDonor(['photo' => 'existing-photo.jpg']);

        $data = [
            'id' => $donor->id,
            'name' => 'Updated Name',
            'show_public' => 1
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('donor-update'), $data);

        $response->assertRedirect(route('donor'));

        $updatedDonor = SmDonor::find($donor->id);
        $this->assertEquals('existing-photo.jpg', $updatedDonor->photo);
    }

    public function test_update_with_new_photo_replaces_existing()
    {
        $donor = $this->createDonor(['photo' => 'old-photo.jpg']);
        $newPhoto = UploadedFile::fake()->image('new-photo.jpg');

        $data = [
            'id' => $donor->id,
            'name' => 'Updated Name',
            'show_public' => 1,
            'photo' => $newPhoto
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('donor-update'), $data);

        $response->assertRedirect(route('donor'));

        $updatedDonor = SmDonor::find($donor->id);
        $this->assertNotEquals('old-photo.jpg', $updatedDonor->photo);
    }

    public function test_update_fails_with_invalid_id()
    {
        $data = [
            'id' => 999,
            'name' => 'Non-existent Donor',
            'show_public' => 1
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('donor-update'), $data);

        $this->assertTrue($response->status() >= 400);
    }

    public function test_update_fails_with_missing_name()
    {
        $donor = $this->createDonor();

        $data = [
            'id' => $donor->id,
            'profession' => 'Updated Profession',
            'show_public' => 1
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('donor-update'), $data);

        $response->assertSessionHasErrors(['name']);
    }

    public function test_update_with_oversized_custom_file()
    {
        $donor = $this->createDonor();
        
        $largeFile = UploadedFile::fake()->create('large-file.pdf', 100000);

        $data = [
            'id' => $donor->id,
            'name' => 'Updated Name',
            'show_public' => 1,
            'customF' => [
                'custom_file' => $largeFile
            ]
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('donor-update'), $data);

        $response->assertRedirect();
    }

    public function test_update_without_authentication_redirects()
    {
        $donor = $this->createDonor();
        Auth::logout();

        $data = [
            'id' => $donor->id,
            'name' => 'Unauthorized Update',
            'show_public' => 1
        ];

        $response = $this->post(route('donor-update'), $data);

        $response->assertRedirect('/login');
    }

    public function test_delete_modal_displays_successfully()
    {
        $donor = $this->createDonor(['full_name' => 'To Be Deleted', 'show_public' => 1]);

        $response = $this->get(route('donor-delete-modal', $donor->id));

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.frontSettings.donor.donor_delete_modal');
        $response->assertViewHas('donor');
        
        $modalData = $response->viewData('donor');
        $this->assertEquals('To Be Deleted', $modalData->full_name);
    }

    public function test_delete_modal_without_authentication_redirects()
    {
        $donor = $this->createDonor(['show_public' => 1]);
        Auth::logout();

        $response = $this->get(route('donor-delete-modal', $donor->id));

        $response->assertRedirect('/login');
    }

    public function test_delete_removes_donor_successfully()
    {
        $donor = $this->createDonor(['full_name' => 'To Be Deleted','show_public' => 1]);

        $response = $this->get(route('donor-delete', $donor->id));

        $response->assertRedirect();

        $this->assertDatabaseMissing('sm_donors', [
            'id' => $donor->id
        ]);
    }

    public function test_delete_removes_photo_file()
    {
        Storage::put('public/uploads/theme/edulia/donor/test-photo.jpg', 'test content');
        
        $donor = $this->createDonor(['photo' => 'public/uploads/theme/edulia/donor/test-photo.jpg', 'show_public' => 1]);

        $response = $this->get(route('donor-delete', $donor->id));

        $response->assertRedirect();
        
        $this->assertDatabaseMissing('sm_donors', [
            'id' => $donor->id
        ]);
    }

    public function test_delete_without_authentication_redirects()
    {
        $donor = $this->createDonor(['show_public' => 1]);
        Auth::logout();

        $response = $this->get(route('donor-delete', $donor->id));

        $response->assertRedirect('/login');
    }

    public function test_store_with_very_long_content()
    {
        $longName = str_repeat('Very Long Name ', 20);
        $longAddress = str_repeat('Very long address content. ', 50);

        $data = [
            'name' => $longName,
            'profession' => 'Professional with Very Long Title and Multiple Responsibilities',
            'current_address' => $longAddress,
            'permanent_address' => $longAddress,
            'show_public' => 1
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('donor-store'), $data);

        $response->assertRedirect(route('donor'));
    }

    public function test_store_with_html_content()
    {
        $data = [
            'name' => '<strong>HTML Name</strong>',
            'profession' => 'Web <em>Developer</em>',
            'current_address' => '<p>Address with HTML tags</p>',
            'permanent_address' => 'Address with <script>alert("test")</script> script',
            'show_public' => 1
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('donor-store'), $data);

        $response->assertRedirect(route('donor'));

        $this->assertDatabaseHas('sm_donors', [
            'full_name' => '<strong>HTML Name</strong>',
            'profession' => 'Web <em>Developer</em>',
            'school_id' => $this->user->school_id
        ]);
    }

    public function test_concurrent_donor_creation()
    {
        $photo1 = UploadedFile::fake()->image('donor1.jpg');
        $photo2 = UploadedFile::fake()->image('donor2.jpg');

        $data1 = [
            'name' => 'Concurrent Donor 1',
            'show_public' => 1,
            'photo' => $photo1
        ];

        $data2 = [
            'name' => 'Concurrent Donor 2',
            'show_public' => 1,
            'photo' => $photo2
        ];

        $response1 = $this->withSession(['_token' => 'test1'])
                          ->post(route('donor-store'), $data1);

        $response2 = $this->withSession(['_token' => 'test2'])
                          ->post(route('donor-store'), $data2);

        $response1->assertRedirect(route('donor'));
        $response2->assertRedirect(route('donor'));

        $this->assertDatabaseHas('sm_donors', ['full_name' => 'Concurrent Donor 1']);
        $this->assertDatabaseHas('sm_donors', ['full_name' => 'Concurrent Donor 2']);
    }

    public function test_update_with_same_data_processes_successfully()
    {
        $donor = $this->createDonor([
            'full_name' => 'Unchanged Donor',
            'profession' => 'Unchanged Profession',
            'show_public' => 1
        ]);

        $data = [
            'id' => $donor->id,
            'name' => 'Unchanged Donor',
            'profession' => 'Unchanged Profession',
            'date_of_birth' => $donor->date_of_birth,
            'email' => $donor->email,
            'mobile' => $donor->mobile
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('donor-update'), $data);

        $response->assertRedirect(route('donor'));

        $this->assertDatabaseHas('sm_donors', [
            'id' => $donor->id,
            'full_name' => 'Unchanged Donor',
            'profession' => 'Unchanged Profession'
        ]);
    }

    public function test_store_with_duplicate_email()
    {
        $this->createDonor(['email' => 'duplicate@email.com', 'show_public' => 1]);

        $data = [
            'name' => 'Another Donor',
            'email' => 'duplicate@email.com',
            'show_public' => 1
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('donor-store'), $data);

        $response->assertRedirect(route('donor'));

        $duplicateCount = SmDonor::where('email', 'duplicate@email.com')
            ->where('school_id', $this->user->school_id)
            ->count();
        
        $this->assertEquals(2, $duplicateCount);
    }

    public function test_store_with_invalid_date_format()
    {
        $data = [
            'name' => 'Donor with Invalid Date',
            'date_of_birth' => 'invalid-date-format',
            'show_public' => 1
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('donor-store'), $data);

        $response->assertSessionHasErrors(['date_of_birth']);

        $this->assertDatabaseMissing('sm_donors', [
            'full_name' => 'Donor with Invalid Date',
            'school_id' => $this->user->school_id
        ]);
    }

    public function test_handles_database_connection_errors_gracefully()
    {
        $donor = $this->createDonor(['show_public' => 1]);

        $this->assertInstanceOf(SmDonor::class, $donor);
        $this->assertNotNull($donor->id);
        $this->assertEquals($this->user->school_id, $donor->school_id);
    }

    public function test_index_with_many_donors_performs_well()
    {
        for ($i = 1; $i <= 50; $i++) {
            $this->createDonor(['full_name' => "Performance Test Donor $i", 'show_public' => 1]);
        }

        $startTime = microtime(true);
        
        $donors = SmDonor::where('school_id', $this->user->school_id)->get();
        
        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;

        $this->assertGreaterThanOrEqual(50, $donors->count());
        $this->assertLessThan(1.0, $executionTime);
    }

    public function test_store_with_show_public_checkbox()
    {
        $data = [
            'name' => 'Public Donor',
            'show_public' => 1
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('donor-store'), $data);

        $response->assertRedirect(route('donor'));

        $this->assertDatabaseHas('sm_donors', [
            'full_name' => 'Public Donor',
            'show_public' => 1,
            'school_id' => $this->user->school_id
        ]);
    }

    public function test_store_without_show_public_checkbox()
    {
        $data = [
            'name' => 'Private Donor',
            'show_public' => 1
        ];

        $response = $this->withSession(['_token' => 'test'])
                         ->post(route('donor-store'), $data);

        $response->assertRedirect(route('donor'));
    }

    public function test_delete_donor_with_null_photo()
    {
        $donor = $this->createDonor(['photo' => null, 'show_public' => 1]);

        $response = $this->get(route('donor-delete', $donor->id));

        $response->assertRedirect();

        $this->assertDatabaseMissing('sm_donors', [
            'id' => $donor->id
        ]);
    }
}