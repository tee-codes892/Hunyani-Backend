<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->text('text');
            $table->uuid('sender')->index();
            $table->uuid('receiver')->index();
            $table->string('chat_id', 80)->index();
            $table->timestamp('sent_at')->index();
            $table->boolean('is_read')->default(false);
            $table->timestamps();

            $table->index(['chat_id', 'sent_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
