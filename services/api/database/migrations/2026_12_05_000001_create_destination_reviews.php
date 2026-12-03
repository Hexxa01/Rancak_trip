<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('destination_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('destination_id')->constrained()->restrictOnDelete();
            $table->smallInteger('rating');
            $table->text('body');
            $table->text('moderation_reason')->nullable();
            $table->timestampTz('edited_at')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->unique(['destination_id', 'user_id']);
        });
        DB::statement('ALTER TABLE destination_reviews ADD CHECK (rating BETWEEN 1 AND 5)');
        DB::statement('CREATE INDEX destination_visible_reviews ON destination_reviews(destination_id, rating) WHERE deleted_at IS NULL AND moderation_reason IS NULL');
    }

    public function down(): void
    {
        throw new RuntimeException('Pemulihan ulasan memerlukan cadangan dan persetujuan pemilik data.');
    }
};
