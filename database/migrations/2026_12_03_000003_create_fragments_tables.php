<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = ['protagonists', 'settings', 'cosmic_anomalies', 'taboos'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->id();
                $t->text('name');
                $t->text('description')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->tables) as $table) {
            Schema::dropIfExists($table);
        }
    }
};
