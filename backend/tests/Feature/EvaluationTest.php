<?php

namespace Tests\Feature;

use App\Models\Evaluation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesTeam;
use Tests\TestCase;

class EvaluationTest extends TestCase
{
    use MakesTeam, RefreshDatabase;

    public function test_a_student_can_evaluate_a_teammate(): void
    {
        $t = $this->makeTeam();

        $this->actingAs($t['ana'])->post(route('evaluate.store', $t['ben']), $this->evaluationPayload())
            ->assertRedirect(route('dashboard', ['term' => 'Midterm']));

        $this->assertDatabaseHas('evaluations', [
            'evaluator_id' => $t['ana']->id, 'evaluatee_id' => $t['ben']->id, 'term' => 'Midterm',
            'team_id' => $t['team']->id, 'contribution' => 4,
        ]);
    }

    public function test_submitting_again_updates_instead_of_duplicating(): void
    {
        $t = $this->makeTeam();
        $url = route('evaluate.store', $t['ben']);

        $this->actingAs($t['ana'])->post($url, $this->evaluationPayload());
        $this->actingAs($t['ana'])->post($url, $this->evaluationPayload([
            'ratings' => ['quality' => 5], 'strengths' => 'Updated: excellent documentation and tidy commits.',
        ]));

        $this->assertSame(1, Evaluation::count());
        $this->assertDatabaseHas('evaluations', ['quality' => 5, 'strengths' => 'Updated: excellent documentation and tidy commits.']);
    }

    public function test_the_same_teammate_can_be_evaluated_in_both_terms(): void
    {
        $t = $this->makeTeam();
        $url = route('evaluate.store', $t['ben']);

        $this->actingAs($t['ana'])->post($url, $this->evaluationPayload(['term' => 'Midterm']));
        $this->actingAs($t['ana'])->post($url, $this->evaluationPayload(['term' => 'Final']));

        $this->assertSame(2, Evaluation::count());
    }

    public function test_every_rating_is_required_and_must_be_1_to_5(): void
    {
        $t = $this->makeTeam();
        $payload = $this->evaluationPayload();
        unset($payload['ratings']['quality']);
        $payload['ratings']['teamwork'] = 6;

        $this->actingAs($t['ana'])->post(route('evaluate.store', $t['ben']), $payload)
            ->assertSessionHasErrors(['ratings.quality', 'ratings.teamwork']);

        $this->assertSame(0, Evaluation::count());
    }

    public function test_comments_must_be_long_enough_and_not_too_long(): void
    {
        $t = $this->makeTeam();

        $this->actingAs($t['ana'])->post(route('evaluate.store', $t['ben']), $this->evaluationPayload(['strengths' => 'too short']))
            ->assertSessionHasErrors('strengths');
        $this->actingAs($t['ana'])->post(route('evaluate.store', $t['ben']), $this->evaluationPayload(['improvements' => str_repeat('x', 501)]))
            ->assertSessionHasErrors('improvements');
    }

    public function test_an_unknown_term_is_rejected(): void
    {
        $t = $this->makeTeam();

        $this->actingAs($t['ana'])->post(route('evaluate.store', $t['ben']), $this->evaluationPayload(['term' => 'Prelim']))
            ->assertSessionHasErrors('term');
    }

    public function test_the_edit_form_is_prefilled_with_the_students_own_evaluation(): void
    {
        $t = $this->makeTeam();
        $this->writeEvaluation($t['team'], $t['ana'], $t['ben'], 'My own earlier comment about Ben.');

        $this->actingAs($t['ana'])->get(route('evaluate.create', $t['ben']))
            ->assertOk()->assertSee('My own earlier comment about Ben.');
    }

    public function test_a_student_can_delete_their_own_evaluation(): void
    {
        $t = $this->makeTeam();
        $evaluation = $this->writeEvaluation($t['team'], $t['ana'], $t['ben']);

        $this->actingAs($t['ana'])->delete(route('evaluations.destroy', $evaluation))->assertRedirect();
        $this->assertModelMissing($evaluation);
    }

    public function test_dashboard_shows_progress_for_the_selected_term(): void
    {
        $t = $this->makeTeam();
        $this->writeEvaluation($t['team'], $t['ana'], $t['ben']);

        $this->actingAs($t['ana'])->get(route('dashboard'))->assertOk()->assertSee('1 of 2 done');
        $this->actingAs($t['ana'])->get(route('dashboard', ['term' => 'Final']))->assertOk()->assertSee('0 of 2 done');
    }

    public function test_student_can_update_their_profile(): void
    {
        $t = $this->makeTeam();

        $this->actingAs($t['ana'])->put(route('team.profile'), ['name' => 'Ana Marie Reyes', 'project_role' => 'Technical Writer'])
            ->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $t['ana']->id, 'name' => 'Ana Marie Reyes', 'project_role' => 'Technical Writer']);

        $this->actingAs($t['ana'])->put(route('team.profile'), ['name' => 'Ana', 'project_role' => 'Hacker'])
            ->assertSessionHasErrors('project_role');
    }
}
