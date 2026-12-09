<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saved_stories', function (Blueprint $table): void {
            // Nome do autor real quando a obra foi importada por outra pessoa (EPUB de terceiros).
            $table->string('author_name', 160)->nullable()->after('title');
            // Origem da obra ('epub' quando veio da importação) e impressão digital do arquivo, para evitar duplicatas.
            $table->string('source', 20)->nullable()->after('is_published');
            $table->string('source_hash', 64)->nullable()->index()->after('source');
        });
    }

    public function down(): void
    {
        Schema::table('saved_stories', function (Blueprint $table): void {
            $table->dropIndex(['source_hash']);
            $table->dropColumn(['author_name', 'source', 'source_hash']);
        });
    }
};
