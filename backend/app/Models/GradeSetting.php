<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeSetting extends Model
{
    protected $fillable = ['team_id', 'term', 'peer_weight', 'released'];

    protected $casts = ['peer_weight' => 'integer', 'released' => 'boolean'];
}
