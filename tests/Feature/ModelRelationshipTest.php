<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CardStatus;
use App\Enums\RoundStatus;
use App\Enums\SessionStatus;
use App\Models\Card;
use App\Models\Round;
use App\Models\Session;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_round_card_chain(): void
    {
        $session = Session::create([
            'title' => 'Test Session',
            'initial_prompt' => 'Gift ideas for a photographer',
            'status' => SessionStatus::Active,
            'cards_per_round' => 10,
        ]);

        $round = Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::InProgress,
        ]);

        $card = Card::create([
            'round_id' => $round->id,
            'title' => 'Camera Lens',
            'description' => 'A high-quality prime lens for portrait photography.',
            'sort_order' => 1,
            'status' => CardStatus::Pending,
        ]);

        // Verify relationships load correctly
        $this->assertCount(1, $session->rounds);
        $this->assertCount(1, $round->cards);
        $this->assertTrue($card->round->is($round));
        $this->assertTrue($round->session->is($session));

        // Verify enum casting
        $this->assertSame(SessionStatus::Active, $session->status);
        $this->assertSame(RoundStatus::InProgress, $round->status);
        $this->assertSame(CardStatus::Pending, $card->status);
    }

    public function test_card_self_referencing_relationship(): void
    {
        $session = Session::create([
            'title' => 'Test',
            'initial_prompt' => 'Test prompt for card relationships',
            'status' => SessionStatus::Active,
            'cards_per_round' => 10,
        ]);

        $round1 = Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::Completed,
        ]);

        $originalCard = Card::create([
            'round_id' => $round1->id,
            'title' => 'Original Card',
            'description' => 'This card will be carried forward.',
            'sort_order' => 1,
            'status' => CardStatus::Maybe,
        ]);

        $round2 = Round::create([
            'session_id' => $session->id,
            'round_number' => 2,
            'status' => RoundStatus::InProgress,
        ]);

        $carriedCard = Card::create([
            'round_id' => $round2->id,
            'title' => 'Original Card',
            'description' => 'This card will be carried forward.',
            'sort_order' => 1,
            'status' => CardStatus::Pending,
            'carried_forward' => true,
            'source_card_id' => $originalCard->id,
        ]);

        $this->assertTrue($carriedCard->sourceCard->is($originalCard));
        $this->assertTrue($carriedCard->carried_forward);
        $this->assertCount(1, $originalCard->derivedCards);
    }

    public function test_session_has_uuid_primary_key(): void
    {
        $session = Session::create([
            'title' => 'UUID Test',
            'initial_prompt' => 'Testing UUID generation works',
            'status' => SessionStatus::Active,
            'cards_per_round' => 10,
        ]);

        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/',
            $session->id
        );
    }
}
