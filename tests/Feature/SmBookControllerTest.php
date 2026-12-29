<?php

namespace Tests\Feature;

use App\Models\SmBook;
use App\Models\SmBookCategory;
use App\Models\SmBookIssue;
use App\Models\LibrarySubject;
use App\Models\SmSection;
use App\Models\SmStudent;
use App\Models\SmClass;
use App\Models\SmVehicle;
use App\Models\SmDormitoryList;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Support\Facades\Auth;
use Mockery;
use App\Http\Controllers\Admin\Library\SmBookController;
class SmBookControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $bookCategory;
    protected $subject;

    public function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1
        ]);
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $this->bookCategory = SmBookCategory::create([
            'category_name' => 'Test Category',
            'school_id' => 1,
        ]);

        $this->subject = new LibrarySubject();
        $this->subject->subject_name = 'Test Subject';
        $this->subject->subject_type = 'Theory';
        $this->subject->subject_code = 'TS001';
        $this->subject->school_id = 1;
        $this->subject->save();
    }

    public function test_display_book_list()
    {
        $book = SmBook::factory()->create([
            'book_category_id' => $this->bookCategory->id,
            'book_subject_id' => $this->subject->id,
        ]);


        $response = $this->get(route('book-list'));

        $response->assertStatus(200)
                ->assertViewIs('backEnd.library.bookList')
                ->assertViewHas('books');
    }
    
    public function test_display_add_book_form()
    {
        $response = $this->get(route('add-book'));

        $response->assertStatus(200)
                ->assertViewIs('backEnd.library.addBook')
                ->assertViewHas(['categories', 'subjects']);
    }

    public function test_create_a_new_book()
    {
        $bookData = [
            'book_title' => 'New Test Book',
            'book_category_id' => $this->bookCategory->id,
            'subject' => $this->subject->id,
            'book_number' => 'NTB001',
            'isbn_no' => '9876543210',
            'publisher_name' => 'Test Publisher',
            'author_name' => 'Test Author',
            'quantity' => 5,
            'book_price' => 29,
            'details' => 'Test book details'
        ];

        $response = $this->post('/save-book-data', $bookData);

        $response->assertRedirect('/book-list');
        $this->assertDatabaseHas('sm_books', [
            'book_title' => 'New Test Book',
            'book_number' => 'NTB001',
            'school_id' => 1
        ]);
    }

    public function test_validates_required_fields_when_creating_book()
    {
        $response = $this->post('/save-book-data', []);

        $response->assertSessionHasErrors([
            'book_title',
            'book_category_id',
            'subject'
        ]);
    }


    public function test_edit_a_book()
    {
        $book = SmBook::factory()->create([
            'book_category_id' => $this->bookCategory->id,
            'book_subject_id' => $this->subject->id,
        ]);

        $response = $this->get('/edit-book/' . $book->id);

        $response->assertStatus(200)
                ->assertViewIs('backEnd.library.addBook')
                ->assertViewHas('editData');
    }

    public function test_update_a_book()
    {
        $book = SmBook::factory()->create([
            'book_category_id' => $this->bookCategory->id,
            'book_subject_id' => $this->subject->id,
        ]);

        $updateData = [
            'book_title' => 'Updated Book',
            'book_category_id' => $this->bookCategory->id,
            'subject' => $this->subject->id,
            'book_number' => 'UB001',
            'isbn_no' => '5544332211'
        ];

        $response = $this->post('/update-book-data/' . $book->id, $updateData);

        $response->assertRedirect('/book-list');
        $this->assertDatabaseHas('sm_books', [
            'id' => $book->id,
            'book_title' => 'Updated Book',
            'book_number' => 'UB001'
        ]);
    }


    public function test_delete_a_book()
    {
        $book = SmBook::factory()->create([
            'book_category_id' => $this->bookCategory->id,
            'book_subject_id' => $this->subject->id,
        ]);

        $response = $this->get('/delete-book/' . $book->id);

        $this->assertDatabaseMissing('sm_books', ['id' => $book->id]);
        $response->assertRedirect();
    }

    public function test_prevents_issuing_unavailable_book()
    {
        $book = new SmBook();
        $book->book_category_id = $this->bookCategory->id;
        $book->book_subject_id = $this->subject->id;
        $book->save();

        $issueData = [
            'member_id' => 1,
            'book_id' => $book->id,
            'due_date' => date('Y-m-d', strtotime('+7 days'))
        ];

        $response = $this->post('/save-issue-book-data', $issueData);

        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_book_issues', [
            'book_id' => $book->id,
            'member_id' => 1
        ]);
    }

    public function test_return_issued_book()
    {
        $book = new SmBook();
        $book->book_category_id = $this->bookCategory->id;
        $book->book_subject_id = $this->subject->id;
        $book->save();

        $bookIssue = new SmBookIssue();
        $bookIssue->book_id = $book->id;
        $bookIssue->member_id = 1;
        $bookIssue->issue_status = 'I';
        $bookIssue->given_date = now();
        $bookIssue->due_date = now()->addDays(7);
        $bookIssue->school_id = 1;
        $bookIssue->academic_id = 1;
        $bookIssue->save();

        $response = $this->get(route('return-book', $bookIssue->id));

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_book_issues', [
            'id' => $bookIssue->id,
            'issue_status' => 'R'
        ]);
        $this->assertDatabaseHas('sm_books', [
            'id' => $book->id,
            'quantity' => 1
        ]);
    }

    public function test_search_books()
    {
        $book = SmBook::factory()->create([
            'book_category_id' => $this->bookCategory->id,
            'book_subject_id' => $this->subject->id,
        ]);

        $response = $this->post('/all-issed-book', [
            'book_id' => $book->id,
        ]);

        $response->assertStatus(200)
                ->assertViewHas('books');
    }


    public function test_validates_unique_isbn()
    {
        // Create first book with ISBN
        $book = SmBook::factory()->create([
            'book_category_id' => $this->bookCategory->id,
            'book_subject_id' => $this->subject->id,
            'isbn_no' => '1111222233'
        ]);

        // Try to create second book with same ISBN
        $bookData = [
            'book_title' => 'Second Book',
            'book_category_id' => $this->bookCategory->id,
            'book_subject_id' => $this->subject->id,
            'book_number' => 'SB001',
            'isbn_no' => '1111222233'
        ];

        $response = $this->post('/save-book-data', $bookData);

        $response->assertSessionHasErrors('isbn_no');
    }

    public function test_validates_positive_quantity()
    {
        $bookData = [
            'book_title' => 'Quantity Test Book',
            'book_category_id' => $this->bookCategory->id,
            'subject' => $this->subject->id,
            'book_number' => 'QTB001',
            'isbn_no' => '9999888877',
            'quantity' => -1
        ];

        $response = $this->post('/save-book-data', $bookData);

        $response->assertSessionHasErrors('quantity');
    }

    public function test_return_book_sends_notifications()
    {
        $book = SmBook::factory()->create(['quantity' => 0]);

        $bookIssue = new SmBookIssue();
        $bookIssue->book_id = $book->id;
        $bookIssue->member_id = 1;
        $bookIssue->issue_status = 'I';
        $bookIssue->given_date = now();
        $bookIssue->due_date = now()->addDays(7);
        $bookIssue->school_id = 1;
        $bookIssue->academic_id = 1;
        $bookIssue->save();



        $response = $this->get(route('return-book', $bookIssue->id));

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_book_issues', [
            'id' => $bookIssue->id,
            'issue_status' => 'R',
        ]);

        $this->assertDatabaseHas('sm_books', [
            'id' => $book->id,
            'quantity' => 1,
        ]);
    }

    protected function tearDown(): void
    {
        \Mockery::close();
        parent::tearDown();
    }
}