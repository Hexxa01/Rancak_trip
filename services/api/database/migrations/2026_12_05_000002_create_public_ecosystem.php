<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE partner_events ALTER COLUMN organization_id DROP NOT NULL');
        Schema::table('partner_notifications', fn (Blueprint $t) => $t->string('target_role')->nullable());
        Schema::create('support_tickets', function (Blueprint $t) {
            $t->id();
            $t->uuid('number')->unique();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('category');
            $t->string('subject');
            $t->text('description');
            $t->enum('status', ['open', 'in_progress', 'awaiting_user', 'resolved', 'closed'])->default('open');
            $t->timestampTz('resolved_at')->nullable();
            $t->timestampTz('closed_at')->nullable();
            $t->timestampsTz();
            $t->index(['user_id', 'id']);
        });
        Schema::create('ticket_updates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ticket_id')->constrained('support_tickets')->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->string('status');
            $t->text('message');
            $t->boolean('internal')->default(false);
            $t->timestampTz('created_at')->useCurrent();
        });
        Schema::create('editorial_entries', function (Blueprint $t) {
            $t->id();
            $t->enum('kind', ['event', 'news', 'culture', 'faq']);
            $t->string('slug')->unique();
            $t->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $t->jsonb('draft');
            $t->jsonb('published')->nullable();
            $t->integer('version')->default(1);
            $t->enum('state', ['draft', 'published', 'archived'])->default('draft');
            $t->text('moderation_reason')->nullable();
            $t->timestampTz('published_at')->nullable();
            $t->timestampsTz();
            $t->index(['kind', 'state', 'id']);
        });
        Schema::create('editorial_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('entry_id')->constrained('editorial_entries')->restrictOnDelete();
            $t->integer('version');
            $t->jsonb('content');
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->timestampTz('created_at')->useCurrent();
            $t->unique(['entry_id', 'version']);
        });
        Schema::create('moderation_cases', function (Blueprint $t) {
            $t->id();
            $t->string('resource_type');
            $t->string('resource_id');
            $t->enum('status', ['open', 'under_review', 'resolved', 'dismissed'])->default('open');
            $t->foreignId('assigned_admin_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->text('resolution')->nullable();
            $t->timestampTz('resolved_at')->nullable();
            $t->timestampsTz();
        });
        DB::statement("CREATE UNIQUE INDEX moderation_open_resource ON moderation_cases(resource_type,resource_id) WHERE status IN ('open','under_review')");
        Schema::create('content_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('case_id')->constrained('moderation_cases')->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('category');
            $t->text('description');
            $t->timestampsTz();
            $t->unique(['case_id', 'user_id']);
            $t->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Gunakan prosedur pemulihan data yang disetujui.');
    }
};
