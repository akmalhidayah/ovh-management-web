<?php

namespace App\Services;

use App\Models\ScheduleMeetingTor;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;
use Illuminate\Support\Str;

/**
 * Ekspor PDF resmi 2 halaman untuk Term of Reference (TOR).
 */
class ScheduleNotulensiTorPdfExporter
{
    public function build(ScheduleMeetingTor $tor): DomPdfWrapper
    {
        $rundown = is_array($tor->rundown_json) ? array_values($tor->rundown_json) : [];

        return Pdf::loadView('pdf.schedule-notulensi-tor', [
            'tor' => $tor,
            'torDateLabel' => ScheduleNotulensiRapatService::formatIndonesianDate($tor->tor_date, false),
            'signDateLabel' => ScheduleNotulensiRapatService::formatIndonesianDate($tor->sign_date ?? $tor->tor_date, false),
            'rundown' => $rundown,
            'logoTonasa' => $this->publicImageDataUri('assets/images/logo/logo-st2.png'),
            'logoSig' => $this->publicImageDataUri('assets/images/logo/logo-sig.png'),
        ])->setPaper('a4', 'portrait');
    }

    public function filename(ScheduleMeetingTor $tor): string
    {
        $slug = Str::slug($tor->title ?: 'term-of-reference');
        $date = $tor->tor_date?->format('Ymd') ?? now()->format('Ymd');

        return sprintf('tor-%s-%s.pdf', $date, Str::limit($slug, 48, ''));
    }

    private function publicImageDataUri(string $relativePublicPath): ?string
    {
        $fullPath = public_path($relativePublicPath);
        if (! is_file($fullPath) || ! is_readable($fullPath)) {
            return null;
        }

        $bytes = @file_get_contents($fullPath);
        if ($bytes === false || $bytes === '') {
            return null;
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }
}
