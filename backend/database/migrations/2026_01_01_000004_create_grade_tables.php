<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per team + period: how much the peer score counts and whether students may see grades.
        Schema::create('grade_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('term', 20);
            $table->unsignedTinyInteger('peer_weight')->default(20);
            $table->boolean('released')->default(false);
            $table->timestamps();
            $table->unique(['team_id', 'term']);
        });

        // One row per student + period: the group (project) grade and any adviser adjustment.
        Schema::create('grade_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('term', 20);
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('group_grade', 5, 2)->nullable();
            $table->decimal('adjustment', 5, 2)->default(0);
            $table->string('remarks', 200)->nullable();
            $table->timestamps();
            $table->unique(['team_id', 'term', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_entries');
        Schema::dropIfExists('grade_settings');
    }
};
