<?php

namespace App\Http\Controllers\Admin\Schedule\Barang;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Schedule\Barang\DeleteBarangRecordRequest;
use App\Http\Requests\Admin\Schedule\Barang\SaveBarangBudgetRequest;
use App\Http\Requests\Admin\Schedule\Barang\SaveBarangNoteRequest;
use App\Http\Requests\Admin\Schedule\Barang\SaveBarangRequest;
use App\Models\ScheduleBarangBudget;
use App\Models\ScheduleBarangNote;
use App\Models\ScheduleBarangRequest;
use App\Services\ScheduleBarangService;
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
 * Endpoint JSON & file Rencana Kerja Barang.
 *
 * Status HTTP:
 * 200 berhasil · 201 dibuat · 204 dihapus · 401 belum login · 403 tanpa hak akses/ubah
 * 404 data tidak ditemukan · 409 duplikasi data · 419 sesi CSRF habis
 * 422 validasi · 429 terlalu banyak permintaan · 500 kesalahan server (dicatat di log).
 */
class ScheduleBarangController extends Controller
{
    private const LOG_CHANNEL = 'schedule_barang';

    public function __construct(private readonly ScheduleBarangService $service) {}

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

    public function storeRequest(SaveBarangRequest $request): JsonResponse
    {
        return $this->guard($request, 'request.create', function () use ($request): JsonResponse {
            $validated = $request->validated();
            $record = $this->service->createRequest($request->user(), $validated, $request->file('drawing'));

            return response()->json([
                'message' => $record->is_draft ? 'Draf ajuan barang tersimpan.' : 'Ajuan barang tersimpan.',
                'record' => $this->service->presentRequest($record),
                'data' => $this->service->state($request->user(), $record->year, $request->input('filter_plant')),
            ], Response::HTTP_CREATED);
        });
    }

    public function updateRequest(SaveBarangRequest $request, ScheduleBarangRequest $barangRequest): JsonResponse
    {
        return $this->guard($request, 'request.update', function () use ($request, $barangRequest): JsonResponse {
            $validated = $request->validated();
            $updated = $this->service->updateRequest($request->user(), $barangRequest, $validated, $request->file('drawing'));

            return response()->json([
                'message' => $updated->is_draft ? 'Draf ajuan barang diperbarui.' : 'Ajuan barang diperbarui.',
                'record' => $this->service->presentRequest($updated),
                'data' => $this->service->state($request->user(), $updated->year, $request->input('filter_plant')),
            ]);
        }, ['request_id' => $barangRequest->id]);
    }

    public function destroyRequest(DeleteBarangRecordRequest $request, ScheduleBarangRequest $barangRequest): Response
    {
        return $this->guard($request, 'request.delete', function () use ($barangRequest): Response {
            $this->service->deleteRequest($barangRequest);

            return response()->noContent();
        }, ['request_id' => $barangRequest->id]);
    }

    public function downloadDrawing(Request $request, ScheduleBarangRequest $barangRequest): Response
    {
        return $this->guard($request, 'request.drawing', function () use ($request, $barangRequest): Response {
            $resolved = $this->service->resolveDrawing($barangRequest);
            $disk = Storage::disk(ScheduleBarangService::DRAWING_DISK);
            $inline = $request->boolean('inline') && in_array($resolved['mime'], [
                'image/jpeg',
                'image/png',
                'image/webp',
                'application/pdf',
            ], true);

            $headers = [
                'Content-Type' => $resolved['mime'],
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'no-store, private',
            ];

            if ($inline) {
                return $disk->response($resolved['path'], $resolved['filename'], $headers, 'inline');
            }

            return $disk->download($resolved['path'], $resolved['filename'], $headers);
        }, ['request_id' => $barangRequest->id]);
    }

    public function storeBudget(SaveBarangBudgetRequest $request): JsonResponse
    {
        return $this->guard($request, 'budget.create', function () use ($request): JsonResponse {
            $budget = $this->service->createBudget($request->user(), $request->validated());

            return response()->json([
                'message' => 'Rencana anggaran tersimpan.',
                'record' => $this->service->presentBudget($budget),
                'data' => $this->service->state($request->user(), $budget->year, $request->input('filter_plant')),
            ], Response::HTTP_CREATED);
        });
    }

    public function updateBudget(SaveBarangBudgetRequest $request, ScheduleBarangBudget $budget): JsonResponse
    {
        return $this->guard($request, 'budget.update', function () use ($request, $budget): JsonResponse {
            $updated = $this->service->updateBudget($request->user(), $budget, $request->validated());

            return response()->json([
                'message' => 'Rencana anggaran diperbarui.',
                'record' => $this->service->presentBudget($updated),
                'data' => $this->service->state($request->user(), $updated->year, $request->input('filter_plant')),
            ]);
        }, ['budget_id' => $budget->id]);
    }

    public function destroyBudget(DeleteBarangRecordRequest $request, ScheduleBarangBudget $budget): Response
    {
        return $this->guard($request, 'budget.delete', function () use ($budget): Response {
            $this->service->deleteBudget($budget);

            return response()->noContent();
        }, ['budget_id' => $budget->id]);
    }

    public function indexNotes(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'scope' => ['required', 'string', Rule::in(ScheduleBarangNote::SCOPES)],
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

    public function storeNote(SaveBarangNoteRequest $request): JsonResponse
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

    public function updateNote(SaveBarangNoteRequest $request, ScheduleBarangNote $note): JsonResponse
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

    public function destroyNote(DeleteBarangRecordRequest $request, ScheduleBarangNote $note): Response
    {
        return $this->guard($request, 'note.delete', function () use ($note): Response {
            $this->service->deleteNote($note);

            return response()->noContent();
        }, ['note_id' => $note->id]);
    }

    private function guard(Request $request, string $action, Closure $callback, array $context = []): Response
    {
        try {
            return $callback();
        } catch (ValidationException|AuthorizationException|HttpExceptionInterface $exception) {
            throw $exception;
        } catch (UniqueConstraintViolationException $exception) {
            Log::channel(self::LOG_CHANNEL)->warning('Rencana kerja barang: konflik duplikasi data', $this->logContext($request, $action, $context));

            return response()->json([
                'message' => 'Data dengan kombinasi yang sama sudah terdaftar.',
            ], Response::HTTP_CONFLICT);
        } catch (Throwable $exception) {
            Log::channel(self::LOG_CHANNEL)->error('Rencana kerja barang: permintaan gagal diproses', $this->logContext($request, $action, $context + [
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
