<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('term', 20);
            $table->foreignId('evaluator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('evaluatee_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('contribution');
            $table->unsignedTinyInteger('quality');
            $table->unsignedTinyInteger('communication');
            $table->unsignedTinyInteger('teamwork');
            $table->unsignedTinyInteger('reliability');
            $table->unsignedTinyInteger('initiative');
            $table->text('strengths');
            $table->text('improvements');
            $table->timestamps();

            // One evaluation per evaluator + teammate + term
            $table->unique(['evaluator_id', 'evaluatee_id', 'term']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluations');
    }
};
