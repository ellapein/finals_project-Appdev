<?php

namespace App\Services;

use App\Support\Peer;
use Illuminate\Support\Collection;

/**
 * EMERGING TECHNOLOGY: AI Feedback Assistant (natural-language processing).
 *
 *  1. coach()     – students: checks a draft comment and suggests how to make it specific and constructive.
 *  2. summarize() – advisers: turns the evaluations one student received into themes, strengths, concerns and flags.
 *
 */
class FeedbackAssistant
{
    private const VAGUE = ['good', 'nice', 'okay', 'ok', 'fine', 'great', 'bad', 'cool', 'alright', 'best', 'nothing'];
    private const HARSH = ['lazy', 'stupid', 'useless', 'dumb', 'idiot', 'hate', 'worthless', 'incompetent', 'annoying', 'selfish', 'clueless', 'trash'];
    private const EXAMPLE_HINTS = ['for example', 'for instance', 'e.g', 'because', 'when ', 'during', 'after ', 'before ', 'last week', 'yesterday', 'sprint', 'meeting', 'deadline', 'submitted', 'finished', 'fixed', 'created', 'wrote', 'helped', 'built', 'designed', 'tested', 'presented', 'documented'];
    private const ACTION_HINTS = ['could', 'should', 'please', 'try', 'suggest', 'would help', 'next time', 'consider', 'need to', 'needs to', 'be more', 'more '];
    private const POSITIVE = ['helpful', 'organized', 'supportive', 'reliable', 'clear', 'neat', 'excellent', 'creative', 'responsible', 'leader', 'on time', 'complete', 'thorough', 'cooperative', 'dedicated', 'initiative'];
    private const NEGATIVE = ['late', 'delay', 'delayed', 'missed', 'absent', 'unresponsive', 'slow', 'rarely', 'never', 'lack', 'forgot', 'careless', 'disorganized', 'incomplete', 'ignored'];
    private const STOP = ['the', 'and', 'for', 'that', 'with', 'she', 'her', 'his', 'him', 'they', 'them', 'our', 'was', 'were', 'are', 'but', 'you', 'your', 'can', 'could', 'should', 'would', 'have', 'has', 'had', 'this', 'from', 'more', 'also', 'always', 'very', 'much', 'many', 'some', 'when', 'what', 'will', 'just', 'than', 'then', 'into', 'about', 'please', 'before', 'after', 'each', 'every', 'team', 'member'];

    public function __construct(private LlmClient $llm)
    {
    }

    /* ------------------------------------------------------------------ */
    /* 1. Student: comment coach                                           */
    /* ------------------------------------------------------------------ */

    public function coach(string $text, string $kind = 'strengths'): array
    {
        $kind = $kind === 'improvements' ? 'improvements' : 'strengths';
        $local = $this->coachLocal($text, $kind);

        if ($this->llm->enabled()) {
            $ai = $this->llm->json(
                'You are a writing coach helping a university student give peer feedback to a capstone teammate. '
                . 'Reply ONLY with JSON: {"score": integer 0-100, "label": string, "tips": [up to 3 short, friendly, actionable strings], "flags": [strings, empty if none]}. '
                . 'Good feedback is specific (mentions a concrete example), constructive, and about actions rather than personality.',
                "Type of comment: {$kind}\nStudent's draft comment:\n\"\"\"{$text}\"\"\""
            );

            if ($ai && isset($ai['score'], $ai['tips']) && is_array($ai['tips'])) {
                return [
                    'score' => max(0, min(100, (int) $ai['score'])),
                    'label' => (string) ($ai['label'] ?? $local['label']),
                    'tips' => array_slice(array_map('strval', $ai['tips']), 0, 3),
                    'flags' => array_map('strval', (array) ($ai['flags'] ?? [])),
                    'source' => 'ai:' . $this->llm->driver(),
                ];
            }
        }

        return $local;
    }

    public function coachLocal(string $text, string $kind): array
    {
        $clean = trim($text);
        $lower = mb_strtolower($clean);
        $words = preg_split('/[^\p{L}\p{N}\']+/u', $lower, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $count = count($words);
        $tips = [];
        $flags = [];
        $score = 30;

        if ($count === 0) {
            return ['score' => 0, 'label' => 'Start typing', 'tips' => ['Write a sentence or two about what you actually saw.'], 'flags' => [], 'source' => 'local'];
        }

        if ($count >= 8) { $score += 15; } else { $tips[] = 'Add a little more detail — a full sentence or two is more helpful.'; }
        if ($count >= 15) { $score += 10; }

        $hasExample = $this->containsAny($lower, self::EXAMPLE_HINTS) || preg_match('/\d/', $clean) === 1;
        if ($hasExample) { $score += 20; } else { $tips[] = 'Add a specific example (what happened, when, or which task).'; }

        if ($kind === 'improvements') {
            if ($this->containsAny($lower, self::ACTION_HINTS)) { $score += 15; }
            else { $tips[] = 'Suggest something they can do next, e.g. “Please post updates in the group chat before meetings.”'; }
        } elseif ($this->countHits($lower, self::EXAMPLE_HINTS) >= 2) {
            $score += 15;
        }

        $vague = count(array_filter($words, fn ($w) => in_array($w, self::VAGUE, true)));
        if ($vague / $count > 0.25) {
            $score -= 15;
            $tips[] = 'Replace general words like “good” or “nice” with what exactly they did well.';
        }

        $harsh = array_values(array_intersect($words, self::HARSH));
        if ($harsh) {
            $score -= 35;
            $flags[] = 'Some wording may sound personal (“' . $harsh[0] . '”). Describe the behaviour and its effect instead.';
        }

        $shouting = count(array_filter(preg_split('/\s+/', $clean) ?: [], fn ($w) => mb_strlen($w) >= 3 && $w === mb_strtoupper($w) && preg_match('/\p{L}/u', $w)));
        if ($shouting / $count > 0.3) {
            $score -= 10;
            $flags[] = 'Avoid writing in ALL CAPS — it can read as shouting.';
        }

        $score = max(0, min(100, $score));

        return [
            'score' => $score,
            'label' => $score >= 75 ? 'Great feedback 🌟' : ($score >= 50 ? 'Good start 👍' : 'Needs more detail ✍️'),
            'tips' => array_slice($tips, 0, 3),
            'flags' => $flags,
            'source' => 'local',
        ];
    }

    /* ------------------------------------------------------------------ */
    /* 2. Adviser: summary of the evaluations one student received         */
    /* ------------------------------------------------------------------ */

    /**
     * @param  Collection<int, \App\Models\Evaluation>  $evaluations  evaluations ABOUT one student (adviser use only)
     */
    public function summarize(Collection $evaluations): array
    {
        $local = $this->summarizeLocal($evaluations);

        if ($evaluations->isNotEmpty() && $this->llm->enabled()) {
            // Privacy: names are never sent to the provider – only ratings and comment text.
            $payload = $evaluations->values()->map(fn ($e, $i) => [
                'evaluator' => 'Teammate ' . ($i + 1),
                'ratings' => collect(Peer::criteriaKeys())->mapWithKeys(fn ($k) => [$k => $e->{$k}])->all(),
                'did_well' => $e->strengths,
                'could_improve' => $e->improvements,
            ])->all();

            $ai = $this->llm->json(
                'You help a capstone adviser read anonymised peer evaluations about ONE student. Reply ONLY with JSON: '
                . '{"summary": "2-3 sentence neutral summary", "strengths": [up to 3 short strings], "concerns": [up to 3 short strings], "flags": [strings for things the adviser should double-check, empty if none]}. '
                . 'Be fair and evidence-based; do not invent facts that are not in the comments.',
                json_encode($payload, JSON_UNESCAPED_UNICODE)
            );

            if ($ai && isset($ai['summary'])) {
                return array_merge($local, [
                    'summary' => (string) $ai['summary'],
                    'strengths' => array_slice(array_map('strval', (array) ($ai['strengths'] ?? [])), 0, 3),
                    'concerns' => array_slice(array_map('strval', (array) ($ai['concerns'] ?? [])), 0, 3),
                    'flags' => array_values(array_unique(array_merge($local['flags'], array_map('strval', (array) ($ai['flags'] ?? []))))),
                    'source' => 'ai:' . $this->llm->driver(),
                ]);
            }
        }

        return $local;
    }

    public function summarizeLocal(Collection $evaluations): array
    {
        if ($evaluations->isEmpty()) {
            return ['summary' => 'No evaluations received yet.', 'overall' => null, 'strengths' => [], 'concerns' => [], 'themes' => [], 'flags' => [], 'source' => 'local'];
        }

        $averages = [];
        foreach (Peer::CRITERIA as $key => $c) {
            $averages[$key] = round($evaluations->avg($key), 1);
        }
        arsort($averages);
        $top = array_slice($averages, 0, 2, true);
        asort($averages);
        $low = array_slice($averages, 0, 2, true);

        $overalls = $evaluations->map(fn ($e) => $e->mean);
        $overall = round($overalls->avg(), 1);
        $spread = round($overalls->max() - $overalls->min(), 1);

        $label = fn (array $keys) => collect($keys)->keys()->map(fn ($k) => mb_strtolower(Peer::CRITERIA[$k]['label']))->implode(' and ');
        $strengths = [];
        foreach ($top as $key => $avg) {
            if ($avg >= 3.5) { $strengths[] = Peer::CRITERIA[$key]['label'] . " (avg {$avg})"; }
        }
        $concerns = [];
        foreach ($low as $key => $avg) {
            if ($avg < 3.5) { $concerns[] = Peer::CRITERIA[$key]['label'] . " (avg {$avg})"; }
        }

        $allText = $evaluations->flatMap(fn ($e) => [$e->strengths, $e->improvements])->implode(' ');
        $themes = $this->themes($allText);

        $flags = [];
        if ($overall < 3) { $flags[] = 'Average rating is below “Meets expectations” — consider a follow-up conversation.'; }
        if ($evaluations->count() > 1 && $spread >= 1.5) { $flags[] = 'Teammates rated this student very differently (spread ' . $spread . ').'; }
        $straight = $evaluations->filter(fn ($e) => count(array_unique(array_map(fn ($k) => $e->{$k}, Peer::criteriaKeys()))) === 1)->count();
        if ($straight > 0) { $flags[] = $straight . ' evaluation(s) gave the same score for every criterion — may not be thoughtful.'; }
        $weak = $evaluations->filter(fn ($e) => min($this->coachLocal($e->strengths, 'strengths')['score'], $this->coachLocal($e->improvements, 'improvements')['score']) < 25)->count();
        if ($weak > 0) { $flags[] = $weak . ' evaluation(s) contain very short or vague comments.'; }
        $negative = $this->countHits(mb_strtolower($allText), self::NEGATIVE);
        $positive = $this->countHits(mb_strtolower($allText), self::POSITIVE);

        $tone = $positive > $negative * 1.5 ? 'mostly positive' : ($negative > $positive ? 'mixed to critical' : 'balanced');
        $summary = sprintf(
            'Based on %d evaluation(s), the student averages %s/5 overall; comments are %s.',
            $evaluations->count(), number_format($overall, 1), $tone
        );
        if ($strengths) { $summary .= ' Strongest areas: ' . $label($top) . '.'; }
        if ($concerns) { $summary .= ' Areas to support: ' . $label($low) . '.'; }

        return ['summary' => $summary, 'overall' => $overall, 'strengths' => $strengths, 'concerns' => $concerns, 'themes' => $themes, 'flags' => $flags, 'source' => 'local'];
    }

    /* ------------------------------------------------------------------ */

    private function themes(string $text): array
    {
        $words = preg_split('/[^\p{L}\']+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $freq = [];
        foreach ($words as $w) {
            if (mb_strlen($w) >= 5 && ! in_array($w, self::STOP, true) && ! in_array($w, self::VAGUE, true)) {
                $freq[$w] = ($freq[$w] ?? 0) + 1;
            }
        }
        arsort($freq);

        return array_slice(array_keys(array_filter($freq, fn ($n) => $n >= 2)), 0, 5);
    }

    private function containsAny(string $haystack, array $needles): bool
    {
        return $this->countHits($haystack, $needles) > 0;
    }

    private function countHits(string $haystack, array $needles): int
    {
        $n = 0;
        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) { $n++; }
        }

        return $n;
    }
}
