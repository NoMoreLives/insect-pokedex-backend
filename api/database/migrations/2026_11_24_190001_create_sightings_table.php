<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sightings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('insect_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('photo_path');
            $table->string('status');
            $table->float('confidence')->nullable();
            $table->json('predictions')->nullable();
            $table->timestamp('identified_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'insect_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sightings');
    }
};
