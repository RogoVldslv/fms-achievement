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
        Schema::create('achievement_details', function (Blueprint $table) {
            $table->foreignId('achievement_id')->primary()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('achievement_kind');
            $table->text('result')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('achievement_details');
    }
};
