<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('saved_story_id')->constrained('saved_stories')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('body')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'saved_story_id']);
        });

        Schema::create('favorites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('saved_story_id')->constrained('saved_stories')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'saved_story_id']);
        });

        Schema::create('purchases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('saved_story_id')->constrained('saved_stories')->cascadeOnDelete();
            $table->unsignedInteger('price_cents')->default(0);
            $table->string('payment_method', 20)->nullable();
            $table->string('reference', 40)->nullable()->index();
            $table->timestamps();

            $table->unique(['user_id', 'saved_story_id']);
        });

        Schema::create('reading_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('saved_story_id')->constrained('saved_stories')->cascadeOnDelete();
            $table->foreignId('chapter_id')->nullable()->constrained('chapters')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'saved_story_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reading_progress');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('reviews');
    }
};
