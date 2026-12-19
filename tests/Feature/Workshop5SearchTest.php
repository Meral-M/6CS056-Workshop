<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Workshop5SearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_course_search_page_and_results_respect_user_role(): void
    {
        $regularUser = User::factory()->create();
        $adminUser = User::factory()->create(['role' => 'admin']);
        $regularCourse = $regularUser->courses()->create([
            'name' => 'Regular Workshop Course',
            'description' => 'Regular user course',
            'duration' => 6,
            'fee' => 150,
            'difficulty' => 'Easy',
        ]);
        $adminCourse = $adminUser->courses()->create([
            'name' => 'Admin Workshop Course',
            'description' => 'Admin user course',
            'duration' => 10,
            'fee' => 250,
            'difficulty' => 'Medium',
        ]);

        $this->actingAs($regularUser)
            ->get(route('courses.index'))
            ->assertOk()
            ->assertSee('course-search')
            ->assertSee($regularCourse->name)
            ->assertDontSee($adminCourse->name);

        $this->getJson(route('courses.search', ['search' => 'Workshop']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['name' => $regularCourse->name]);

        $this->actingAs($adminUser)
            ->getJson(route('courses.search', ['search' => 'Workshop']))
            ->assertOk()
            ->assertJsonCount(2);
    }

    public function test_student_data_searches_and_paginates(): void
    {
        $user = User::factory()->create();

        for ($number = 1; $number <= 25; $number++) {
            Student::create([
                'name' => "Workshop Student {$number}",
                'email' => "workshop-student-{$number}@example.test",
                'phone' => '980000'.str_pad((string) $number, 4, '0', STR_PAD_LEFT),
                'address' => 'Kathmandu',
                'date_of_birth' => '2000-01-31',
            ]);
        }

        $this->actingAs($user)
            ->getJson(route('students.data', ['page' => 2]))
            ->assertOk()
            ->assertJsonCount(10, 'students')
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 3);

        $this->getJson(route('students.data', [
            'page' => 2,
            'search' => 'workshop-student-1@example.test',
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'students')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 1)
            ->assertJsonFragment(['name' => 'Workshop Student 1']);
    }
}
