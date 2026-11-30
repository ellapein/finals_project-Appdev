<?php

namespace App\Support;

class Peer
{
    public const TERMS = ['Midterm', 'Final'];

    public const CRITERIA = [
        'contribution'  => ['label' => 'Contribution',   'hint' => 'Did they do their fair share of the work?'],
        'quality'       => ['label' => 'Quality of work', 'hint' => 'Is their work accurate, neat and well done?'],
        'communication' => ['label' => 'Communication',  'hint' => 'Do they keep the team updated and reply on time?'],
        'teamwork'      => ['label' => 'Teamwork',       'hint' => 'Do they listen, help others and respect ideas?'],
        'reliability'   => ['label' => 'Reliability',    'hint' => 'Do they meet deadlines and attend meetings?'],
        'initiative'    => ['label' => 'Initiative',     'hint' => 'Do they solve problems and take responsibility without being asked?'],
    ];

    public const SCALE = [
        1 => 'Needs a lot of improvement',
        2 => 'Below expectations',
        3 => 'Meets expectations',
        4 => 'Above expectations',
        5 => 'Outstanding',
    ];

    public const PROJECT_ROLES = [
        'Project Leader / System Analyst',
        'Technical Writer',
        'Frontend Developer',
        'Backend Developer',
        'UI/UX Designer',
        'Member',
    ];

    public const MIN_COMMENT = 20;
    public const MAX_COMMENT = 500;

    public static function criteriaKeys(): array
    {
        return array_keys(self::CRITERIA);
    }

    /** CSS badge tone for a 1–5 average (null = no data). */
    public static function badge(?float $score): string
    {
        if ($score === null) {
            return '';
        }

        return $score >= 4 ? 'done' : ($score >= 3 ? 'info' : 'todo');
    }

    public static function term(?string $value): string
    {
        return in_array($value, self::TERMS, true) ? $value : self::TERMS[0];
    }
}
