<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('editorial_categories', function (Blueprint $t) {
            $t->id();
            $t->enum('kind', ['event', 'news', 'culture', 'faq']);
            $t->string('name', 100);
            $t->string('code', 100);
            $t->boolean('active')->default(true);
            $t->integer('position')->default(0);
            $t->timestampsTz();
            $t->unique(['kind', 'code']);
        });
        DB::statement("INSERT INTO editorial_categories(kind,name,code,created_at,updated_at) SELECT DISTINCT kind,category,category,now(),now() FROM (SELECT kind,draft->>'category' AS category FROM editorial_entries UNION SELECT kind,published->>'category' FROM editorial_entries) c WHERE category IS NOT NULL");
    }

    public function down(): void
    {
        throw new RuntimeException('Pemulihan taksonomi memerlukan cadangan.');
    }
};
