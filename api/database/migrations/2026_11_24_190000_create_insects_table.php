<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedInteger('dex_number')->unique();
            $table->string('label')->unique()->comment('What the identifier returns');
            $table->string('common_name');
            $table->string('scientific_name');
            $table->string('order');
            $table->string('family');
            $table->text('description');
            $table->string('habitat');
            $table->string('diet');
            $table->string('size_measure')->comment('What the size refers to, e.g. wingspan');
            $table->unsignedInteger('size_min_mm');
            $table->unsignedInteger('size_max_mm');
            $table->string('rarity');
            $table->json('fun_facts');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insects');
    }
};
