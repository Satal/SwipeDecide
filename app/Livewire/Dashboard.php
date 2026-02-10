<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\CardStatus;
use App\Enums\SessionStatus;
use App\Models\Session;
use Livewire\Component;

class Dashboard extends Component
{
    public int $perPage = 20;

    public int $activeCount = 0;

    public int $completedCount = 0;

    public ?string $deletingSessionId = null;

    public function mount(): void
    {
        $this->loadCounts();
    }

    public function loadMore(): void
    {
        $this->perPage += 20;
    }

    public function confirmDelete(string $sessionId): void
    {
        $this->deletingSessionId = $sessionId;
    }

    public function cancelDelete(): void
    {
        $this->deletingSessionId = null;
    }

    public function deleteSession(string $sessionId): void
    {
        $session = Session::findOrFail($sessionId);
        $session->delete();
        $this->deletingSessionId = null;
        $this->loadCounts();
    }

    public function render(): mixed
    {
        $sessions = Session::query()
            ->withCount('rounds')
            ->withCount(['rounds as liked_count' => function ($query) {
                $query->whereHas('cards', function ($q) {
                    $q->whereIn('status', [CardStatus::Liked, CardStatus::SuperLiked]);
                });
            }])
            ->orderByDesc('updated_at')
            ->take($this->perPage)
            ->get();

        $activeSessions = $sessions->where('status', SessionStatus::Active)->values();
        $completedSessions = $sessions->where('status', SessionStatus::Completed)->values();

        $totalSessions = Session::count();

        return view('livewire.dashboard', [
            'activeSessions' => $activeSessions,
            'completedSessions' => $completedSessions,
            'hasMore' => $totalSessions > $this->perPage,
        ]);
    }

    private function loadCounts(): void
    {
        $this->activeCount = Session::where('status', SessionStatus::Active)->count();
        $this->completedCount = Session::where('status', SessionStatus::Completed)->count();
    }

    public function getLikedCountForSession(Session $session): int
    {
        return $session->rounds()
            ->with('cards')
            ->get()
            ->flatMap->cards
            ->whereIn('status', [CardStatus::Liked, CardStatus::SuperLiked])
            ->count();
    }

    public static function formatDate(\Illuminate\Support\Carbon $date): string
    {
        $now = now();

        if ($date->isToday()) {
            return 'Today';
        }

        if ($date->isYesterday()) {
            return 'Yesterday';
        }

        if ($date->diffInDays($now) < 7) {
            return $date->format('l'); // Day name
        }

        if ($date->year === $now->year) {
            return $date->format('j M'); // e.g. "3 Feb"
        }

        return $date->format('j M Y'); // e.g. "3 Feb 2025"
    }
}
