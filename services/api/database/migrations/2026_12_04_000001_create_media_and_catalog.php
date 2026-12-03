<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $t) {
            $t->unique(['founder_id', 'type']);
            $t->dropUnique(['founder_id']);
        });
        Schema::create('business_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->constrained()->restrictOnDelete();
            $t->enum('kind', ['profile', 'product']);
            $t->jsonb('draft');
            $t->jsonb('published')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->enum('state', ['draft', 'published', 'archived'])->default('draft');
            $t->text('moderation_reason')->nullable();
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->timestampTz('published_at')->nullable();
            $t->index(['organization_id', 'state']);
        });
        DB::statement("CREATE UNIQUE INDEX business_profile_per_org ON business_entries(organization_id) WHERE kind='profile'");
        Schema::create('business_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_entry_id')->constrained()->restrictOnDelete();
            $t->integer('version');
            $t->jsonb('content');
            $t->timestampTz('created_at')->useCurrent();
            $t->unique(['business_entry_id', 'version']);
        });
        Schema::create('media_assets', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignId('organization_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('destination_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('business_entry_id')->nullable()->constrained()->restrictOnDelete();
            $t->uuid('request_id');
            $t->unique(['user_id', 'request_id']);
            $t->enum('status', ['uploading', 'processing', 'ready', 'failed']);
            $t->string('format', 5);
            $t->unsignedBigInteger('bytes');
            $t->unsignedInteger('width')->nullable();
            $t->unsignedInteger('height')->nullable();
            $t->decimal('duration', 8, 3)->nullable();
            $t->text('error')->nullable();
            $t->text('moderation_reason')->nullable();
            $t->timestampTz('expires_at');
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->index(['organization_id', 'status']);
        });
        DB::statement('ALTER TABLE media_assets ADD CHECK (num_nonnulls(destination_id,business_entry_id)=1)');
        Schema::table('destinations', fn (Blueprint $t) => $t->jsonb('published_gallery')->nullable());
        Schema::create('business_activity', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_entry_id')->constrained()->restrictOnDelete();
            $t->enum('action', ['view', 'whatsapp', 'telephone']);
            $t->timestampTz('created_at')->useCurrent();
            $t->index(['business_entry_id', 'action']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Pulihkan cadangan agar histori serta aset tetap tersimpan.');
    }
};
