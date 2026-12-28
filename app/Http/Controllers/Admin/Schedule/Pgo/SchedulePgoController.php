<?php

namespace App\Http\Controllers\Admin\Schedule\Pgo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Schedule\Pgo\DeletePgoRecordRequest;
use App\Http\Requests\Admin\Schedule\Pgo\SavePgoBudgetRequest;
use App\Http\Requests\Admin\Schedule\Pgo\SavePgoNoteRequest;
use App\Http\Requests\Admin\Schedule\Pgo\SavePgoRequest;
use App\Models\SchedulePgoBudget;
use App\Models\SchedulePgoNote;
use App\Models\SchedulePgoRequest;
use App\Services\SchedulePgoService;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Endpoint JSON & file aman untuk Rencana Kerja PGO & TS.
 *
 * Status HTTP:
 * 200 berhasil · 201 dibuat · 204 dihapus · 401 belum login · 403 tanpa hak akses/ubah
 * 404 data tidak ditemukan · 409 duplikasi data · 419 sesi CSRF habis
 * 422 validasi · 429 terlalu banyak permintaan · 500 kesalahan server (dicatat di log).
 */
class SchedulePgoController extends Controller
{
    private const LOG_CHANNEL = 'schedule_pgo';

    public function __construct(private readonly SchedulePgoService $service) {}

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

    public function storeRequest(SavePgoRequest $request): JsonResponse
    {
        return $this->guard($request, 'request.create', function () use ($request): JsonResponse {
            $record = $this->service->createRequest(
                $request->user(),
                $request->validated(),
                $request->file('location_photo'),
                $request->file('drawing'),
            );

            return response()->json([
                'message' => $record->is_draft ? 'Draf ajuan PGO & TS tersimpan.' : 'Ajuan PGO & TS tersimpan.',
                'record' => $this->service->presentRequest($record),
                'data' => $this->service->state($request->user(), $record->year, $request->input('filter_plant')),
            ], Response::HTTP_CREATED);
        });
    }

    public function updateRequest(SavePgoRequest $request, SchedulePgoRequest $pgoRequest): JsonResponse
    {
        return $this->guard($request, 'request.update', function () use ($request, $pgoRequest): JsonResponse {
            $updated = $this->service->updateRequest(
                $request->user(),
                $pgoRequest,
                $request->validated(),
                $request->file('location_photo'),
                $request->file('drawing'),
            );

            return response()->json([
                'message' => $updated->is_draft ? 'Draf ajuan PGO & TS diperbarui.' : 'Ajuan PGO & TS diperbarui.',
                'record' => $this->service->presentRequest($updated),
                'data' => $this->service->state($request->user(), $updated->year, $request->input('filter_plant')),
            ]);
        }, ['request_id' => $pgoRequest->id]);
    }

    public function destroyRequest(DeletePgoRecordRequest $request, SchedulePgoRequest $pgoRequest): Response
    {
        return $this->guard($request, 'request.delete', function () use ($pgoRequest): Response {
            $this->service->deleteRequest($pgoRequest);

            return response()->noContent();
        }, ['request_id' => $pgoRequest->id]);
    }

    public function downloadLocationPhoto(Request $request, SchedulePgoRequest $pgoRequest): Response
    {
        return $this->guard($request, 'request.location_photo', function () use ($request, $pgoRequest): Response {
            $resolved = $this->service->resolveLocationPhoto($pgoRequest);

            return $this->streamPrivateFile($request, $resolved);
        }, ['request_id' => $pgoRequest->id]);
    }

    public function downloadDrawing(Request $request, SchedulePgoRequest $pgoRequest): Response
    {
        return $this->guard($request, 'request.drawing', function () use ($request, $pgoRequest): Response {
            $resolved = $this->service->resolveDrawing($pgoRequest);

            return $this->streamPrivateFile($request, $resolved);
        }, ['request_id' => $pgoRequest->id]);
    }

    public function storeBudget(SavePgoBudgetRequest $request): JsonResponse
    {
        return $this->guard($request, 'budget.create', function () use ($request): JsonResponse {
            $budget = $this->service->createBudget($request->user(), $request->validated());

            return response()->json([
                'message' => 'Rencana anggaran PGO & TS tersimpan.',
                'record' => $this->service->presentBudget($budget),
                'data' => $this->service->state($request->user(), $budget->year, $request->input('filter_plant')),
            ], Response::HTTP_CREATED);
        });
    }

    public function updateBudget(SavePgoBudgetRequest $request, SchedulePgoBudget $budget): JsonResponse
    {
        return $this->guard($request, 'budget.update', function () use ($request, $budget): JsonResponse {
            $updated = $this->service->updateBudget($request->user(), $budget, $request->validated());

            return response()->json([
                'message' => 'Rencana anggaran PGO & TS diperbarui.',
                'record' => $this->service->presentBudget($updated),
                'data' => $this->service->state($request->user(), $updated->year, $request->input('filter_plant')),
            ]);
        }, ['budget_id' => $budget->id]);
    }

    public function destroyBudget(DeletePgoRecordRequest $request, SchedulePgoBudget $budget): Response
    {
        return $this->guard($request, 'budget.delete', function () use ($budget): Response {
            $this->service->deleteBudget($budget);

            return response()->noContent();
        }, ['budget_id' => $budget->id]);
    }

    public function indexNotes(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'scope' => ['required', 'string', Rule::in(SchedulePgoNote::SCOPES)],
            'reference_id' => ['nullable', 'integer', 'min:1'],
            'search' => ['nullable', 'string', 'max:160'],
        ]);

        return $this->guard($request, 'note.list', function () use ($validated): JsonResponse {
            return response()->json([
                'notes' => $this->service->listNotes(
                    $validated['scope'],
                    isset($validated['reference_id']) ? (int) $validated['reference_id'] : null,
                    $validated['search'] ?? null,
                ),
            ]);
        }, ['scope' => $validated['scope']]);
    }

    public function storeNote(SavePgoNoteRequest $request): JsonResponse
    {
        return $this->guard($request, 'note.create', function () use ($request): JsonResponse {
            $note = $this->service->createNote($request->user(), $request->validated());

            return response()->json([
                'message' => 'Catatan tersimpan.',
                'record' => $this->service->presentNote($note),
                'notes' => $this->service->listNotes($note->scope, $note->reference_id),
            ], Response::HTTP_CREATED);
        });
    }

    public function updateNote(SavePgoNoteRequest $request, SchedulePgoNote $note): JsonResponse
    {
        return $this->guard($request, 'note.update', function () use ($request, $note): JsonResponse {
            $updated = $this->service->updateNote($request->user(), $note, $request->validated());

            return response()->json([
                'message' => 'Catatan diperbarui.',
                'record' => $this->service->presentNote($updated),
                'notes' => $this->service->listNotes($updated->scope, $updated->reference_id),
            ]);
        }, ['note_id' => $note->id]);
    }

    public function destroyNote(DeletePgoRecordRequest $request, SchedulePgoNote $note): Response
    {
        return $this->guard($request, 'note.delete', function () use ($note): Response {
            $this->service->deleteNote($note);

            return response()->noContent();
        }, ['note_id' => $note->id]);
    }

    /**
     * @param  array{path: string, filename: string, mime: string}  $resolved
     */
    private function streamPrivateFile(Request $request, array $resolved): Response
    {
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

    private function guard(Request $request, string $action, Closure $callback, array $context = []): Response
    {
        try {
            return $callback();
        } catch (ValidationException|AuthorizationException|HttpExceptionInterface $exception) {
            throw $exception;
        } catch (UniqueConstraintViolationException $exception) {
            Log::channel(self::LOG_CHANNEL)->warning('Rencana kerja PGO & TS: konflik duplikasi data', $this->logContext($request, $action, $context));

            return response()->json([
                'message' => 'Data dengan kombinasi yang sama sudah terdaftar.',
            ], Response::HTTP_CONFLICT);
        } catch (Throwable $exception) {
            Log::channel(self::LOG_CHANNEL)->error('Rencana kerja PGO & TS: permintaan gagal diproses', $this->logContext($request, $action, $context + [
                'exception' => $exception::class,
                'error' => $exception->getMessage(),
                'location' => $exception->getFile().':'.$exception->getLine(),
            ]));

            return response()->json([
                'message' => 'Terjadi kesalahan pada server. Perubahan tidak disimpan, silakan coba lagi.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function logContext(Request $request, string $action, array $context): array
    {
        return [
            'action' => $action,
            'user_id' => $request->user()?->id,
            'route' => $request->route()?->getName(),
            'method' => $request->method(),
            'ip' => $request->ip(),
        ] + $context;
    }
}
