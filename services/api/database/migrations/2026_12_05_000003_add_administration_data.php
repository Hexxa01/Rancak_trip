<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['categories', 'facilities'] as $name) {
            Schema::table($name, function (Blueprint $t) {
                $t->boolean('active')->default(true);
                $t->integer('position')->default(0);
            });
        }
        Schema::create('platform_settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->string('value', 500);
            $t->timestampsTz();
        });
        Schema::create('editorial_views', function (Blueprint $t) {
            $t->id();
            $t->foreignId('entry_id')->constrained('editorial_entries')->restrictOnDelete();
            $t->timestampTz('created_at')->useCurrent();
            $t->index(['entry_id', 'created_at']);
        });
        Schema::table('user_roles', fn (Blueprint $t) => $t->string('previous_active_status')->nullable());
        Schema::table('partner_events', fn (Blueprint $t) => $t->uuid('correlation_id')->nullable());
    }

    public function down(): void
    {
        throw new RuntimeException('Pulihkan data melalui cadangan yang disetujui.');
    }
};
