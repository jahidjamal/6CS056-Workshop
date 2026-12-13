<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MvcRefactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_layout_shows_navbar_with_active_link_and_footer_on_student_and_course_pages(): void
    {
        $this->get(route('students.index'))
            ->assertOk()
            ->assertSee('Training Institute')
            ->assertSee('class="active"', false)
            ->assertSee('Training Institute Management System')
            ->assertSee('No students found.');

        $this->get(route('courses.create'))
            ->assertOk()
            ->assertSee('Training Institute Management System')
            ->assertSee('name="is_active" value="0"', false);
    }

    public function test_student_can_be_created_and_success_alert_is_shown(): void
    {
        $this->followingRedirects()
            ->post(route('students.store'), [
                'name' => 'Ada Lovelace',
                'email' => 'ada@example.com',
                'phone' => '0123456789',
                'address' => 'London',
                'date_of_birth' => '2000-01-15',
            ])
            ->assertOk()
            ->assertSee('Student Ada Lovelace created successfully!');

        $this->assertDatabaseHas('students', ['email' => 'ada@example.com']);
    }

    public function test_invalid_student_shows_errors_and_keeps_old_input(): void
    {
        $this->from(route('students.create'))
            ->followingRedirects()
            ->post(route('students.store'), ['name' => 'Kept Name', 'email' => '', 'phone' => ''])
            ->assertOk()
            ->assertSee('The email field is required.')
            ->assertSee('The phone field is required.')
            ->assertSee('value="Kept Name"', false);

        $this->assertDatabaseCount('students', 0);
    }

    public function test_duplicate_email_is_a_validation_error(): void
    {
        $student = Student::create(['name' => 'First', 'email' => 'same@example.com', 'phone' => '111']);

        $this->from(route('students.create'))
            ->post(route('students.store'), ['name' => 'Second', 'email' => $student->email, 'phone' => '222'])
            ->assertRedirect(route('students.create'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('students', 1);
    }

    public function test_student_can_be_updated_keeping_the_same_email(): void
    {
        $student = Student::create(['name' => 'Old Name', 'email' => 'keep@example.com', 'phone' => '111']);

        $this->put(route('students.update', $student), [
            'name' => 'New Name',
            'email' => 'keep@example.com',
            'phone' => '111',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('students.show', $student));

        $this->assertSame('New Name', $student->fresh()->name);
    }

    public function test_student_detail_shows_formatted_date_of_birth_and_age(): void
    {
        $student = Student::create([
            'name' => 'Grace',
            'email' => 'grace@example.com',
            'phone' => '111',
            'date_of_birth' => now()->subYears(20)->subDay()->toDateString(),
        ]);

        $this->get(route('students.show', $student))
            ->assertOk()
            ->assertSee($student->date_of_birth->format('d M Y'))
            ->assertSee('<strong>Age:</strong> 20', false);

        $this->get(route('students.edit', $student))
            ->assertSee('value="'.$student->date_of_birth->format('Y-m-d').'"', false);
    }

    public function test_student_can_be_deleted_with_success_message(): void
    {
        $student = Student::create(['name' => 'Gone', 'email' => 'gone@example.com', 'phone' => '111']);

        $this->followingRedirects()
            ->delete(route('students.destroy', $student))
            ->assertOk()
            ->assertSee('Student deleted successfully!');

        $this->assertModelMissing($student);
    }

    public function test_missing_records_return_404(): void
    {
        $this->get('/students/9999')->assertNotFound();
        $this->get('/courses/9999')->assertNotFound();
    }

    public function test_course_crud_with_validation_and_unchecked_active_box(): void
    {
        $this->from(route('courses.create'))
            ->post(route('courses.store'), ['name' => '', 'duration' => 0, 'fee' => -1, 'difficulty' => 'Unknown'])
            ->assertRedirect(route('courses.create'))
            ->assertSessionHasErrors(['name', 'duration', 'fee', 'difficulty']);

        $this->post(route('courses.store'), [
            'name' => 'Laravel Basics',
            'duration' => 6,
            'fee' => 250,
            'difficulty' => 'Easy',
            'is_active' => '1',
        ])->assertRedirect(route('courses.index'))
            ->assertSessionHas('success', 'Course Laravel Basics created successfully!');

        $course = Course::firstOrFail();

        $this->put(route('courses.update', $course), [
            'name' => 'Laravel Basics',
            'duration' => 6,
            'fee' => 250,
            'difficulty' => 'Medium',
            'is_active' => '0',
        ])->assertRedirect(route('courses.show', $course));

        $this->assertFalse($course->fresh()->is_active);
        $this->get(route('courses.edit', $course))->assertSee('<option value="Medium" selected', false);

        $this->delete(route('courses.destroy', $course))
            ->assertRedirect(route('courses.index'))
            ->assertSessionHas('success', 'Course deleted successfully!');

        $this->assertModelMissing($course);
    }
}
