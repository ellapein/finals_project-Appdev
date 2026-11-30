<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeEntry extends Model
{
    protected $fillable = ['team_id', 'term', 'user_id', 'group_grade', 'adjustment', 'remarks'];

    protected $casts = ['group_grade' => 'float', 'adjustment' => 'float'];
}
