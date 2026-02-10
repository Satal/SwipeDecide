<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title');
            $table->text('initial_prompt');
            $table->text('enhanced_prompt')->nullable();
            $table->json('context_answers')->nullable();
            $table->string('status')->default('active');
            $table->foreignUuid('llm_provider_id')->nullable()->constrained('llm_providers')->nullOnDelete();
            $table->integer('cards_per_round')->default(10);
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
    }
};
