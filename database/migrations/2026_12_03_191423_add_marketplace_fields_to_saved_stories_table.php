<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('saved_stories', function (Blueprint $table): void {
            $table->string('genre', 80)->nullable()->after('title');
            $table->text('synopsis')->nullable()->after('premise');
            $table->unsignedInteger('price_cents')->default(0)->after('strangeness_level');
            $table->string('offer_type', 30)->default('free')->after('price_cents');
            $table->boolean('is_published')->default(false)->index()->after('offer_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('saved_stories', function (Blueprint $table): void {
            $table->dropIndex(['is_published']);
            $table->dropColumn(['genre', 'synopsis', 'price_cents', 'offer_type', 'is_published']);
        });
    }
};
