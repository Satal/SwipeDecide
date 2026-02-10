<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\CardStatus;
use App\Jobs\UpdatePreferenceProfileJob;
use App\Models\Session;
use App\Models\UserPreference;
use App\Services\PreferenceProfileService;
use App\Services\SessionExportService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class SessionDone extends Component
{
    public Session $session;

    public ?string $shareUrl = null;

    // Preference update state
    public ?string $preferenceJobKey = null;

    public ?string $proposedProfile = null;

    public ?array $proposedChanges = null;

    public bool $preferenceAccepted = false;

    public bool $preferenceDismissed = false;

    public function mount(Session $session): void
    {
        $this->session = $session;

        // Auto-trigger preference update if preferences are enabled
        $preference = UserPreference::first();
        if ($preference && $preference->include_in_prompts && ! $this->preferenceDismissed) {
            $this->triggerPreferenceUpdate();
        }
    }

    public function createShareLink(): void
    {
        $exportService = new SessionExportService();
        $link = $exportService->createShareLink($this->session);
        $this->shareUrl = route('share.view', $link);
    }

    public function triggerPreferenceUpdate(): void
    {
        $service = new PreferenceProfileService();
        $preference = $service->getProfile();

        $this->preferenceJobKey = 'pref_update_' . $this->session->id;

        // Don't re-dispatch if already running or complete
        $cached = Cache::get($this->preferenceJobKey);
        if ($cached && in_array($cached['status'], ['complete', 'pending'])) {
            if ($cached['status'] === 'complete') {
                $this->proposedProfile = $cached['updated_profile'] ?? null;
                $this->proposedChanges = $cached['changes'] ?? [];
            }

            return;
        }

        Cache::put($this->preferenceJobKey, ['status' => 'pending'], now()->addMinutes(30));

        UpdatePreferenceProfileJob::dispatch(
            $this->preferenceJobKey,
            $this->session,
            $preference->auto_profile ?? 'No preference profile yet. Create one based on this session data.',
        );
    }

    public function checkPreferenceStatus(): void
    {
        if (! $this->preferenceJobKey) {
            return;
        }

        $cached = Cache::get($this->preferenceJobKey);

        if ($cached && $cached['status'] === 'complete') {
            $this->proposedProfile = $cached['updated_profile'] ?? null;
            $this->proposedChanges = $cached['changes'] ?? [];
        }
    }

    public function acceptPreferenceUpdate(): void
    {
        if (! $this->proposedProfile) {
            return;
        }

        $service = new PreferenceProfileService();
        $service->applyUpdate($this->proposedProfile);

        $this->preferenceAccepted = true;

        if ($this->preferenceJobKey) {
            Cache::forget($this->preferenceJobKey);
        }
    }

    public function dismissPreferenceUpdate(): void
    {
        $this->preferenceDismissed = true;
        $this->proposedProfile = null;
        $this->proposedChanges = null;

        if ($this->preferenceJobKey) {
            Cache::forget($this->preferenceJobKey);
        }
    }

    public function render(): mixed
    {
        // Poll for preference update result
        if ($this->preferenceJobKey && ! $this->proposedProfile && ! $this->preferenceDismissed && ! $this->preferenceAccepted) {
            $this->checkPreferenceStatus();
        }

        $finalCards = $this->getDeduplicatedLikedCards();

        return view('livewire.session-done', [
            'finalCards' => $finalCards,
            'clipboardText' => $this->formatForClipboard($finalCards),
            'preferenceLoading' => $this->preferenceJobKey && ! $this->proposedProfile && ! $this->preferenceDismissed && ! $this->preferenceAccepted,
        ]);
    }

    /**
     * Get deduplicated liked/super-liked cards.
     * If a card was carried forward and swiped differently later,
     * only keep the latest version in the chain.
     */
    private function getDeduplicatedLikedCards(): Collection
    {
        $allCards = $this->session->rounds()
            ->with('cards')
            ->orderByDesc('round_number')
            ->get()
            ->flatMap->cards;

        // Find all cards that are sources for other cards (i.e., have been carried forward)
        $sourceIds = $allCards->whereNotNull('source_card_id')
            ->pluck('source_card_id')
            ->toArray();

        // Filter: liked/super-liked, exclude cards that have been carried forward (superseded)
        $deduped = $allCards
            ->whereIn('status', [CardStatus::SuperLiked, CardStatus::Liked])
            ->reject(fn ($card) => in_array($card->id, $sourceIds))
            ->values();

        // Sort: super-liked first, then liked. Within each group, latest round first.
        return $deduped->sortBy([
            fn ($a, $b) => $a->status === CardStatus::SuperLiked ? -1 : ($b->status === CardStatus::SuperLiked ? 1 : 0),
            fn ($a, $b) => $b->round->round_number <=> $a->round->round_number,
            fn ($a, $b) => $a->sort_order <=> $b->sort_order,
        ])->values();
    }

    private function formatForClipboard(Collection $cards): string
    {
        $lines = [];
        $lines[] = $this->session->title ?? 'SwipeDecide Results';
        $lines[] = str_repeat('=', 40);
        $lines[] = '';

        foreach ($cards as $i => $card) {
            $prefix = $card->status === CardStatus::SuperLiked ? '*** ' : '';
            $lines[] = ($i + 1) . '. ' . $prefix . $card->title;
            $lines[] = '   ' . $card->description;
            $lines[] = '';
        }

        return implode("\n", $lines);
    }
}
