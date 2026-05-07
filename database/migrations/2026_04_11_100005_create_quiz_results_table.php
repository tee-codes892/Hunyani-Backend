<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_results', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('quiz_id')->index();
            $table->string('quiz_title');
            $table->uuid('user_id')->index();
            $table->string('user_email');
            $table->unsignedTinyInteger('score');
            $table->json('answers');
            $table->timestamp('completed_at');
            $table->timestamps();

            $table->index(['quiz_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_results');
    }
};
