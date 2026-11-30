<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    protected $fillable = ['name', 'email', 'password', 'role', 'student_id', 'team_id', 'project_role'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** Evaluations this user WROTE. */
    public function evaluationsWritten(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'evaluator_id');
    }

    // PRIVACY: there is intentionally NO "evaluationsReceived" relation here.
    // Only adviser code may query evaluations by evaluatee_id.

    public function isAdviser(): bool
    {
        return $this->role === 'adviser';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function homeRoute(): string
    {
        return $this->isAdviser() ? 'adviser.results' : 'dashboard';
    }

    /** Other students on the same team (empty when not on a team). */
    public function teammates(): Builder
    {
        return static::query()
            ->where('role', 'student')
            ->where('team_id', $this->team_id)
            ->where('id', '!=', $this->id)
            ->when(! $this->team_id, fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->orderBy('name');
    }
}
