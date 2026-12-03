<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_assets', fn (Blueprint $t) => $t->foreignId('editorial_entry_id')->nullable()->constrained('editorial_entries')->restrictOnDelete());
        DB::statement('ALTER TABLE media_assets ADD CONSTRAINT media_exactly_one_owner CHECK (num_nonnulls(destination_id,business_entry_id,editorial_entry_id)=1 AND ((editorial_entry_id IS NULL) = (organization_id IS NOT NULL)))');
        DB::statement('ALTER TABLE media_assets DROP CONSTRAINT media_assets_check, ALTER COLUMN organization_id DROP NOT NULL');
    }

    public function down(): void
    {
        throw new RuntimeException('Pulihkan dari cadangan untuk mempertahankan pemilik aset.');
    }
};
