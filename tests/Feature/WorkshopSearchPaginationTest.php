<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkshopSearchPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_course_search_matches_names_and_respects_ownership(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $owner->courses()->create(['name' => 'Laravel Basics', 'duration' => 4, 'fee' => 100, 'difficulty' => 'Easy', 'is_active' => true]);
        $owner->courses()->create(['name' => 'Python Intro', 'duration' => 4, 'fee' => 100, 'difficulty' => 'Easy', 'is_active' => true]);
        $otherUser->courses()->create(['name' => 'Advanced Laravel', 'duration' => 8, 'fee' => 300, 'difficulty' => 'Hard', 'is_active' => true]);

        $this->actingAs($owner)->getJson(route('courses.search', ['search' => 'laravel']))
            ->assertOk()
            ->assertJsonCount(1, 'courses')
            ->assertJsonPath('courses.0.name', 'Laravel Basics');

        $this->actingAs($admin)->getJson(route('courses.search', ['search' => 'laravel']))
            ->assertOk()
            ->assertJsonCount(2, 'courses');

        $this->actingAs($owner)->getJson(route('courses.search'))->assertOk()->assertJsonCount(2, 'courses');
        $this->actingAs($owner)->getJson(route('courses.search', ['search' => 'missing']))->assertOk()->assertJsonCount(0, 'courses');
    }

    public function test_student_index_returns_the_view_and_data_endpoint_paginates_and_searches(): void
    {
        for ($number = 1; $number <= 23; $number++) {
            Student::query()->create(['name' => "Student {$number}", 'email' => "student{$number}@example.com", 'phone' => '123456789']);
        }
        Student::query()->create(['name' => 'John Smith', 'email' => 'john@example.com', 'phone' => '555000111']);
        $this->actingAs(User::factory()->create());

        $this->get(route('students.index'))->assertOk()->assertViewMissing('students')->assertSee('student-table-body');

        $this->getJson(route('students.data', ['page' => 1]))
            ->assertOk()
            ->assertJsonCount(10, 'students')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 3);

        $this->getJson(route('students.data', ['page' => 3]))->assertOk()->assertJsonCount(4, 'students');

        $this->getJson(route('students.data', ['search' => 'john', 'page' => 1]))
            ->assertOk()
            ->assertJsonCount(1, 'students')
            ->assertJsonPath('students.0.name', 'John Smith')
            ->assertJsonPath('last_page', 1);
    }

    public function test_search_endpoints_require_authentication(): void
    {
        $this->getJson(route('courses.search'))->assertUnauthorized();
        $this->getJson(route('students.data'))->assertUnauthorized();
    }
}
