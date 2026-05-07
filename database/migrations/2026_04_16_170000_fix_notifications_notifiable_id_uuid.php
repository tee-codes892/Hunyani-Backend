<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex(['notifiable_type', 'notifiable_id', 'read_at']);
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropMorphs('notifiable');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->uuidMorphs('notifiable');
            $table->index(['notifiable_type', 'notifiable_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex(['notifiable_type', 'notifiable_id', 'read_at']);
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropMorphs('notifiable');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->morphs('notifiable');
            $table->index(['notifiable_type', 'notifiable_id', 'read_at']);
        });
    }
};

