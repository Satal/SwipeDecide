<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collaborative_swipes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('card_id')->constrained('cards')->cascadeOnDelete();
            $table->foreignUuid('participant_id')->constrained('collaborative_participants')->cascadeOnDelete();
            $table->string('status'); // liked, disliked, maybe, super_liked
            $table->string('dislike_reason')->nullable();
            $table->timestamp('swiped_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collaborative_swipes');
    }
};
