<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('login')->unique();
            $t->enum('role', ['admin', 'analyst'])->default('analyst');
        });
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('normalized_title')->unique();
            $t->timestamps();
        });
        Schema::create('polls', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->string('title')->index();
            $t->text('description');
            $t->enum('status', ['draft', 'published', 'closed'])->default('draft')->index();
            $t->dateTime('starts_at')->nullable();
            $t->dateTime('ends_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['deleted_at', 'created_at']);
        });
        Schema::create('questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $t->enum('type', ['single', 'multiple', 'scale', 'text']);
            $t->string('text');
            $t->boolean('required')->default(true);
            $t->unsignedInteger('position');
            $t->unsignedTinyInteger('min_choices')->nullable();
            $t->unsignedTinyInteger('max_choices')->nullable();
            $t->unsignedTinyInteger('scale_max')->nullable();
            $t->timestamps();
            $t->unique(['poll_id', 'position']);
        });
        Schema::create('options', function (Blueprint $t) {
            $t->id();
            $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->string('text', 128);
            $t->string('normalized_text', 128);
            $t->unsignedTinyInteger('position');
            $t->unsignedInteger('quota')->nullable();
            $t->unsignedInteger('used')->default(0);
            $t->timestamps();
            $t->unique(['question_id', 'normalized_text']);
        });
        Schema::create('short_links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('poll_id')->constrained()->restrictOnDelete();
            $t->string('code', 9)->collation('utf8mb4_bin')->unique();
            $t->string('name', 64);
            $t->boolean('active')->default(true);
            $t->unsignedInteger('limit')->nullable();
            $t->dateTime('expires_at')->nullable();
            $t->unsignedInteger('visits')->default(0);
            $t->unsignedInteger('completed')->default(0);
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('link_visits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('short_link_id')->constrained()->cascadeOnDelete();
            $t->char('browser_hash', 64);
            $t->dateTime('last_counted_at');
            $t->unique(['short_link_id', 'browser_hash']);
        });
        Schema::create('poll_forms', function (Blueprint $t) {
            $t->char('token', 64)->primary();
            $t->foreignId('short_link_id')->constrained()->restrictOnDelete();
            $t->char('browser_hash', 64);
            $t->dateTime('issued_at');
            $t->json('definition');
            $t->dateTime('consumed_at')->nullable();
            $t->index(['short_link_id', 'browser_hash']);
        });
        Schema::create('responses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('poll_id')->constrained()->restrictOnDelete();
            $t->foreignId('short_link_id')->constrained()->restrictOnDelete();
            $t->char('form_token', 64)->unique();
            $t->foreign('form_token')->references('token')->on('poll_forms')->restrictOnDelete();
            $t->char('browser_hash', 64);
            $t->string('ip', 45);
            $t->text('user_agent');
            $t->unsignedInteger('duration');
            $t->boolean('suspicious');
            $t->boolean('excluded')->default(false);
            $t->timestamps();
            $t->unique(['short_link_id', 'browser_hash']);
            $t->index(['poll_id', 'excluded', 'created_at']);
            $t->index(['poll_id', 'suspicious', 'created_at']);
        });
        Schema::create('answers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('response_id')->constrained()->cascadeOnDelete();
            $t->foreignId('question_id')->constrained()->restrictOnDelete();
            $t->string('question_text');
            $t->json('snapshot');
            $t->boolean('answered')->default(false);
            $t->text('text_value')->nullable();
            $t->unsignedTinyInteger('scale_value')->nullable();
            $t->unique(['response_id', 'question_id']);
            $t->index(['question_id', 'scale_value']);
        });
        Schema::create('answer_choices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('answer_id')->constrained()->cascadeOnDelete();
            $t->foreignId('option_id')->constrained()->restrictOnDelete();
            $t->unique(['answer_id', 'option_id']);
        });
        Schema::create('api_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('name', 64);
            $t->char('token_hash', 64)->unique();
            $t->dateTime('revoked_at')->nullable();
            $t->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('ip', 45);
            $t->string('action', 32);
            $t->string('entity', 64);
            $t->unsignedBigInteger('entity_id');
            $t->json('old_values');
            $t->json('new_values');
            $t->dateTime('created_at')->index();
            $t->index(['entity', 'entity_id']);
            $t->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'api_tokens', 'answer_choices', 'answers', 'responses', 'poll_forms', 'link_visits', 'short_links', 'options', 'questions', 'polls', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['login', 'role']));
    }
};
