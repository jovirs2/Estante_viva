<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chapters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('saved_story_id')->constrained('saved_stories')->cascadeOnDelete();
            $table->unsignedInteger('position')->default(1);
            $table->string('title');
            $table->longText('body')->nullable();
            $table->boolean('is_preview')->default(false);
            $table->timestamps();

            $table->index(['saved_story_id', 'position']);
        });

        // Rascunhos antigos viram o primeiro capítulo (e ficam como amostra grátis).
        DB::table('saved_stories')
            ->whereNotNull('draft')
            ->where('draft', '!=', '')
            ->get(['id', 'draft'])
            ->each(function ($story): void {
                DB::table('chapters')->insert([
                    'saved_story_id' => $story->id,
                    'position' => 1,
                    'title' => 'Capítulo 1',
                    'body' => $story->draft,
                    'is_preview' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('chapters');
    }
};
