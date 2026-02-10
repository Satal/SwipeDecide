<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cards', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('round_id')->constrained('rounds')->cascadeOnDelete();
            $table->string('title');
            $table->text('description');
            $table->integer('sort_order')->default(0);
            $table->string('status')->default('pending');
            $table->string('dislike_reason')->nullable();
            $table->boolean('carried_forward')->default(false);
            $table->foreignUuid('source_card_id')->nullable()->constrained('cards')->nullOnDelete();
            $table->timestamp('swiped_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('round_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cards');
    }
};
