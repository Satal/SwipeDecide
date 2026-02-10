<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\CardStatus;
use App\Enums\ExportLinkType;
use App\Models\CollaborativeParticipant;
use App\Models\CollaborativeSwipe;
use App\Models\ExportLink;
use Illuminate\Support\Collection;
use Livewire\Component;

class ComparisonView extends Component
{
    public ?string $token = null;

    public ?string $sessionTitle = null;

    public bool $showDisliked = false;

    public function mount(string $token): void
    {
        $this->token = $token;
    }

    public function toggleDisliked(): void
    {
        $this->showDisliked = ! $this->showDisliked;
    }

    public function render(): mixed
    {
        $exportLink = ExportLink::where('token', $this->token)
            ->where('type', ExportLinkType::Collaborative)
            ->firstOrFail();

        $session = $exportLink->session;
        $this->sessionTitle = $session->title;

        $participants = CollaborativeParticipant::where('session_id', $session->id)->get();

        if ($participants->count() < 2) {
            return view('livewire.comparison-view', [
                'participants' => $participants,
                'categories' => collect(),
                'waitingForMore' => true,
            ]);
        }

        // Get round 1 cards
        $round1 = $session->rounds()->where('round_number', 1)->first();
        if (! $round1) {
            return view('livewire.comparison-view', [
                'participants' => $participants,
                'categories' => collect(),
                'waitingForMore' => false,
            ]);
        }

        $cards = $round1->cards()->orderBy('sort_order')->get();

        // Use first two participants for comparison
        $p1 = $participants->first();
        $p2 = $participants->skip(1)->first();

        $p1Swipes = CollaborativeSwipe::where('participant_id', $p1->id)
            ->pluck('status', 'card_id');
        $p2Swipes = CollaborativeSwipe::where('participant_id', $p2->id)
            ->pluck('status', 'card_id');

        $categories = $this->categoriseMatches($cards, $p1Swipes, $p2Swipes, $p1, $p2);

        return view('livewire.comparison-view', [
            'participants' => $participants,
            'categories' => $categories,
            'waitingForMore' => false,
            'p1' => $p1,
            'p2' => $p2,
        ]);
    }

    /**
     * Categorise cards based on both participants' swipe statuses.
     */
    private function categoriseMatches(
        Collection $cards,
        Collection $p1Swipes,
        Collection $p2Swipes,
        CollaborativeParticipant $p1,
        CollaborativeParticipant $p2,
    ): Collection {
        $perfectMatches = collect();
        $strongMatches = collect();
        $matches = collect();
        $partialMatches = collect();
        $conflicts = collect();
        $bothDisliked = collect();

        $positive = [CardStatus::SuperLiked, CardStatus::Liked];
        $isPositive = fn (?CardStatus $s) => $s && in_array($s, $positive);
        $isSuperLike = fn (?CardStatus $s) => $s === CardStatus::SuperLiked;
        $isMaybe = fn (?CardStatus $s) => $s === CardStatus::Maybe;
        $isDislike = fn (?CardStatus $s) => $s === CardStatus::Disliked;

        foreach ($cards as $card) {
            $s1 = $p1Swipes->get($card->id);
            $s2 = $p2Swipes->get($card->id);

            // Skip if either hasn't swiped yet
            if (! $s1 || ! $s2) {
                continue;
            }

            $item = (object) [
                'card' => $card,
                'status1' => $s1,
                'status2' => $s2,
            ];

            // Perfect Match: both super-liked
            if ($isSuperLike($s1) && $isSuperLike($s2)) {
                $perfectMatches->push($item);
            }
            // Strong Match: one super-liked + one liked
            elseif (($isSuperLike($s1) && $s2 === CardStatus::Liked) || ($s1 === CardStatus::Liked && $isSuperLike($s2))) {
                $strongMatches->push($item);
            }
            // Match: both liked
            elseif ($s1 === CardStatus::Liked && $s2 === CardStatus::Liked) {
                $matches->push($item);
            }
            // Partial Match: one positive + one maybe
            elseif (($isPositive($s1) && $isMaybe($s2)) || ($isMaybe($s1) && $isPositive($s2))) {
                $partialMatches->push($item);
            }
            // Both disliked
            elseif ($isDislike($s1) && $isDislike($s2)) {
                $bothDisliked->push($item);
            }
            // Conflict: one positive, one disliked (or any other mismatch)
            elseif (($isPositive($s1) && $isDislike($s2)) || ($isDislike($s1) && $isPositive($s2))) {
                $conflicts->push($item);
            }
            // Everything else (both maybe, maybe + dislike, etc.) goes to partial/conflict
            elseif ($isMaybe($s1) && $isMaybe($s2)) {
                $partialMatches->push($item);
            } else {
                $conflicts->push($item);
            }
        }

        return collect([
            ['label' => 'Perfect Matches', 'emoji' => '&#9733;', 'colour' => 'swipe-super-like', 'items' => $perfectMatches],
            ['label' => 'Strong Matches', 'emoji' => '&#9829;', 'colour' => 'swipe-like', 'items' => $strongMatches],
            ['label' => 'Matches', 'emoji' => '&#10003;', 'colour' => 'swipe-like', 'items' => $matches],
            ['label' => 'Almost Matches', 'emoji' => '&#8776;', 'colour' => 'swipe-maybe', 'items' => $partialMatches],
            ['label' => 'Conflicts', 'emoji' => '&#8800;', 'colour' => 'swipe-dislike', 'items' => $conflicts],
            ['label' => 'Both Disliked', 'emoji' => '&#10007;', 'colour' => 'text-dim', 'items' => $bothDisliked, 'collapsible' => true],
        ])->filter(fn ($cat) => $cat['items']->isNotEmpty());
    }
}
