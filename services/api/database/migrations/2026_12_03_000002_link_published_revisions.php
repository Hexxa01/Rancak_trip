<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('destinations', fn (Blueprint $t) => $t->integer('published_version')->nullable());
        DB::statement("INSERT INTO destination_revisions(destination_id,version,source_status,content)
            SELECT d.id,d.edit_version,'PUBLISHED',to_jsonb(d) || jsonb_build_object(
                'facility_ids',coalesce((SELECT jsonb_agg(facility_id) FROM destination_facilities WHERE destination_id=d.id),'[]'::jsonb),
                'opening_hours',coalesce((SELECT jsonb_agg(to_jsonb(h)) FROM opening_hours h WHERE destination_id=d.id),'[]'::jsonb))
            FROM destinations d WHERE d.publication_status='PUBLISHED' AND NOT EXISTS(
              SELECT 1 FROM destination_revisions r WHERE r.destination_id=d.id AND r.source_status='PUBLISHED')");
        DB::statement("UPDATE destinations d SET published_version=(SELECT max(version) FROM destination_revisions r WHERE r.destination_id=d.id AND r.source_status='PUBLISHED') WHERE d.publication_status IN ('PUBLISHED','ARCHIVED')");
        DB::statement('ALTER TABLE destinations ADD FOREIGN KEY (id,published_version) REFERENCES destination_revisions(destination_id,version) DEFERRABLE INITIALLY DEFERRED');
        // Histori menyimpan status asal setiap draf lama sebelum rekonsiliasi.
        DB::statement("UPDATE destinations SET publication_status='DRAFT' WHERE publication_status IN ('REJECTED','PENDING_REVIEW') AND EXISTS (SELECT 1 FROM destination_revisions r WHERE r.destination_id=destinations.id AND r.source_status=destinations.publication_status)");
    }

    public function down(): void
    {
        throw new RuntimeException('Pemulihan versi publik memerlukan cadangan agar histori tetap tersimpan.');
    }
};
