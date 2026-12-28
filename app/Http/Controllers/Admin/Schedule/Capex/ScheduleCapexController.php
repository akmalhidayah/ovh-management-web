<?php

namespace App\Http\Controllers\Admin\Schedule\Capex;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Schedule\Capex\DeleteCapexRecordRequest;
use App\Http\Requests\Admin\Schedule\Capex\SaveCapexBudgetRequest;
use App\Http\Requests\Admin\Schedule\Capex\SaveCapexNoteRequest;
use App\Http\Requests\Admin\Schedule\Capex\SaveCapexRequest;
use App\Models\ScheduleCapexBudget;
use App\Models\ScheduleCapexNote;
use App\Models\ScheduleCapexRequest;
use App\Services\ScheduleCapexService;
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
 * Endpoint JSON & file aman untuk Rencana Kerja Capex.
 *
 * Status HTTP:
 * 200 berhasil · 201 dibuat · 204 dihapus · 401 belum login · 403 tanpa hak akses/ubah
 * 404 data tidak ditemukan · 409 duplikasi data · 419 sesi CSRF habis
 * 422 validasi · 429 terlalu banyak permintaan · 500 kesalahan server (dicatat di log).
 */
class ScheduleCapexController extends Controller
{
    private const LOG_CHANNEL = 'schedule_capex';

    public function __construct(private readonly ScheduleCapexService $service) {}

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

    public function storeRequest(SaveCapexRequest $request): JsonResponse
    {
        return $this->guard($request, 'request.create', function () use ($request): JsonResponse {
            $created = $this->service->createRequests(
                $request->user(),
                $request->validated(),
                $request->file('drawing'),
            );

            $primary = $created->first();
            $count = $created->count();
            $message = $primary->is_draft
                ? ($count > 1 ? "{$count} draf ajuan capex tersimpan." : 'Draf ajuan capex tersimpan.')
                : ($count > 1 ? "{$count} ajuan capex tersimpan." : 'Ajuan capex tersimpan.');

            return response()->json([
                'message' => $message,
                'record' => $this->service->presentRequest($primary),
                'records' => $created->map(fn (ScheduleCapexRequest $item) => $this->service->presentRequest($item))->values()->all(),
                'data' => $this->service->state($request->user(), $primary->year, $request->input('filter_plant')),
            ], Response::HTTP_CREATED);
        });
    }

    public function updateRequest(SaveCapexRequest $request, ScheduleCapexRequest $capexRequest): JsonResponse
    {
        return $this->guard($request, 'request.update', function () use ($request, $capexRequest): JsonResponse {
            $results = $this->service->updateRequest(
                $request->user(),
                $capexRequest,
                $request->validated(),
                $request->file('drawing'),
            );

            $primary = $results->first();
            $extraCount = $results->count() - 1;
            $message = $primary->is_draft
                ? 'Draf ajuan capex diperbarui.'
                : ($extraCount > 0 ? "Ajuan capex diperbarui dan {$extraCount} item tambahan disimpan." : 'Ajuan capex diperbarui.');

            return response()->json([
                'message' => $message,
                'record' => $this->service->presentRequest($primary),
                'records' => $results->map(fn (ScheduleCapexRequest $item) => $this->service->presentRequest($item))->values()->all(),
                'data' => $this->service->state($request->user(), $primary->year, $request->input('filter_plant')),
            ]);
        }, ['request_id' => $capexRequest->id]);
    }

    public function destroyRequest(DeleteCapexRecordRequest $request, ScheduleCapexRequest $capexRequest): Response
    {
        return $this->guard($request, 'request.delete', function () use ($capexRequest): Response {
            $this->service->deleteRequest($capexRequest);

            return response()->noContent();
        }, ['request_id' => $capexRequest->id]);
    }

    public function downloadDrawing(Request $request, ScheduleCapexRequest $capexRequest): Response
    {
        return $this->guard($request, 'request.drawing', function () use ($request, $capexRequest): Response {
            $resolved = $this->service->resolveDrawing($capexRequest);
            $disk = Storage::disk(ScheduleCapexService::DRAWING_DISK);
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
        }, ['request_id' => $capexRequest->id]);
    }

    public function storeBudget(SaveCapexBudgetRequest $request): JsonResponse
    {
        return $this->guard($request, 'budget.create', function () use ($request): JsonResponse {
            $budget = $this->service->createBudget($request->user(), $request->validated());

            return response()->json([
                'message' => 'Rencana anggaran capex tersimpan.',
                'record' => $this->service->presentBudget($budget),
                'data' => $this->service->state($request->user(), $budget->year, $request->input('filter_plant')),
            ], Response::HTTP_CREATED);
        });
    }

    public function updateBudget(SaveCapexBudgetRequest $request, ScheduleCapexBudget $budget): JsonResponse
    {
        return $this->guard($request, 'budget.update', function () use ($request, $budget): JsonResponse {
            $updated = $this->service->updateBudget($request->user(), $budget, $request->validated());

            return response()->json([
                'message' => 'Rencana anggaran capex diperbarui.',
                'record' => $this->service->presentBudget($updated),
                'data' => $this->service->state($request->user(), $updated->year, $request->input('filter_plant')),
            ]);
        }, ['budget_id' => $budget->id]);
    }

    public function destroyBudget(DeleteCapexRecordRequest $request, ScheduleCapexBudget $budget): Response
    {
        return $this->guard($request, 'budget.delete', function () use ($budget): Response {
            $this->service->deleteBudget($budget);

            return response()->noContent();
        }, ['budget_id' => $budget->id]);
    }

    public function indexNotes(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'scope' => ['required', 'string', Rule::in(ScheduleCapexNote::SCOPES)],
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

    public function storeNote(SaveCapexNoteRequest $request): JsonResponse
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

    public function updateNote(SaveCapexNoteRequest $request, ScheduleCapexNote $note): JsonResponse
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

    public function destroyNote(DeleteCapexRecordRequest $request, ScheduleCapexNote $note): Response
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
            Log::channel(self::LOG_CHANNEL)->warning('Rencana kerja capex: konflik duplikasi data', $this->logContext($request, $action, $context));

            return response()->json([
                'message' => 'Data dengan kombinasi yang sama sudah terdaftar.',
            ], Response::HTTP_CONFLICT);
        } catch (Throwable $exception) {
            Log::channel(self::LOG_CHANNEL)->error('Rencana kerja capex: permintaan gagal diproses', $this->logContext($request, $action, $context + [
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
