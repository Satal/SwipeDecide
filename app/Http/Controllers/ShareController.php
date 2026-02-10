<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ExportLink;
use App\Services\SessionExportService;
use Illuminate\View\View;

class ShareController
{
    public function show(ExportLink $exportLink, SessionExportService $exportService): View
    {
        $session = $exportLink->session;
        $cards = $exportService->getDeduplicatedLikedCards($session);

        return view('exports.share-view', [
            'session' => $session,
            'cards' => $cards,
        ]);
    }
}
