<?php

namespace App\Http\Controllers\Admin\Schedule\NotulensiRapat;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Schedule\NotulensiRapat\DeleteNotulensiRecordRequest;
use App\Http\Requests\Admin\Schedule\NotulensiRapat\SaveMeetingMinuteRequest;
use App\Http\Requests\Admin\Schedule\NotulensiRapat\SaveTorCommentRequest;
use App\Http\Requests\Admin\Schedule\NotulensiRapat\SaveTorRequest;
use App\Models\ScheduleMeetingMinute;
use App\Models\ScheduleMeetingTor;
use App\Models\ScheduleMeetingTorComment;
use App\Services\ScheduleNotulensiRapatService;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Endpoint JSON & lampiran aman untuk Modul Notulensi Rapat (Persiapan, Overhaul, & TOR).
 *
 * Status HTTP:
 * 200 berhasil · 201 dibuat · 401 belum login · 403 tanpa hak akses/ubah
 * 404 data tidak ditemukan · 419 sesi CSRF habis · 422 validasi · 429 throttle · 500 server error.
 */
class ScheduleNotulensiRapatController extends Controller
{
    private const LOG_CHANNEL = 'schedule_notulensi_rapat';

    public function __construct(private readonly ScheduleNotulensiRapatService $service) {}

    public function data(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'plant' => ['nullable', 'string', 'max:100'],
        ]);

        return $this->guard($request, 'data.read', function () use ($request, $validated): JsonResponse {
            return response()->json([
                'data' => $this->service->state(
                    $request->user(),
                    isset($validated['year']) ? (int) $validated['year'] : null,
                    $validated['plant'] ?? null,
                ),
            ]);
        });
    }

    public function storeMeeting(SaveMeetingMinuteRequest $request): JsonResponse
    {
        return $this->guard($request, 'meeting.create', function () use ($request): JsonResponse {
            $meeting = $this->service->createMeeting(
                $request->validated(),
                [
                    'foto1' => $request->file('foto1'),
                    'foto2' => $request->file('foto2'),
                    'daftar_hadir' => $request->file('daftar_hadir'),
                ],
                $request->user(),
            );

            $filterYear = $request->filled('filter_year') ? (int) $request->input('filter_year') : (int) $meeting->year;
            $filterPlant = $request->input('filter_plant');

            return response()->json([
                'message' => $meeting->is_draft ? 'Draf notulen rapat berhasil disimpan.' : 'Notulen rapat berhasil disimpan.',
                'record' => $this->service->presentMeeting($meeting),
                'data' => $this->service->state($request->user(), $filterYear, is_string($filterPlant) ? $filterPlant : null),
            ], Response::HTTP_CREATED);
        });
    }

    public function updateMeeting(SaveMeetingMinuteRequest $request, ScheduleMeetingMinute $meeting): JsonResponse
    {
        return $this->guard($request, 'meeting.update', function () use ($request, $meeting): JsonResponse {
            $updated = $this->service->updateMeeting(
                $meeting,
                $request->validated(),
                [
                    'foto1' => $request->file('foto1'),
                    'foto2' => $request->file('foto2'),
                    'daftar_hadir' => $request->file('daftar_hadir'),
                ],
                $request->user(),
            );

            $filterYear = $request->filled('filter_year') ? (int) $request->input('filter_year') : (int) $updated->year;
            $filterPlant = $request->input('filter_plant');

            return response()->json([
                'message' => $updated->is_draft ? 'Draf notulen rapat berhasil diperbarui.' : 'Notulen rapat berhasil diperbarui.',
                'record' => $this->service->presentMeeting($updated),
                'data' => $this->service->state($request->user(), $filterYear, is_string($filterPlant) ? $filterPlant : null),
            ]);
        });
    }

    public function destroyMeeting(DeleteNotulensiRecordRequest $request, ScheduleMeetingMinute $meeting): JsonResponse
    {
        return $this->guard($request, 'meeting.delete', function () use ($request, $meeting): JsonResponse {
            $year = $request->filled('filter_year') ? (int) $request->input('filter_year') : (int) $meeting->year;
            $plant = $request->input('filter_plant');

            $this->service->deleteMeeting($meeting);

            return response()->json([
                'message' => 'Notulen rapat berhasil dihapus.',
                'data' => $this->service->state($request->user(), $year, is_string($plant) ? $plant : null),
            ]);
        });
    }

    public function downloadAttachment(Request $request, ScheduleMeetingMinute $meeting, string $slot): Response
    {
        try {
            $file = $this->service->resolveAttachment($meeting, $slot);
            $disk = Storage::disk(ScheduleNotulensiRapatService::STORAGE_DISK);
            $disposition = $request->boolean('download') ? 'attachment' : 'inline';

            return response($disk->get($file['path']), Response::HTTP_OK, [
                'Content-Type' => $file['mime'],
                'Content-Disposition' => $disposition.'; filename="'.$file['filename'].'"',
                'Cache-Control' => 'private, max-age=300',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (HttpExceptionInterface $exception) {
            abort($exception->getStatusCode(), $exception->getMessage());
        } catch (Throwable $exception) {
            Log::channel(self::LOG_CHANNEL)->error('Gagal menyajikan lampiran notulen rapat', [
                'action' => 'meeting.attachment',
                'meeting_id' => $meeting->id,
                'slot' => $slot,
                'user_id' => $request->user()?->id,
                'error' => $exception->getMessage(),
            ]);
            abort(Response::HTTP_INTERNAL_SERVER_ERROR, 'Gagal mengambil berkas lampiran.');
        }
    }

    public function storeTor(SaveTorRequest $request): JsonResponse
    {
        return $this->guard($request, 'tor.create', function () use ($request): JsonResponse {
            $tor = $this->service->createTor($request->validated(), $request->user());
            $filterYear = $request->filled('filter_year') ? (int) $request->input('filter_year') : (int) $tor->year;
            $filterPlant = $request->input('filter_plant');

            return response()->json([
                'message' => $tor->is_draft ? 'Draf Term of Reference (TOR) berhasil disimpan.' : 'Term of Reference (TOR) berhasil disimpan.',
                'record' => $this->service->presentTor($tor),
                'data' => $this->service->state($request->user(), $filterYear, is_string($filterPlant) ? $filterPlant : null),
            ], Response::HTTP_CREATED);
        });
    }

    public function updateTor(SaveTorRequest $request, ScheduleMeetingTor $tor): JsonResponse
    {
        return $this->guard($request, 'tor.update', function () use ($request, $tor): JsonResponse {
            $updated = $this->service->updateTor($tor, $request->validated(), $request->user());
            $filterYear = $request->filled('filter_year') ? (int) $request->input('filter_year') : (int) $updated->year;
            $filterPlant = $request->input('filter_plant');

            return response()->json([
                'message' => $updated->is_draft ? 'Draf Term of Reference (TOR) berhasil diperbarui.' : 'Term of Reference (TOR) berhasil diperbarui.',
                'record' => $this->service->presentTor($updated),
                'data' => $this->service->state($request->user(), $filterYear, is_string($filterPlant) ? $filterPlant : null),
            ]);
        });
    }

    public function destroyTor(DeleteNotulensiRecordRequest $request, ScheduleMeetingTor $tor): JsonResponse
    {
        return $this->guard($request, 'tor.delete', function () use ($request, $tor): JsonResponse {
            $year = $request->filled('filter_year') ? (int) $request->input('filter_year') : (int) $tor->year;
            $plant = $request->input('filter_plant');

            $this->service->deleteTor($tor);

            return response()->json([
                'message' => 'Term of Reference (TOR) berhasil dihapus.',
                'data' => $this->service->state($request->user(), $year, is_string($plant) ? $plant : null),
            ]);
        });
    }

    public function indexTorComments(Request $request, ScheduleMeetingTor $tor): JsonResponse
    {
        return $this->guard($request, 'tor.comments.read', function () use ($tor): JsonResponse {
            $comments = $this->service->listTorComments($tor);

            return response()->json([
                'tor_id' => $tor->id,
                'comments' => $comments,
                'comments_count' => count($comments),
            ]);
        });
    }

    public function storeTorComment(SaveTorCommentRequest $request, ScheduleMeetingTor $tor): JsonResponse
    {
        return $this->guard($request, 'tor.comments.create', function () use ($request, $tor): JsonResponse {
            $comment = $this->service->createTorComment($tor, $request->validated(), $request->user());
            $comments = $this->service->listTorComments($tor);

            return response()->json([
                'message' => 'Komentar review TOR berhasil ditambahkan.',
                'record' => $this->service->presentTorComment($comment),
                'comments' => $comments,
                'comments_count' => count($comments),
            ], Response::HTTP_CREATED);
        });
    }

    public function updateTorComment(SaveTorCommentRequest $request, ScheduleMeetingTorComment $comment): JsonResponse
    {
        return $this->guard($request, 'tor.comments.update', function () use ($request, $comment): JsonResponse {
            $updated = $this->service->updateTorComment($comment, $request->validated(), $request->user());
            $tor = $updated->tor;
            $comments = $tor ? $this->service->listTorComments($tor) : [];

            return response()->json([
                'message' => 'Komentar review TOR berhasil diperbarui.',
                'record' => $this->service->presentTorComment($updated),
                'comments' => $comments,
                'comments_count' => count($comments),
            ]);
        });
    }

    public function destroyTorComment(DeleteNotulensiRecordRequest $request, ScheduleMeetingTorComment $comment): JsonResponse
    {
        return $this->guard($request, 'tor.comments.delete', function () use ($comment): JsonResponse {
            $tor = $comment->tor;
            $this->service->deleteTorComment($comment);
            $comments = $tor ? $this->service->listTorComments($tor) : [];

            return response()->json([
                'message' => 'Komentar review TOR berhasil dihapus.',
                'comments' => $comments,
                'comments_count' => count($comments),
            ]);
        });
    }

    private function guard(Request $request, string $action, Closure $callback): JsonResponse
    {
        try {
            return $callback();
        } catch (ValidationException|AuthorizationException $exception) {
            throw $exception;
        } catch (HttpExceptionInterface $exception) {
            return response()->json([
                'message' => $exception->getMessage() ?: 'Permintaan tidak dapat diproses.',
            ], $exception->getStatusCode());
        } catch (Throwable $exception) {
            Log::channel(self::LOG_CHANNEL)->error('Kesalahan tak terduga pada modul Notulensi Rapat', [
                'action' => $action,
                'user_id' => $request->user()?->id,
                'ip' => $request->ip(),
                'error' => $exception->getMessage(),
                'exception' => $exception::class,
            ]);

            return response()->json([
                'message' => 'Terjadi kesalahan pada server saat memproses data Notulensi Rapat. Silakan coba lagi.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
