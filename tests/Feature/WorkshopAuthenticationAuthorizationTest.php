<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WorkshopAuthenticationAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_hashed_regular_user_and_logs_them_in(): void
    {
        $this->post(route('register.store'), ['name' => 'Asha', 'email' => 'asha@example.com', 'password' => 'Password123!', 'password_confirmation' => 'Password123!', 'role' => 'admin'])->assertRedirect(route('courses.index'));
        $user = User::query()->where('email', 'asha@example.com')->firstOrFail();
        $this->assertSame('user', $user->role);
        $this->assertTrue(Hash::check('Password123!', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_validation_login_logout_and_protected_routes(): void
    {
        $user = User::factory()->create(['password' => 'Password123!']);
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('courses.index'))->assertRedirect(route('login'));
        $this->from(route('register'))->post(route('register.store'), ['name' => '', 'email' => 'invalid', 'password' => 'Password123!', 'password_confirmation' => 'Wrong123!'])->assertSessionHasErrors(['name', 'email', 'password']);
        $this->post(route('login.attempt'), ['email' => $user->email, 'password' => 'wrong-password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post(route('login.attempt'), ['email' => $user->email, 'password' => 'Password123!'])->assertRedirect(route('courses.index'));
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_course_owner_isolation_admin_access_and_server_assigned_owner(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $course = $owner->courses()->create(['name' => 'Owner Course', 'duration' => 4, 'fee' => 100, 'difficulty' => 'Easy', 'is_active' => true]);
        $this->actingAs($otherUser)->get(route('courses.index'))->assertDontSee('Owner Course');
        $this->actingAs($otherUser)->get(route('courses.show', $course))->assertForbidden();
        $this->actingAs($otherUser)->delete(route('courses.destroy', $course))->assertForbidden();
        $this->actingAs($admin)->get(route('courses.show', $course))->assertOk()->assertSee('Owner Course');
        $this->actingAs($otherUser)->post(route('courses.store'), ['name' => 'My Course', 'duration' => 4, 'fee' => 100, 'difficulty' => 'Easy', 'user_id' => $owner->id])->assertRedirect(route('courses.index'));
        $this->assertDatabaseHas('courses', ['name' => 'My Course', 'user_id' => $otherUser->id]);
    }

    public function test_students_are_shared_by_all_authenticated_users(): void
    {
        $student = Student::query()->create(['name' => 'Shared Student', 'email' => 'shared@example.com', 'phone' => '123456789']);
        $this->actingAs(User::factory()->create())->get(route('students.show', $student))->assertOk()->assertSee('Shared Student');
    }
}
