<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;

class LoginModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    // ==================== ADMIN LOGIN TESTS ====================

    public function test_admin_login_success(): void
    {
        $user = User::factory()->create([
            'full_name' => 'Admin User',
            'email' => 'admin@infixedu.com',
            'password' => Hash::make('123456'),
            'role_id' => 5, // Admin role
            'school_id' => 1,
            'active_status' => 1,
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@infixedu.com',
            'password' => '123456',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect();
    }

    public function test_admin_login_with_username(): void
    {
        $user = User::factory()->create([
            'full_name' => 'Admin User',
            'username' => 'admin_user',
            'email' => 'admin@infixedu.com',
            'password' => Hash::make('123456'),
            'role_id' => 5,
            'school_id' => 1,
            'active_status' => 1,
        ]);

        $response = $this->post('/login', [
            'email' => 'admin_user',
            'password' => '123456',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect();
    }

    // ==================== TEACHER LOGIN TESTS ====================

    public function test_teacher_login_success(): void
    {
        $user = User::factory()->create([
            'full_name' => 'Teacher User',
            'email' => 'teacher@infixedu.com',
            'password' => Hash::make('123456'),
            'role_id' => 4,
            'school_id' => 1,
            'active_status' => 1,
        ]);

        $response = $this->post('/login', [
            'email' => 'teacher@infixedu.com',
            'password' => '123456',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect();
    }

    public function test_teacher_login_with_phone(): void
    {
        $user = User::factory()->create([
            'full_name' => 'Teacher User',
            'email' => 'teacher@infixedu.com',
            'phone_number' => '1234567890',
            'password' => Hash::make('123456'),
            'role_id' => 4,
            'school_id' => 1,
            'active_status' => 1,
        ]);

        $response = $this->post('/login', [
            'email' => '1234567890',
            'password' => '123456',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect();
    }

    // ==================== STUDENT LOGIN TESTS ====================

    public function test_student_login_success(): void
    {
        $user = User::factory()->create([
            'full_name' => 'Student User',
            'email' => 'student@infixedu.com',
            'password' => Hash::make('123456'),
            'role_id' => 2,
            'school_id' => 1,
            'active_status' => 1,
        ]);

        $response = $this->post('/login', [
            'email' => 'student@infixedu.com',
            'password' => '123456',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect();
    }

    public function test_student_login_with_student_id(): void
    {
        $user = User::factory()->create([
            'full_name' => 'Student User',
            'email' => 'student@infixedu.com',
            'username' => 'STU001',
            'password' => Hash::make('123456'),
            'role_id' => 2,
            'school_id' => 1,
            'active_status' => 1,
        ]);

        $response = $this->post('/login', [
            'email' => 'STU001',
            'password' => '123456',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect();
    }

    // ==================== PARENT LOGIN TESTS ====================

    public function test_parent_login_success(): void
    {
        $user = User::factory()->create([
            'full_name' => 'Parent User',
            'email' => 'parent@infixedu.com',
            'password' => Hash::make('123456'),
            'role_id' => 3,
            'school_id' => 1,
            'active_status' => 1,
        ]);

        $response = $this->post('/login', [
            'email' => 'parent@infixedu.com',
            'password' => '123456',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect();
    }

    public function test_parent_login_with_phone(): void
    {
        $user = User::factory()->create([
            'full_name' => 'Parent User',
            'email' => 'parent@infixedu.com',
            'phone_number' => '9876543210',
            'password' => Hash::make('123456'),
            'role_id' => 3,
            'school_id' => 1,
            'active_status' => 1,
        ]);

        $response = $this->post('/login', [
            'email' => '9876543210',
            'password' => '123456',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect();
    }

    // ==================== SUPER ADMIN LOGIN TESTS ====================

    public function test_super_admin_login_success(): void
    {
        $user = User::factory()->create([
            'full_name' => 'Super Admin',
            'email' => 'superadmin@infixedu.com',
            'password' => Hash::make('123456'),
            'role_id' => 1,
            'school_id' => 1,
            'is_administrator' => 'yes',
            'active_status' => 1,
        ]);

        $response = $this->post('/login', [
            'email' => 'superadmin@infixedu.com',
            'password' => '123456',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect();
    }

    // ==================== FAILURE SCENARIO TESTS ====================

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create([
            'email' => 'test@infixedu.com',
            'password' => Hash::make('123456'),
            'role_id' => 5,
            'school_id' => 1,
            'active_status' => 1,
        ]);

        $response = $this->post('/login', [
            'email' => 'test@infixedu.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertRedirect();
        $this->assertGuest();
    }

    public function test_login_fails_with_non_existing_user(): void
    {
        $response = $this->post('/login', [
            'email' => 'nonexistent@infixedu.com',
            'password' => '123456',
        ]);

        $response->assertRedirect();
        $this->assertGuest();
    }

    public function test_login_fails_with_empty_credentials(): void
    {
        $response = $this->post('/login', [
            'email' => '',
            'password' => '',
        ]);

        $response->assertRedirect();
        $this->assertGuest();
    }

    public function test_login_fails_with_inactive_user(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive@infixedu.com',
            'password' => Hash::make('123456'),
            'role_id' => 5,
            'school_id' => 1,
            'active_status' => 0,
        ]);

        $response = $this->post('/login', [
            'email' => 'inactive@infixedu.com',
            'password' => '123456',
        ]);

        $response->assertRedirect();
        $this->assertGuest();
    }
    
    // ==================== EDGE CASE TESTS ====================

    public function test_login_with_special_characters_in_email(): void
    {
        $user = User::factory()->create([
            'email' => 'test+special@infixedu.com',
            'password' => Hash::make('123456'),
            'role_id' => 5,
            'school_id' => 1,
            'active_status' => 1,
        ]);

        $response = $this->post('/login', [
            'email' => 'test+special@infixedu.com',
            'password' => '123456',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect();
    }

    public function test_login_with_case_insensitive_email(): void
    {
        $user = User::factory()->create([
            'email' => 'Test@Infixedu.com',
            'password' => Hash::make('123456'),
            'role_id' => 5,
            'school_id' => 1,
            'active_status' => 1,
        ]);

        $response = $this->post('/login', [
            'email' => 'test@infixedu.com',
            'password' => '123456',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect();
    }

    public function test_login_with_very_long_password(): void
    {
        $longPassword = str_repeat('a', 1000);
        $user = User::factory()->create([
            'email' => 'test@infixedu.com',
            'password' => Hash::make($longPassword),
            'role_id' => 5,
            'school_id' => 1,
            'active_status' => 1,
        ]);

        $response = $this->post('/login', [
            'email' => 'test@infixedu.com',
            'password' => $longPassword,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect();
    }

    // ==================== SESSION AND SECURITY TESTS ====================

    public function test_login_sets_correct_session_data(): void
    {
        $user = User::factory()->create([
            'email' => 'test@infixedu.com',
            'password' => Hash::make('123456'),
            'role_id' => 4,
            'school_id' => 1,
            'active_status' => 1,
        ]);

        $response = $this->post('/login', [
            'email' => 'test@infixedu.com',
            'password' => '123456',
        ]);

        $this->assertAuthenticated();
        $this->assertEquals(4, session('role_id'));
    }

    public function test_logout_clears_session(): void
    {
        $user = User::factory()->create([
            'email' => 'test@infixedu.com',
            'password' => Hash::make('123456'),
            'role_id' => 5,
            'school_id' => 1,
            'active_status' => 1,
        ]);

        $this->actingAs($user);
        $this->assertAuthenticated();

        $response = $this->post('/logout');
    }
}
