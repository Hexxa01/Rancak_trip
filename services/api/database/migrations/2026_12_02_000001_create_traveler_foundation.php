<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('session_version')->default(0);
            $table->text('mfa_secret')->nullable();
            $table->unsignedBigInteger('mfa_last_step')->nullable();
        });
        Schema::table('user_roles', fn (Blueprint $table) => $table->enum('status', ['PENDING', 'APPROVED', 'SUSPENDED'])->default('PENDING'));
        Schema::table('destinations', fn (Blueprint $table) => $table->unsignedInteger('indicative_price_idr')->nullable());
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->index();
            $table->string('active_role')->nullable();
            $table->unsignedBigInteger('session_version')->default(0);
            $table->timestampTz('mfa_at')->nullable();
            $table->timestamps();
        });
        Schema::create('email_verification_tokens', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('token', 64);
            $table->timestampTz('expires_at');
        });
        Schema::create('security_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event');
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['user_id', 'created_at']);
        });
        Schema::create('favorites', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('destination_id')->constrained()->cascadeOnDelete();
            $table->timestampTz('created_at')->useCurrent();
            $table->primary(['user_id', 'destination_id']);
        });
        Schema::create('itineraries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->unsignedInteger('version')->default(1);
            $table->date('start_date');
            $table->date('end_date');
            $table->text('notes')->nullable();
            $table->timestampsTz();
            $table->index(['user_id', 'id']);
        });
        Schema::create('itinerary_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('itinerary_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unique(['itinerary_id', 'date']);
        });
        Schema::create('itinerary_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('itinerary_day_id')->constrained()->cascadeOnDelete();
            $table->foreignId('destination_id')->nullable()->constrained()->nullOnDelete();
            $table->string('destination_name');
            $table->unsignedInteger('price_idr')->nullable();
            $table->unsignedInteger('position');
            $table->time('visit_time')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->text('notes')->nullable();
            $table->index(['itinerary_day_id', 'position']);
        });
    }

    public function down(): void
    {
        foreach (['itinerary_stops', 'itinerary_days', 'itineraries', 'favorites', 'security_audits', 'email_verification_tokens', 'personal_access_tokens'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('destinations', fn (Blueprint $table) => $table->dropColumn('indicative_price_idr'));
        Schema::table('user_roles', fn (Blueprint $table) => $table->dropColumn('status'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['session_version', 'mfa_secret', 'mfa_last_step']));
    }
};
