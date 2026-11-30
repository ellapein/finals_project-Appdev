<?php

namespace Tests\Feature;

use App\Models\Evaluation;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesTeam;
use Tests\TestCase;

/**
 * THE core requirement: members evaluate each other but can never see what teammates wrote about them.
 */
class PrivacyTest extends TestCase
{
    use MakesTeam, RefreshDatabase;

    private const ABOUT_ANA = 'BEN-WROTE-THIS-ABOUT-ANA';
    private const ABOUT_CY = 'ANA-WROTE-THIS-ABOUT-CY';

    private array $t;

    protected function setUp(): void
    {
        parent::setUp();
        $this->t = $this->makeTeam();
        $this->writeEvaluation($this->t['team'], $this->t['ben'], $this->t['ana'], self::ABOUT_ANA);
        $this->writeEvaluation($this->t['team'], $this->t['ana'], $this->t['cy'], self::ABOUT_CY);
    }

    public function test_a_student_never_sees_what_a_teammate_wrote_about_them(): void
    {
        $ana = $this->t['ana'];

        foreach ([route('dashboard'), route('evaluations.index'), route('team.show'), route('guide')] as $url) {
            $this->actingAs($ana)->get($url)->assertOk()->assertDontSee(self::ABOUT_ANA);
        }
    }

    public function test_a_student_sees_only_the_evaluations_they_wrote(): void
    {
        $this->actingAs($this->t['ana'])->get(route('evaluations.index'))
            ->assertOk()
            ->assertSee(self::ABOUT_CY)
            ->assertDontSee(self::ABOUT_ANA);

        $this->actingAs($this->t['ben'])->get(route('evaluations.index'))
            ->assertOk()
            ->assertSee(self::ABOUT_ANA)
            ->assertDontSee(self::ABOUT_CY);
    }

    public function test_the_edit_form_never_reveals_an_evaluation_written_about_the_student(): void
    {
        // Ana opens the form to evaluate Ben: it must be empty, not pre-filled with Ben's evaluation of Ana.
        $this->actingAs($this->t['ana'])->get(route('evaluate.create', $this->t['ben']))
            ->assertOk()
            ->assertDontSee(self::ABOUT_ANA);
    }

    public function test_a_student_cannot_delete_someone_elses_evaluation(): void
    {
        $evaluation = Evaluation::where('evaluator_id', $this->t['ben']->id)->firstOrFail();

        $this->actingAs($this->t['ana'])->delete(route('evaluations.destroy', $evaluation))->assertForbidden();
        $this->assertModelExists($evaluation);
    }

    public function test_a_student_cannot_evaluate_themselves(): void
    {
        $this->actingAs($this->t['ana'])->get(route('evaluate.create', $this->t['ana']))->assertNotFound();
        $this->actingAs($this->t['ana'])->post(route('evaluate.store', $this->t['ana']), $this->evaluationPayload())->assertNotFound();
    }

    public function test_a_student_cannot_evaluate_someone_from_another_team(): void
    {
        $other = User::factory()->inTeam(Team::factory()->create())->create();

        $this->actingAs($this->t['ana'])->get(route('evaluate.create', $other))->assertNotFound();
        $this->actingAs($this->t['ana'])->post(route('evaluate.store', $other), $this->evaluationPayload())->assertNotFound();
    }

    public function test_students_are_kept_out_of_adviser_pages(): void
    {
        $team = $this->t['team'];

        foreach ([
            route('adviser.results'),
            route('adviser.teams.index'),
            route('adviser.results.export', $team),
            route('adviser.teams.students.insights', [$team, $this->t['ana']]),
        ] as $url) {
            $this->actingAs($this->t['ana'])->get($url)->assertRedirect(route('dashboard'));
        }
    }

    public function test_the_adviser_can_see_every_evaluation_of_the_team(): void
    {
        $this->actingAs($this->t['adviser'])->get(route('adviser.results', ['team' => $this->t['team']->id]))
            ->assertOk()
            ->assertSee(self::ABOUT_ANA)
            ->assertSee(self::ABOUT_CY);
    }

    public function test_another_adviser_cannot_see_or_export_the_team(): void
    {
        $stranger = User::factory()->adviser()->create();
        $team = $this->t['team'];

        $this->actingAs($stranger)->get(route('adviser.results.export', $team))->assertForbidden();
        $this->actingAs($stranger)->get(route('adviser.teams.edit', $team))->assertForbidden();
        $this->actingAs($stranger)->get(route('adviser.teams.students.insights', [$team, $this->t['ana']]))->assertForbidden();

        $this->actingAs($stranger)->get(route('adviser.results'))->assertOk()->assertDontSee(self::ABOUT_ANA);
    }
}
