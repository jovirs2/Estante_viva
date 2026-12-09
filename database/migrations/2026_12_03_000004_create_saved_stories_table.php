<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_stories', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->unsignedTinyInteger('strangeness_level')->default(3);
            $t->text('premise');
            $t->longText('draft')->nullable();
            foreach (['protagonist_id' => 'protagonists', 'setting_id' => 'settings', 'cosmic_anomaly_id' => 'cosmic_anomalies', 'taboo_id' => 'taboos'] as $column => $table) {
                $t->foreignId($column)->nullable()->constrained($table)->nullOnDelete();
            }
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_stories');
    }
};
