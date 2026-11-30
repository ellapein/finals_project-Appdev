<?php

use App\Http\Controllers\Adviser\GradeController as AdviserGradeController;
use App\Http\Controllers\Adviser\InsightController;
use App\Http\Controllers\Api\GradeApiController;
use App\Http\Controllers\GradeController;
use App\Http\Middleware\VerifyGradesToken;
use App\Http\Controllers\Adviser\ResultsController;
use App\Http\Controllers\Adviser\TeamController as AdviserTeamController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\TeamController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => Auth::check()
    ? redirect()->route(Auth::user()->homeRoute())
    : redirect()->route('login'));

// ---- Authentication ----
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ---- Any signed-in user ----
Route::view('/guide', 'guide')->middleware('auth')->name('guide');

// ---- Students (can only read evaluations they WROTE) ----
Route::middleware(['auth', EnsureRole::class . ':student'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/evaluate/{mate}', [EvaluationController::class, 'create'])->name('evaluate.create');
    Route::post('/evaluate/{mate}', [EvaluationController::class, 'store'])->name('evaluate.store');
    Route::get('/my-evaluations', [EvaluationController::class, 'index'])->name('evaluations.index');
    Route::delete('/my-evaluations/{evaluation}', [EvaluationController::class, 'destroy'])->name('evaluations.destroy');
    Route::get('/my-grade', [GradeController::class, 'show'])->name('grade.show');
    Route::get('/my-team', [TeamController::class, 'show'])->name('team.show');
    Route::put('/my-team/profile', [TeamController::class, 'updateProfile'])->name('team.profile');
    // Emerging technology: AI comment coach
    Route::post('/assistant/coach', [AssistantController::class, 'coach'])->middleware('throttle:30,1')->name('assistant.coach');
});

// ---- Advisers (can read all results) ----
Route::middleware(['auth', EnsureRole::class . ':adviser'])->prefix('adviser')->name('adviser.')->group(function () {
    Route::get('/', [ResultsController::class, 'index'])->name('results');
    Route::get('/teams/{team}/export', [ResultsController::class, 'export'])->name('results.export');
    // Emerging technology: AI summary of feedback received by one student
    Route::get('/teams/{team}/students/{student}/insights', [InsightController::class, 'show'])->name('teams.students.insights');
    Route::get('/grades', [AdviserGradeController::class, 'index'])->name('grades');
    Route::put('/grades/{team}', [AdviserGradeController::class, 'update'])->name('grades.update');
    Route::get('/grades/{team}/export', [AdviserGradeController::class, 'export'])->name('grades.export');
    Route::resource('teams', AdviserTeamController::class)->except('show');
    Route::delete('/teams/{team}/members/{user}', [AdviserTeamController::class, 'removeMember'])->name('teams.members.destroy');
});

// Read-only grades API for the school's grading system (Bearer token, see config/grading.php)
Route::get('/api/v1/grades', [GradeApiController::class, 'index'])->middleware([VerifyGradesToken::class, 'throttle:60,1']);
