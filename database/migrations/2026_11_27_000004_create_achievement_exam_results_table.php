<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('achievement_exam_results', function (Blueprint $table) {
            $table->foreignId('achievement_id')->primary()->constrained()->cascadeOnDelete();
            $table->foreignId('exam_subject_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('score');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('achievement_exam_results');
    }
};
