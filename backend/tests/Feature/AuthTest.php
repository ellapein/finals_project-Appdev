<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesTeam;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use MakesTeam, RefreshDatabase;

    public function test_login_page_is_shown_to_guests(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Sign in');
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('adviser.results'))->assertRedirect(route('login'));
    }

    public function test_student_logs_in_and_lands_on_dashboard(): void
    {
        $t = $this->makeTeam();

        $this->post('/login', ['email' => $t['ana']->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($t['ana']);
    }

    public function test_adviser_logs_in_and_lands_on_results(): void
    {
        $t = $this->makeTeam();

        $this->post('/login', ['email' => $t['adviser']->email, 'password' => 'password'])
            ->assertRedirect(route('adviser.results'));
    }

    public function test_wrong_password_is_rejected_with_a_friendly_message(): void
    {
        $t = $this->makeTeam();

        $this->from('/login')->post('/login', ['email' => $t['ana']->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_student_registers_with_a_team_code(): void
    {
        $t = $this->makeTeam();

        $this->post('/register', [
            'role' => 'student', 'name' => 'New Student', 'student_id' => '2023-0999',
            'team_code' => 'cap-test', 'email' => 'new@student.test',
            'password' => 'password1', 'password_confirmation' => 'password1',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', ['email' => 'new@student.test', 'team_id' => $t['team']->id, 'role' => 'student']);
    }

    public function test_registration_fails_with_an_unknown_team_code(): void
    {
        $this->post('/register', [
            'role' => 'student', 'name' => 'New Student', 'student_id' => '2023-0999',
            'team_code' => 'NOPE-NOPE', 'email' => 'new@student.test',
            'password' => 'password1', 'password_confirmation' => 'password1',
        ])->assertSessionHasErrors('team_code');

        $this->assertDatabaseMissing('users', ['email' => 'new@student.test']);
    }

    public function test_registration_validates_password_and_student_id(): void
    {
        Team::factory()->create(['code' => 'CAP-TEST']);

        $this->post('/register', [
            'role' => 'student', 'name' => 'X', 'student_id' => 'abc', 'team_code' => 'CAP-TEST',
            'email' => 'bad', 'password' => 'short', 'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['name', 'student_id', 'email', 'password']);
    }

    public function test_adviser_registration_needs_the_access_code(): void
    {
        $base = ['role' => 'adviser', 'name' => 'Prof. New', 'email' => 'prof@sorsu.test', 'password' => 'password1', 'password_confirmation' => 'password1'];

        $this->post('/register', $base + ['access_code' => 'wrong'])->assertSessionHasErrors('access_code');
        $this->assertDatabaseMissing('users', ['email' => 'prof@sorsu.test']);

        $this->post('/register', $base + ['access_code' => config('peerapirEval.adviser_code')])
            ->assertRedirect(route('adviser.results'));
        $this->assertDatabaseHas('users', ['email' => 'prof@sorsu.test', 'role' => 'adviser']);
    }

    public function test_logout_signs_the_user_out(): void
    {
        $t = $this->makeTeam();

        $this->actingAs($t['ana'])->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_demo_seeder_creates_accounts_once(): void
    {
        $this->seed();
        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('evaluations', 3);

        $this->seed(); // running again must not duplicate
        $this->assertDatabaseCount('users', 5);
        $this->assertTrue(User::where('email', 'adviser@sorsu.edu.ph')->exists());
    }
}
