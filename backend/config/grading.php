<?php

/*
|--------------------------------------------------------------------------
| Grading integration (peer evaluation → school grade)
|--------------------------------------------------------------------------
| Final % = Group grade × (100 − W)%  +  Peer % × W%  +  adviser adjustment
|   W          = "peer weight" the adviser chooses per team and term (default below)
|   Peer %     = average rating received (1–5) ÷ 5 × 100
|
| ⚠ The scale below is the common Philippine 1.00–5.00 system. It is only a DEFAULT:
|   edit it so it matches the OFFICIAL grading system of your school/department.
*/
return [
    'default_weight' => 20,   // % of the grade that comes from peer evaluation
    'min_evaluators' => 2,    // a student's peer score is only shown/exported when at least this many teammates rated them

    // minimum percent => grade equivalent (highest first)
    'scale' => [
        ['min' => 97, 'grade' => '1.00'],
        ['min' => 94, 'grade' => '1.25'],
        ['min' => 91, 'grade' => '1.50'],
        ['min' => 88, 'grade' => '1.75'],
        ['min' => 85, 'grade' => '2.00'],
        ['min' => 82, 'grade' => '2.25'],
        ['min' => 79, 'grade' => '2.50'],
        ['min' => 76, 'grade' => '2.75'],
        ['min' => 75, 'grade' => '3.00'],
    ],
    'failing_grade' => '5.00',

    // Token for the read-only Grades API  (GET /api/v1/grades). Leave empty to turn the API off.
    // Make one with:  php -r "echo bin2hex(random_bytes(24));"
    'api_token' => env('GRADES_API_TOKEN'),
];
