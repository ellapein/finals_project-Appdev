<?php

namespace App\Models;

use App\Support\Peer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evaluation extends Model
{
    protected $fillable = [
        'team_id', 'term', 'evaluator_id', 'evaluatee_id',
        'contribution', 'quality', 'communication', 'teamwork', 'reliability', 'initiative',
        'strengths', 'improvements',
    ];

    protected $casts = [
        'contribution' => 'integer', 'quality' => 'integer', 'communication' => 'integer',
        'teamwork' => 'integer', 'reliability' => 'integer', 'initiative' => 'integer',
    ];

    /** Students may only ever query evaluations through this scope. */
    public function scopeWrittenBy(Builder $query, User $user): Builder
    {
        return $query->where('evaluator_id', $user->id);
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }

    public function evaluatee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluatee_id');
    }

    /** Exact (unrounded) mean of the six ratings – use this for aggregates. */
    public function getMeanAttribute(): float
    {
        $sum = 0;
        foreach (Peer::criteriaKeys() as $key) {
            $sum += (int) $this->{$key};
        }

        return $sum / count(Peer::CRITERIA);
    }

    /** Mean rounded to one decimal – use this for display. */
    public function getOverallAttribute(): float
    {
        return round($this->mean, 1);
    }
}
