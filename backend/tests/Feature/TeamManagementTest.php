<?php

namespace Tests\Feature;

use App\Models\Evaluation;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesTeam;
use Tests\TestCase;

class TeamManagementTest extends TestCase
{
    use MakesTeam, RefreshDatabase;

    public function test_adviser_creates_a_team_and_the_code_is_uppercased(): void
    {
        $t = $this->makeTeam();

        $this->actingAs($t['adviser'])->post(route('adviser.teams.store'), [
            'name' => 'Team Charlie', 'project' => 'Student Clearance System', 'code' => 'cap-charlie',
        ])->assertRedirect(route('adviser.teams.index'));

        $this->assertDatabaseHas('teams', ['code' => 'CAP-CHARLIE', 'adviser_id' => $t['adviser']->id]);
    }

    public function test_team_form_is_validated(): void
    {
        $t = $this->makeTeam();

        $this->actingAs($t['adviser'])->post(route('adviser.teams.store'), ['name' => 'T', 'project' => 'x', 'code' => 'a b'])
            ->assertSessionHasErrors(['name', 'project', 'code']);

        $this->actingAs($t['adviser'])->post(route('adviser.teams.store'), ['name' => 'Team Dup', 'project' => 'Some project', 'code' => 'cap-test'])
            ->assertSessionHasErrors('code');
    }

    public function test_adviser_updates_a_team(): void
    {
        $t = $this->makeTeam();

        $this->actingAs($t['adviser'])->put(route('adviser.teams.update', $t['team']), [
            'name' => 'Renamed Team', 'project' => 'A brand new project', 'code' => 'CAP-TEST',
        ])->assertRedirect(route('adviser.teams.index'));

        $this->assertDatabaseHas('teams', ['id' => $t['team']->id, 'name' => 'Renamed Team']);
    }

    public function test_deleting_a_team_removes_its_evaluations_and_unassigns_students(): void
    {
        $t = $this->makeTeam();
        $this->writeEvaluation($t['team'], $t['ana'], $t['ben']);

        $this->actingAs($t['adviser'])->delete(route('adviser.teams.destroy', $t['team']))->assertRedirect(route('adviser.teams.index'));

        $this->assertModelMissing($t['team']);
        $this->assertSame(0, Evaluation::count());
        $this->assertNull($t['ana']->fresh()->team_id);
    }

    public function test_removing_a_member_deletes_evaluations_they_gave_or_received(): void
    {
        $t = $this->makeTeam();
        $this->writeEvaluation($t['team'], $t['ana'], $t['ben']);
        $this->writeEvaluation($t['team'], $t['cy'], $t['ana']);
        $keep = $this->writeEvaluation($t['team'], $t['ben'], $t['cy']);

        $this->actingAs($t['adviser'])->delete(route('adviser.teams.members.destroy', [$t['team'], $t['ana']]))->assertRedirect();

        $this->assertNull($t['ana']->fresh()->team_id);
        $this->assertSame(1, Evaluation::count());
        $this->assertModelExists($keep);
    }

    public function test_an_adviser_cannot_remove_a_student_from_a_different_team(): void
    {
        $t = $this->makeTeam();
        $outsider = User::factory()->inTeam(Team::factory()->create())->create();

        $this->actingAs($t['adviser'])->delete(route('adviser.teams.members.destroy', [$t['team'], $outsider]))->assertNotFound();
    }

    public function test_results_page_shows_averages_and_completion(): void
    {
        $t = $this->makeTeam();
        $this->writeEvaluation($t['team'], $t['ben'], $t['ana'], rating: 5);
        $this->writeEvaluation($t['team'], $t['cy'], $t['ana'], rating: 3);

        $this->actingAs($t['adviser'])->get(route('adviser.results', ['team' => $t['team']->id]))
            ->assertOk()
            ->assertSee('Ana Reyes')
            ->assertSee('4.0')
            ->assertSee('2 of 6 evaluations submitted');
    }

    public function test_csv_export_contains_the_evaluations(): void
    {
        $t = $this->makeTeam();
        $this->writeEvaluation($t['team'], $t['ben'], $t['ana'], 'Great teammate with clean code.');

        $response = $this->actingAs($t['adviser'])->get(route('adviser.results.export', ['team' => $t['team'], 'term' => 'Midterm']));

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Evaluatee', $csv);
        $this->assertStringContainsString('Ana Reyes', $csv);
        $this->assertStringContainsString('Ben Cruz', $csv);
        $this->assertStringContainsString('Great teammate with clean code.', $csv);
    }
}
