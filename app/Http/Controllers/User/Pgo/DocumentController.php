<?php

namespace App\Http\Controllers\User\Pgo;

use App\Http\Controllers\Controller;
use App\Models\SchedulePgoRequest;
use App\Services\SchedulePgoService;
use App\Support\UserRoleUiData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class DocumentController extends Controller
{
    public function index(): View
    {
        return view('user.pgo.documents.index', UserRoleUiData::pgoDocuments());
    }

    public function attachment(Request $request, SchedulePgoRequest $pgoRequest, string $type, SchedulePgoService $service): Response
    {
        abort_if($pgoRequest->is_draft, Response::HTTP_NOT_FOUND);

        $resolved = $type === 'location_photo'
            ? $service->resolveLocationPhoto($pgoRequest)
            : $service->resolveDrawing($pgoRequest);

        $disk = Storage::disk(SchedulePgoService::STORAGE_DISK);
        $inlineAllowed = in_array($resolved['mime'], [
            'image/jpeg',
            'image/png',
            'image/webp',
            'application/pdf',
        ], true);
        $disposition = $request->boolean('inline') && $inlineAllowed ? 'inline' : 'attachment';

        return response()->stream(
            static function () use ($disk, $resolved): void {
                $stream = $disk->readStream($resolved['path']);
                if (is_resource($stream)) {
                    fpassthru($stream);
                    fclose($stream);
                }
            },
            Response::HTTP_OK,
            [
                'Content-Type' => $resolved['mime'],
                'Content-Disposition' => $disposition.'; filename="'.$resolved['filename'].'"',
                'Cache-Control' => 'no-store, private',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
