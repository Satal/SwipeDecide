<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CardStatus;
use App\Enums\ExportLinkType;
use App\Models\ExportLink;
use App\Models\Session;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SessionExportService
{
    /**
     * Generate a PDF for the session and return its path.
     */
    public function generatePdf(Session $session): string
    {
        $cards = $this->getDeduplicatedLikedCards($session);

        $pdf = Pdf::loadView('exports.session-pdf', [
            'session' => $session,
            'cards' => $cards,
        ]);

        $filename = 'swipedecide-' . Str::slug($session->title ?? 'session') . '.pdf';
        $path = storage_path('app/exports/' . $filename);

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $pdf->save($path);

        return $path;
    }

    /**
     * Create a read-only share link for the session.
     */
    public function createShareLink(Session $session): ExportLink
    {
        return ExportLink::create([
            'session_id' => $session->id,
            'token' => Str::random(32),
            'type' => ExportLinkType::Readonly,
        ]);
    }

    /**
     * Get deduplicated liked/super-liked cards for export.
     */
    public function getDeduplicatedLikedCards(Session $session): Collection
    {
        $allCards = $session->rounds()
            ->with('cards')
            ->orderByDesc('round_number')
            ->get()
            ->flatMap->cards;

        $sourceIds = $allCards->whereNotNull('source_card_id')
            ->pluck('source_card_id')
            ->toArray();

        return $allCards
            ->whereIn('status', [CardStatus::SuperLiked, CardStatus::Liked])
            ->reject(fn ($card) => in_array($card->id, $sourceIds))
            ->sortBy([
                fn ($a, $b) => $a->status === CardStatus::SuperLiked ? -1 : ($b->status === CardStatus::SuperLiked ? 1 : 0),
                fn ($a, $b) => $a->sort_order <=> $b->sort_order,
            ])
            ->values();
    }
}
