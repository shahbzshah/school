<?php

namespace Tests\Feature\Flows\Authentication;

use App\Models\SmParent;
use App\Models\SmStaff;
use App\Models\SmStudent;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Complete Authentication Flow: Web + API + All Supported User Roles.
 *
 * This file is intentionally self-contained. It must not modify or depend on
 * any pre-existing auth test file (see tests/Feature/LoginModuleTest.php).
 */
class AuthenticationFlowTest extends TestCase
{
    private const PASSWORD = '123456';

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    protected function tearDown(): void
    {
        // Some role middleware (ParentMiddleware/StudentMiddleware) calls the
        // native PHP session_start(). Close it so it does not leak into the
        // next test and trigger "session already active" warnings.
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        parent::tearDown();
    }

    // =====================================================================
    // Web Authentication Flow
    // =====================================================================

    public function test_login_page_visits_successfully(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('name="email"', false);
        $response->assertSee('type="password"', false);
    }

    public function test_authenticated_user_is_redirected_away_from_login_page(): void
    {
        $user = $this->makeUser(5, 'auth-login-redirect@infixedu.com');

        $this->actingAs($user)
            ->get('/login')
            ->assertRedirect('/home');
    }

    #[DataProvider('webRoleProvider')]
    public function test_web_user_can_login_and_reach_expected_dashboard(int $roleId, string $email, string $dashboard): void
    {
        $user = $this->makeUser($roleId, $email);

        $response = $this->post('/login', [
            'email' => $email,
            'password' => self::PASSWORD,
        ]);

        $this->assertAuthenticatedAs($user);
        $this->assertSame($roleId, session('role_id'));
        $response->assertRedirect('/after-login');

        $this->get('/after-login')->assertRedirect($dashboard);
    }

    public static function webRoleProvider(): array
    {
        return [
            'super admin' => [1, 'flow-superadmin@infixedu.com', 'admin-dashboard'],
            'school admin' => [5, 'flow-admin@infixedu.com', 'admin-dashboard'],
            'teacher' => [4, 'flow-teacher@infixedu.com', 'admin-dashboard'],
            'student' => [2, 'flow-student@infixedu.com', 'student-dashboard'],
            'parent' => [3, 'flow-parent@infixedu.com', 'parent-dashboard'],
            'accountant' => [6, 'flow-accountant@infixedu.com', 'admin-dashboard'],
            'librarian' => [8, 'flow-librarian@infixedu.com', 'book-list'],
            'driver' => [9, 'flow-driver@infixedu.com', 'vehicle'],
        ];
    }

    public function test_user_cannot_login_with_incorrect_password(): void
    {
        $user = $this->makeUser(5, 'flow-wrong-password@infixedu.com');

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'definitely-wrong',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_user_cannot_login_with_nonexistent_account(): void
    {
        $response = $this->post('/login', [
            'email' => 'nobody@infixedu.com',
            'password' => self::PASSWORD,
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_user_cannot_login_with_missing_credentials(): void
    {
        $response = $this->post('/login', [
            'email' => '',
            'password' => '',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['email', 'password']);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = $this->makeUser(5, 'flow-inactive@infixedu.com', ['active_status' => 0]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_disabled_user_cannot_login(): void
    {
        $user = $this->makeUser(5, 'flow-disabled@infixedu.com', ['access_status' => 0]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_guest_cannot_access_protected_dashboard(): void
    {
        $this->get('/student-dashboard')->assertRedirect('/login');
    }

    public function test_student_cannot_access_parent_dashboard(): void
    {
        $student = $this->makeUser(2, 'flow-student-cross@infixedu.com');

        $this->actingAs($student)
            ->get('/parent-dashboard')
            ->assertRedirect('/dashboard');
    }

    public function test_teacher_cannot_access_student_dashboard(): void
    {
        $teacher = $this->makeUser(4, 'flow-teacher-cross@infixedu.com');

        $this->actingAs($teacher)
            ->get('/student-dashboard')
            ->assertRedirect('/dashboard');
    }

    public function test_logout_terminates_authenticated_session(): void
    {
        $user = $this->makeUser(2, 'flow-logout@infixedu.com');

        $this->post('/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ]);
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
        $this->get('/student-dashboard')->assertRedirect('/login');
    }

    // =====================================================================
    // API Authentication Flow
    // =====================================================================

    #[DataProvider('apiRoleProvider')]
    public function test_api_user_can_login_and_receive_token(int $roleId, string $email): void
    {
        $this->makeApiUser($roleId, $email);

        $response = $this->postJson('/api/v2/login', [
            'email' => $email,
            'password' => self::PASSWORD,
        ]);

        $response->assertOk()->assertJson([
            'success' => true,
            'message' => 'Logged in successfully.',
        ]);

        $token = $response->json('data.accessToken');
        $this->assertIsString($token);
        $this->assertStringStartsWith('Bearer ', $token);
        $this->assertSame($roleId, $response->json('data.user.role_id'));

        // API login must not establish a browser (web guard) session.
        $this->assertGuest();
    }

    public static function apiRoleProvider(): array
    {
        return [
            'super admin' => [1, 'api-superadmin@infixedu.com'],
            'school admin' => [5, 'api-admin@infixedu.com'],
            'teacher' => [4, 'api-teacher@infixedu.com'],
            'student' => [2, 'api-student@infixedu.com'],
            'parent' => [3, 'api-parent@infixedu.com'],
            'accountant' => [6, 'api-accountant@infixedu.com'],
        ];
    }

    public function test_api_login_fails_with_incorrect_password(): void
    {
        $user = $this->makeApiUser(5, 'api-wrong-password@infixedu.com');

        $response = $this->postJson('/api/v2/login', [
            'email' => $user->email,
            'password' => 'definitely-wrong',
        ]);

        $response->assertStatus(401)->assertJson([
            'success' => false,
            'data' => null,
        ]);
        $this->assertNull($response->json('data.accessToken'));
    }

    public function test_api_login_fails_with_nonexistent_account(): void
    {
        $this->postJson('/api/v2/login', [
            'email' => 'api-nobody@infixedu.com',
            'password' => self::PASSWORD,
        ])->assertStatus(401)->assertJson([
            'success' => false,
            'data' => null,
        ]);
    }

    public function test_api_login_requires_credentials(): void
    {
        $this->postJson('/api/v2/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_api_inactive_user_cannot_login(): void
    {
        $user = $this->makeApiUser(5, 'api-inactive@infixedu.com', ['active_status' => 0]);

        $this->postJson('/api/v2/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertStatus(401)->assertJson([
            'success' => false,
            'data' => null,
        ]);
    }

    public function test_api_disabled_user_cannot_login(): void
    {
        $user = $this->makeApiUser(5, 'api-disabled@infixedu.com', ['access_status' => 0]);

        $this->postJson('/api/v2/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertStatus(401)->assertJson([
            'success' => false,
            'data' => null,
        ]);
    }

    public function test_api_token_can_access_protected_endpoint(): void
    {
        $this->makeApiUser(5, 'api-token-access@infixedu.com');
        $token = $this->apiLogin('api-token-access@infixedu.com');

        $this->withHeader('Authorization', $token)
            ->getJson('/api/v2/general-settings')
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_api_guest_cannot_access_protected_endpoint(): void
    {
        $this->getJson('/api/v2/general-settings')->assertStatus(401);
    }

    public function test_api_invalid_token_is_rejected(): void
    {
        $this->withHeader('Authorization', 'Bearer this-is-not-a-valid-token')
            ->getJson('/api/v2/general-settings')
            ->assertStatus(401);
    }

    public function test_api_missing_token_is_rejected(): void
    {
        $this->withHeader('Authorization', '')
            ->getJson('/api/v2/general-settings')
            ->assertStatus(401);
    }

    public function test_api_user_can_logout_and_token_is_revoked(): void
    {
        $user = $this->makeApiUser(5, 'api-logout@infixedu.com');
        $token = $this->apiLogin($user->email);

        $this->withHeader('Authorization', $token)
            ->getJson('/api/v2/general-settings')
            ->assertOk();

        $this->withHeader('Authorization', $token)
            ->postJson('/api/v2/auth/logout')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Logged out successfully',
            ]);

        $this->assertDatabaseHas('oauth_access_tokens', [
            'user_id' => $user->id,
            'revoked' => 1,
        ]);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', $token)
            ->getJson('/api/v2/general-settings')
            ->assertStatus(401);
    }

    public function test_web_login_does_not_issue_api_token(): void
    {
        $user = $this->makeUser(5, 'web-no-token@infixedu.com');

        $this->post('/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ]);

        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, DB::table('oauth_access_tokens')->where('user_id', $user->id)->count());
    }

    // =====================================================================
    // Helpers
    // =====================================================================

    private function makeUser(int $roleId, string $email, array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'full_name' => 'Flow Role '.$roleId,
            'email' => $email,
            'password' => Hash::make(self::PASSWORD),
            'role_id' => $roleId,
            'school_id' => 1,
            'is_administrator' => $roleId === 1 ? 'yes' : 'no',
            'active_status' => 1,
            'access_status' => 1,
        ], $overrides));
    }

    private function makeApiUser(int $roleId, string $email, array $overrides = []): User
    {
        $user = $this->makeUser($roleId, $email, $overrides);

        if ($roleId === 2) {
            SmStudent::factory()->create([
                'user_id' => $user->id,
                'role_id' => 2,
                'school_id' => 1,
                'academic_id' => 1,
            ]);
        } elseif ($roleId === 3) {
            SmParent::factory()->create([
                'user_id' => $user->id,
                'school_id' => 1,
            ]);
        } else {
            SmStaff::factory()->create([
                'user_id' => $user->id,
                'role_id' => $roleId,
                'school_id' => 1,
            ]);
        }

        return $user;
    }

    private function apiLogin(string $email): string
    {
        $response = $this->postJson('/api/v2/login', [
            'email' => $email,
            'password' => self::PASSWORD,
        ]);

        $response->assertOk();

        return $response->json('data.accessToken');
    }
}
