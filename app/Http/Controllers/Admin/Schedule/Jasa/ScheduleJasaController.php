<?php

namespace App\Http\Controllers\Admin\Schedule\Jasa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Schedule\Jasa\DeleteJasaRecordRequest;
use App\Http\Requests\Admin\Schedule\Jasa\SaveJasaBudgetRequest;
use App\Http\Requests\Admin\Schedule\Jasa\SaveJasaNoteRequest;
use App\Http\Requests\Admin\Schedule\Jasa\SaveJasaRequest;
use App\Models\ScheduleJasaBudget;
use App\Models\ScheduleJasaNote;
use App\Models\ScheduleJasaRequest;
use App\Services\ScheduleJasaService;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Endpoint JSON Rencana Kerja Jasa.
 *
 * Status HTTP:
 * 200 berhasil · 201 dibuat · 204 dihapus · 401 belum login · 403 tanpa hak akses/ubah
 * 404 data tidak ditemukan · 409 duplikasi data · 419 sesi CSRF habis
 * 422 validasi · 429 terlalu banyak permintaan · 500 kesalahan server (dicatat di log).
 */
class ScheduleJasaController extends Controller
{
    private const LOG_CHANNEL = 'schedule_jasa';

    public function __construct(private readonly ScheduleJasaService $service) {}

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

    public function storeRequest(SaveJasaRequest $request): JsonResponse
    {
        return $this->guard($request, 'request.create', function () use ($request): JsonResponse {
            $record = $this->service->createRequest($request->user(), $request->validated());

            return response()->json([
                'message' => $record->is_draft ? 'Draf ajuan jasa tersimpan.' : 'Ajuan jasa tersimpan.',
                'record' => $this->service->presentRequest($record),
                'data' => $this->service->state($request->user(), $record->year, $request->input('filter_plant')),
            ], Response::HTTP_CREATED);
        });
    }

    public function updateRequest(SaveJasaRequest $request, ScheduleJasaRequest $jasaRequest): JsonResponse
    {
        return $this->guard($request, 'request.update', function () use ($request, $jasaRequest): JsonResponse {
            $updated = $this->service->updateRequest($request->user(), $jasaRequest, $request->validated());

            return response()->json([
                'message' => $updated->is_draft ? 'Draf ajuan jasa diperbarui.' : 'Ajuan jasa diperbarui.',
                'record' => $this->service->presentRequest($updated),
                'data' => $this->service->state($request->user(), $updated->year, $request->input('filter_plant')),
            ]);
        }, ['request_id' => $jasaRequest->id]);
    }

    public function destroyRequest(DeleteJasaRecordRequest $request, ScheduleJasaRequest $jasaRequest): Response
    {
        return $this->guard($request, 'request.delete', function () use ($jasaRequest): Response {
            $this->service->deleteRequest($jasaRequest);

            return response()->noContent();
        }, ['request_id' => $jasaRequest->id]);
    }

    public function storeBudget(SaveJasaBudgetRequest $request): JsonResponse
    {
        return $this->guard($request, 'budget.create', function () use ($request): JsonResponse {
            $budget = $this->service->createBudget($request->user(), $request->validated());

            return response()->json([
                'message' => 'Rencana anggaran jasa tersimpan.',
                'record' => $this->service->presentBudget($budget),
                'data' => $this->service->state($request->user(), $budget->year, $request->input('filter_plant')),
            ], Response::HTTP_CREATED);
        });
    }

    public function updateBudget(SaveJasaBudgetRequest $request, ScheduleJasaBudget $budget): JsonResponse
    {
        return $this->guard($request, 'budget.update', function () use ($request, $budget): JsonResponse {
            $updated = $this->service->updateBudget($request->user(), $budget, $request->validated());

            return response()->json([
                'message' => 'Rencana anggaran jasa diperbarui.',
                'record' => $this->service->presentBudget($updated),
                'data' => $this->service->state($request->user(), $updated->year, $request->input('filter_plant')),
            ]);
        }, ['budget_id' => $budget->id]);
    }

    public function destroyBudget(DeleteJasaRecordRequest $request, ScheduleJasaBudget $budget): Response
    {
        return $this->guard($request, 'budget.delete', function () use ($budget): Response {
            $this->service->deleteBudget($budget);

            return response()->noContent();
        }, ['budget_id' => $budget->id]);
    }

    public function indexNotes(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'scope' => ['required', 'string', Rule::in(ScheduleJasaNote::SCOPES)],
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

    public function storeNote(SaveJasaNoteRequest $request): JsonResponse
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

    public function updateNote(SaveJasaNoteRequest $request, ScheduleJasaNote $note): JsonResponse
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

    public function destroyNote(DeleteJasaRecordRequest $request, ScheduleJasaNote $note): Response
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
            Log::channel(self::LOG_CHANNEL)->warning('Rencana kerja jasa: konflik duplikasi data', $this->logContext($request, $action, $context));

            return response()->json([
                'message' => 'Data dengan kombinasi yang sama sudah terdaftar.',
            ], Response::HTTP_CONFLICT);
        } catch (Throwable $exception) {
            Log::channel(self::LOG_CHANNEL)->error('Rencana kerja jasa: permintaan gagal diproses', $this->logContext($request, $action, $context + [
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
