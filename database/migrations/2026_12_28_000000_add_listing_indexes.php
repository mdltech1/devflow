<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** SQLite et PostgreSQL n'indexent pas les clés étrangères automatiquement. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->index('user_id');
            $table->index('created_at');
            $table->index('updated_at');
            $table->index('votes_count');
        });
        Schema::table('answers', function (Blueprint $table) {
            $table->index('user_id');
            $table->index(['question_id', 'votes_count']);
        });
        Schema::table('question_tag', fn (Blueprint $table) => $table->index('tag_id'));
        Schema::table('tags', fn (Blueprint $table) => $table->index('questions_count'));
    }

    public function down(): void
    {
        Schema::table('tags', fn (Blueprint $table) => $table->dropIndex(['questions_count']));
        Schema::table('question_tag', fn (Blueprint $table) => $table->dropIndex(['tag_id']));
        Schema::table('answers', function (Blueprint $table) {
            $table->dropIndex(['question_id', 'votes_count']);
            $table->dropIndex(['user_id']);
        });
        Schema::table('questions', function (Blueprint $table) {
            $table->dropIndex(['votes_count']);
            $table->dropIndex(['updated_at']);
            $table->dropIndex(['created_at']);
            $table->dropIndex(['user_id']);
        });
    }
};
