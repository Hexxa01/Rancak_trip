<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('is_active')->default(true);
        });
        Schema::create('provinces', function (Blueprint $t) {
            $t->id();
            $t->string('code', 2)->unique();
            $t->string('name');
            $t->timestamps();
        });
        Schema::create('regions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('province_id')->constrained()->restrictOnDelete();
            $t->string('regency_code', 4)->unique();
            $t->string('name');
            $t->enum('type', ['REGENCY', 'CITY']);
            $t->timestamps();
        });
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->timestamps();
        });
        Schema::create('organizations', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->enum('type', ['POKDARWIS', 'UMKM', 'GUIDE']);
            $t->string('name');
            $t->foreignId('region_id')->constrained()->restrictOnDelete();
            $t->enum('verification_status', ['DRAFT', 'PENDING_REVIEW', 'APPROVED', 'REJECTED', 'SUSPENDED'])->default('DRAFT');
            $t->boolean('is_demo')->default(false);
            $t->timestamps();
        });
        Schema::create('user_roles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->restrictOnDelete();
            $t->foreignId('organization_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('region_id')->nullable()->constrained()->restrictOnDelete();
            $t->timestamps();
        });
        // PostgreSQL 15+: null scopes must not permit duplicate assignments.
        DB::statement('CREATE UNIQUE INDEX user_roles_scope_unique ON user_roles (user_id, role_id, organization_id, region_id) NULLS NOT DISTINCT');
        Schema::create('user_region_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('region_id')->constrained()->restrictOnDelete();
            $t->timestamps();
            $t->unique(['user_id', 'region_id']);
        });
        Schema::create('organization_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('membership_role');
            $t->timestamps();
            $t->unique(['organization_id', 'user_id']);
        });
        foreach (['categories', 'facilities'] as $name) {
            Schema::create($name, function (Blueprint $t) {
                $t->id();
                $t->string('slug')->unique();
                $t->string('name');
                $t->timestamps();
            });
        }
        Schema::create('destinations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->constrained()->restrictOnDelete();
            $t->foreignId('region_id')->constrained()->restrictOnDelete();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('summary');
            $t->text('description');
            $t->text('address');
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->text('google_maps_url')->nullable();
            $t->enum('maps_approval_status', ['PENDING_REVIEW', 'APPROVED', 'REJECTED'])->nullable();
            $t->enum('operation_status', ['OPEN', 'TEMPORARILY_CLOSED', 'UNDER_MAINTENANCE'])->default('OPEN');
            $t->text('status_reason')->nullable();
            $t->timestampTz('estimated_reopen_at')->nullable();
            $t->timestampTz('status_updated_at')->nullable();
            $t->foreignId('status_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status_updated_by_role')->nullable();
            $t->enum('publication_status', ['DRAFT', 'PENDING_REVIEW', 'PUBLISHED', 'REJECTED', 'ARCHIVED'])->default('DRAFT');
            $t->boolean('is_demo')->default(false);
            $t->timestamps();
            $t->index(['publication_status', 'region_id']);
            $t->index(['publication_status', 'category_id']);
            $t->index(['publication_status', 'operation_status']);
        });
        DB::statement("ALTER TABLE destinations ADD CONSTRAINT destination_status_reason CHECK (operation_status = 'OPEN' OR (status_reason IS NOT NULL AND length(trim(status_reason)) > 0))");
        DB::statement('ALTER TABLE destinations ADD CONSTRAINT destination_coordinates CHECK ((latitude IS NULL OR latitude BETWEEN -90 AND 90) AND (longitude IS NULL OR longitude BETWEEN -180 AND 180))');
        Schema::create('destination_facilities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('destination_id')->constrained()->cascadeOnDelete();
            $t->foreignId('facility_id')->constrained()->restrictOnDelete();
            $t->timestamps();
            $t->unique(['destination_id', 'facility_id']);
        });
        Schema::create('opening_hours', function (Blueprint $t) {
            $t->id();
            $t->foreignId('destination_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('weekday');
            $t->time('opens_at')->nullable();
            $t->time('closes_at')->nullable();
            $t->boolean('is_closed')->default(false);
            $t->timestamps();
            $t->unique(['destination_id', 'weekday']);
        });
        DB::statement('ALTER TABLE opening_hours ADD CONSTRAINT weekday_range CHECK (weekday BETWEEN 1 AND 7)');
    }

    public function down(): void
    {
        foreach (['opening_hours', 'destination_facilities', 'destinations', 'facilities', 'categories', 'organization_members', 'user_region_assignments', 'user_roles', 'organizations', 'roles', 'regions', 'provinces'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn('is_active');
        });
    }
};
