<?php

namespace App\Services;

use App\Models\ScheduleMeetingMinute;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Ekspor PDF resmi 4 halaman untuk Minutes of Meeting (Persiapan & Overhaul).
 */
class ScheduleNotulensiMomPdfExporter
{
    public function build(ScheduleMeetingMinute $meeting): DomPdfWrapper
    {
        $meeting->loadMissing('items');

        $allItems = $meeting->items->values();
        $firstPageItems = $allItems->slice(0, 2)->values();
        $secondPageItems = $allItems->slice(2)->values();

        $agenda = is_array($meeting->agenda_json) ? array_values($meeting->agenda_json) : [];
        $hse = is_array($meeting->hse_json) && $meeting->hse_json !== []
            ? array_values($meeting->hse_json)
            : ScheduleNotulensiRapatService::DEFAULT_HSE;

        return Pdf::loadView('pdf.schedule-notulensi-mom', [
            'meeting' => $meeting,
            'categoryLabel' => $meeting->category === ScheduleMeetingMinute::CATEGORY_OVERHAUL ? 'Overhaul' : 'Persiapan',
            'meetingDateLabel' => ScheduleNotulensiRapatService::formatIndonesianDate($meeting->meeting_date, true),
            'signDateLabel' => ScheduleNotulensiRapatService::formatIndonesianDate($meeting->sign_date ?? $meeting->meeting_date, false),
            'agenda' => $agenda,
            'hse' => $hse,
            'firstPageItems' => $firstPageItems,
            'secondPageItems' => $secondPageItems,
            'logoTonasa' => $this->publicImageDataUri('assets/images/logo/logo-st2.png'),
            'logoSig' => $this->publicImageDataUri('assets/images/logo/logo-sig.png'),
            'foto1' => $this->privateImageDataUri($meeting->foto1_path),
            'foto2' => $this->privateImageDataUri($meeting->foto2_path),
            'daftarHadir' => $this->privateImageDataUri($meeting->daftar_hadir_path),
        ])->setPaper('a4', 'portrait');
    }

    public function filename(ScheduleMeetingMinute $meeting): string
    {
        $slug = Str::slug($meeting->title ?: 'notulen-rapat');
        $date = $meeting->meeting_date?->format('Ymd') ?? now()->format('Ymd');

        return sprintf('mom-%s-%s-%s.pdf', $meeting->category, $date, Str::limit($slug, 48, ''));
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

    private function privateImageDataUri(?string $relativePath): ?string
    {
        if (! is_string($relativePath) || $relativePath === '' || str_contains($relativePath, '..')) {
            return null;
        }

        if (! str_starts_with($relativePath, ScheduleNotulensiRapatService::ATTACHMENT_PREFIX.'/')) {
            return null;
        }

        $disk = Storage::disk(ScheduleNotulensiRapatService::STORAGE_DISK);
        if (! $disk->exists($relativePath)) {
            return null;
        }

        $bytes = $disk->get($relativePath);
        if ($bytes === '') {
            return null;
        }

        $ext = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }
}
