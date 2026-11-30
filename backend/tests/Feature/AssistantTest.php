<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Services\FeedbackAssistant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesTeam;
use Tests\TestCase;

/** Emerging technology: AI Feedback Assistant */
class AssistantTest extends TestCase
{
    use MakesTeam, RefreshDatabase;

    public function test_student_gets_coaching_for_a_vague_comment(): void
    {
        $t = $this->makeTeam();

        $this->actingAs($t['ana'])->postJson(route('assistant.coach'), ['text' => 'she is good', 'kind' => 'strengths'])
            ->assertOk()
            ->assertJsonStructure(['score', 'label', 'tips', 'flags', 'source'])
            ->assertJsonPath('source', 'local')
            ->assertJson(fn ($json) => $json->where('score', fn ($s) => $s < 50)->etc());
    }

    public function test_a_specific_comment_scores_high_and_a_harsh_one_is_flagged(): void
    {
        $assistant = app(FeedbackAssistant::class);

        $good = $assistant->coach('She finished the login page before the deadline and helped me fix my layout bugs during our meeting.');
        $this->assertGreaterThanOrEqual(75, $good['score']);

        $harsh = $assistant->coach('He is so lazy and useless', 'improvements');
        $this->assertNotEmpty($harsh['flags']);
    }

    public function test_coach_requires_text_and_a_signed_in_student(): void
    {
        $t = $this->makeTeam();

        $this->actingAs($t['ana'])->postJson(route('assistant.coach'), ['text' => ''])->assertStatus(422);
        $this->postJson(route('assistant.coach'), ['text' => 'hello there'])->assertStatus(401);
        $this->actingAs($t['adviser'])->postJson(route('assistant.coach'), ['text' => 'hello there'])->assertRedirect();
    }

    public function test_adviser_gets_a_summary_of_feedback_received_by_a_student(): void
    {
        $t = $this->makeTeam();
        $this->writeEvaluation($t['team'], $t['ben'], $t['ana'], 'Keeps the team organized and shares clear task lists.', 'Could delegate more tasks to others.', 5);
        $this->writeEvaluation($t['team'], $t['cy'], $t['ana'], 'Very supportive and explains requirements well.', 'Please post meeting notes sooner.', 4);

        $this->actingAs($t['adviser'])
            ->getJson(route('adviser.teams.students.insights', ['team' => $t['team'], 'student' => $t['ana'], 'term' => 'Midterm']))
            ->assertOk()
            ->assertJsonPath('overall', 4.5)
            ->assertJsonPath('source', 'local')
            ->assertJsonStructure(['summary', 'strengths', 'concerns', 'themes', 'flags']);
    }

    public function test_summary_for_a_student_without_evaluations_is_handled(): void
    {
        $t = $this->makeTeam();

        $this->actingAs($t['adviser'])
            ->getJson(route('adviser.teams.students.insights', ['team' => $t['team'], 'student' => $t['ana']]))
            ->assertOk()->assertJsonPath('summary', 'No evaluations received yet.');
    }

    public function test_summary_is_limited_to_the_advisers_own_team_members(): void
    {
        $t = $this->makeTeam();
        $outsider = User::factory()->inTeam(Team::factory()->create())->create();

        $this->actingAs($t['adviser'])
            ->getJson(route('adviser.teams.students.insights', ['team' => $t['team'], 'student' => $outsider]))
            ->assertNotFound();
    }

    public function test_gemini_answer_is_used_when_configured(): void
    {
        config(['peerapirEval.ai.driver' => 'gemini', 'peerapirEval.ai.gemini.key' => 'test-key']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => json_encode([
                    'score' => 88, 'label' => 'Great', 'tips' => ['Nice and specific.'], 'flags' => [],
                ])]]]]],
            ]),
        ]);

        $result = app(FeedbackAssistant::class)->coach('She helped me debug the login form.');

        $this->assertSame('ai:gemini', $result['source']);
        $this->assertSame(88, $result['score']);
        Http::assertSentCount(1);
    }

    public function test_it_falls_back_to_local_analysis_when_the_ai_provider_fails(): void
    {
        config(['peerapirEval.ai.driver' => 'anthropic', 'peerapirEval.ai.anthropic.key' => 'test-key']);
        Http::fake(['api.anthropic.com/*' => Http::response('server error', 500)]);

        $result = app(FeedbackAssistant::class)->coach('she is good');

        $this->assertSame('local', $result['source']);
    }

    public function test_the_ai_is_never_called_when_no_key_is_set(): void
    {
        config(['peerapirEval.ai.driver' => 'gemini', 'peerapirEval.ai.gemini.key' => null]);
        Http::fake();

        app(FeedbackAssistant::class)->coach('she is good');

        Http::assertNothingSent();
    }
}
