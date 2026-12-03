<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            ['organizations', 'verification_status', ['DRAFT', 'PENDING_REVIEW', 'APPROVED', 'REJECTED', 'SUSPENDED', 'ACTIVE']],
            ['user_roles', 'status', ['PENDING', 'APPROVED', 'SUSPENDED', 'ACTIVE']],
        ] as [$table,$column,$values]) {
            DB::statement("ALTER TABLE $table DROP CONSTRAINT ${table}_${column}_check");
            $allowed = "'".implode("','", $values)."'";
            DB::statement("ALTER TABLE $table ADD CHECK ($column IN ($allowed))");
        }
        Schema::table('organizations', function (Blueprint $t) {
            $t->foreignId('founder_id')->nullable()->unique()->constrained('users')->restrictOnDelete();
            foreach (['description', 'address', 'contact_name', 'contact'] as $field) {
                $t->text($field)->nullable();
            }
            $t->text('moderation_reason')->nullable();
        });
        Schema::table('organization_members', fn (Blueprint $t) => $t->boolean('active')->default(true));
        Schema::table('destinations', function (Blueprint $t) {
            $t->integer('edit_version')->default(1);
            $t->jsonb('draft_content')->nullable();
            $t->text('moderation_reason')->nullable();
            $t->text('contact')->nullable();
            $t->text('additional_costs')->nullable();
            $t->timestampTz('published_at')->nullable();
        });
        DB::statement('ALTER TABLE destinations ALTER COLUMN category_id DROP NOT NULL');
        Schema::create('destination_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('destination_id')->constrained()->restrictOnDelete();
            $t->integer('version');
            $t->string('source_status');
            $t->jsonb('content');
            $t->timestampTz('created_at')->useCurrent();
            $t->unique(['destination_id', 'version']);
        });
        DB::statement("INSERT INTO destination_revisions(destination_id,version,source_status,content)
            SELECT d.id,1,d.publication_status,to_jsonb(d) || jsonb_build_object('facility_ids',coalesce((SELECT jsonb_agg(facility_id) FROM destination_facilities WHERE destination_id=d.id),'[]'::jsonb),'opening_hours',coalesce((SELECT jsonb_agg(to_jsonb(h)) FROM opening_hours h WHERE destination_id=d.id),'[]'::jsonb)) FROM destinations d");
        Schema::create('destination_activity', function (Blueprint $t) {
            $t->id();
            $t->foreignId('destination_id')->constrained()->restrictOnDelete();
            $t->string('action');
            $t->timestampTz('created_at')->useCurrent();
            $t->index(['destination_id', 'action']);
        });
        Schema::create('partner_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->string('active_role');
            $t->foreignId('organization_id')->constrained()->restrictOnDelete();
            $t->foreignId('destination_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('action');
            $t->jsonb('details');
            $t->timestampTz('created_at')->useCurrent();
        });
        Schema::create('partner_notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('event_id')->constrained('partner_events')->restrictOnDelete();
            $t->timestampTz('read_at')->nullable();
            $t->unique(['user_id', 'event_id']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Pemulihan memerlukan cadangan agar histori publikasi tetap tersimpan.');
    }
};
