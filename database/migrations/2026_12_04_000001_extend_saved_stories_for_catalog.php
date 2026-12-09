<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saved_stories', function (Blueprint $table): void {
            $table->string('cover_tone', 20)->nullable()->after('genre');
            $table->string('cover_path')->nullable()->after('cover_tone');
            $table->json('tags')->nullable()->after('cover_path');
            $table->unsignedInteger('views_count')->default(0)->after('is_published');
            $table->timestamp('published_at')->nullable()->index()->after('views_count');
        });

        // A vitrine agora trabalha com apenas dois modelos de oferta: gratuita ou à venda.
        DB::table('saved_stories')->whereIn('offer_type', ['chapters', 'license'])->where('price_cents', 0)->update(['offer_type' => 'free']);
        DB::table('saved_stories')->whereIn('offer_type', ['chapters', 'license'])->update(['offer_type' => 'story']);
        DB::table('saved_stories')->where('is_published', true)->whereNull('published_at')->update(['published_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('saved_stories', function (Blueprint $table): void {
            $table->dropIndex(['published_at']);
            $table->dropColumn(['cover_tone', 'cover_path', 'tags', 'views_count', 'published_at']);
        });
    }
};
