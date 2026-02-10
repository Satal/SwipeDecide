<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Session;
use App\Services\SessionExportService;
use Illuminate\Http\Response;

class ExportController
{
    public function pdf(Session $session, SessionExportService $exportService): Response
    {
        $path = $exportService->generatePdf($session);
        $filename = basename($path);

        return response(file_get_contents($path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
