<?php

namespace Tests\Feature;

use App\Models\GradeEntry;
use App\Models\GradeSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesTeam;
use Tests\TestCase;

class GradeTest extends TestCase
{
    use MakesTeam, RefreshDatabase;

    private function seedGrades($team, $ana, $released = true): void
    {
        GradeSetting::create(['team_id' => $team->id, 'term' => 'Final', 'peer_weight' => 20, 'released' => $released]);
        GradeEntry::create(['team_id' => $team->id, 'term' => 'Final', 'user_id' => $ana->id, 'group_grade' => 90, 'adjustment' => 0]);
    }

    public function test_adviser_can_save_grades(): void
    {
        ['adviser' => $adviser, 'team' => $team, 'ana' => $ana] = $this->makeTeam();
        $this->actingAs($adviser)->put(route('adviser.grades.update', $team), [
            'term' => 'Final', 'peer_weight' => 25, 'released' => 1,
            'rows' => [$ana->id => ['group_grade' => 92, 'adjustment' => 1]],
        ])->assertRedirect();
        $this->assertDatabaseHas('grade_settings', ['team_id' => $team->id, 'term' => 'Final', 'peer_weight' => 25, 'released' => 1]);
        $this->assertDatabaseHas('grade_entries', ['user_id' => $ana->id, 'group_grade' => 92]);
    }

    public function test_invalid_weight_is_rejected(): void
    {
        ['adviser' => $adviser, 'team' => $team] = $this->makeTeam();
        $this->actingAs($adviser)->put(route('adviser.grades.update', $team), ['term' => 'Final', 'peer_weight' => 150])
            ->assertSessionHasErrors('peer_weight');
    }

    public function test_student_cannot_open_adviser_grades_or_save(): void
    {
        ['team' => $team, 'ana' => $ana] = $this->makeTeam();
        $this->actingAs($ana)->get(route('adviser.grades'))->assertRedirect();
        $this->actingAs($ana)->put(route('adviser.grades.update', $team), ['term' => 'Final', 'peer_weight' => 50])->assertRedirect();
        $this->assertDatabaseMissing('grade_settings', ['team_id' => $team->id]);
    }

    public function test_student_sees_nothing_until_released(): void
    {
        ['team' => $team, 'ana' => $ana] = $this->makeTeam();
        $this->seedGrades($team, $ana, false);
        $this->actingAs($ana)->get(route('grade.show'))->assertOk()->assertSee('Not released yet');
    }

    public function test_student_sees_only_final_grade_not_peer_scores(): void
    {
        ['team' => $team, 'ana' => $ana, 'ben' => $ben, 'cy' => $cy] = $this->makeTeam();
        $this->writeEvaluation($team, $ben, $ana, 'SECRET-STRENGTH-MARKER', 'Needs nothing', 4, 'Final');
        $this->writeEvaluation($team, $cy, $ana, 'Good work', 'SECRET-IMPROVE-MARKER', 4, 'Final');
        $this->seedGrades($team, $ana);
        $res = $this->actingAs($ana)->get(route('grade.show'));
        $res->assertOk()->assertSee('Released');
        $res->assertDontSee('SECRET-STRENGTH-MARKER')->assertDontSee('SECRET-IMPROVE-MARKER')->assertDontSee('Peer %');
    }

    public function test_api_requires_token_and_released_grades(): void
    {
        config(['grading.api_token' => 'secret-token']);
        ['team' => $team, 'ana' => $ana] = $this->makeTeam();
        $this->getJson('/api/v1/grades?team='.$team->code.'&term=Final')->assertStatus(401);
        $h = ['Authorization' => 'Bearer secret-token'];
        $this->seedGrades($team, $ana, false);
        $this->getJson('/api/v1/grades?team='.$team->code.'&term=Final', $h)->assertStatus(409);
        GradeSetting::where('team_id', $team->id)->update(['released' => true]);
        $this->getJson('/api/v1/grades?team='.$team->code.'&term=Final', $h)->assertOk()->assertJsonStructure(['grades' => [['student_id', 'final_percent', 'grade', 'result']]]);
    }

    public function test_api_is_off_without_a_token(): void
    {
        config(['grading.api_token' => null]);
        $this->getJson('/api/v1/grades?team=X&term=Final')->assertStatus(503);
    }
}
