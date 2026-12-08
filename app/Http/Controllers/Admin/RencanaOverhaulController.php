<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\OverhaulPlanningException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeleteOverhaulPlanningRecordRequest;
use App\Http\Requests\Admin\OverhaulNoteRequest;
use App\Http\Requests\Admin\OverhaulWorkProgramRequest;
use App\Http\Requests\Admin\SaveOverhaulSchedulesRequest;
use App\Models\OverhaulNote;
use App\Models\OverhaulWorkProgram;
use App\Services\OverhaulNotesExcelExporter;
use App\Services\OverhaulPlanningService;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Endpoint JSON Rencana Overhaul & Pengadaan.
 *
 * Status HTTP:
 * 200 berhasil · 201 dibuat · 204 dihapus · 401 belum login · 403 tanpa hak ubah/menu
 * 404 data tidak ada · 409 data basi / revisi terkunci · 419 sesi CSRF habis
 * 422 validasi · 429 terlalu banyak permintaan · 500 kesalahan server (dicatat di log).
 */
class RencanaOverhaulController extends Controller
{
    private const LOG_CHANNEL = 'overhaul_planning';

    public function __construct(private readonly OverhaulPlanningService $planning) {}

    public function data(Request $request): JsonResponse
    {
        return $this->guard($request, 'data.read', fn () => response()->json([
            'data' => $this->planning->state($request->user()),
        ]));
    }

    public function saveSchedules(SaveOverhaulSchedulesRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $context = [
            'kind' => $validated['kind'],
            'mode' => $validated['mode'],
            'years' => array_values(array_map(fn (array $change) => (int) $change['year'], $validated['changes'])),
        ];

        return $this->guard($request, 'schedule.save', function () use ($request, $validated) {
            $this->planning->saveSchedules(
                $request->user(),
                $validated['kind'],
                $validated['mode'],
                $validated['changes'],
                $request->auditMeta()
            );

            return response()->json([
                'message' => $validated['mode'] === OverhaulPlanningService::MODE_PLAN
                    ? 'Jadwal rencana tersimpan.'
                    : 'Realisasi jadwal tersimpan.',
                'data' => $this->planning->state($request->user()),
            ]);
        }, $context);
    }

    public function storeNote(OverhaulNoteRequest $request): JsonResponse
    {
        return $this->guard($request, 'note.create', function () use ($request) {
            $note = $this->planning->createNote($request->user(), $request->validated(), $request->auditMeta());

            return response()->json([
                'message' => 'Catatan tersimpan.',
                'record' => $this->planning->presentNote($note),
                'data' => $this->planning->state($request->user()),
            ], Response::HTTP_CREATED);
        });
    }

    public function updateNote(OverhaulNoteRequest $request, OverhaulNote $note): JsonResponse
    {
        return $this->guard($request, 'note.update', function () use ($request, $note) {
            $note = $this->planning->updateNote($request->user(), $note, $request->validated(), $request->auditMeta());

            return response()->json([
                'message' => 'Catatan diperbarui.',
                'record' => $this->planning->presentNote($note),
                'data' => $this->planning->state($request->user()),
            ]);
        }, ['note_id' => $note->id]);
    }

    public function destroyNote(DeleteOverhaulPlanningRecordRequest $request, OverhaulNote $note): Response
    {
        return $this->guard($request, 'note.delete', function () use ($request, $note) {
            $this->planning->deleteNote($request->user(), $note, $request->auditMeta());

            return response()->noContent();
        }, ['note_id' => $note->id]);
    }

    /**
     * Unduh Excel catatan satu tab (hanya baca: cukup akses menu).
     */
    public function exportNotes(Request $request, OverhaulNotesExcelExporter $exporter): Response
    {
        $validated = $request->validate([
            'context' => ['required', 'string', Rule::in(OverhaulNote::CONTEXTS)],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        return $this->guard($request, 'note.export', function () use ($request, $validated, $exporter) {
            $spreadsheet = $exporter->build($validated['context'], $validated['search'] ?? null, $request->user()?->name);

            return response()->streamDownload(
                fn () => $exporter->save($spreadsheet, 'php://output'),
                $exporter->filename($validated['context']),
                [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'Cache-Control' => 'no-store, private',
                ]
            );
        }, ['context' => $validated['context']]);
    }

    public function storeProgram(OverhaulWorkProgramRequest $request): JsonResponse
    {
        return $this->guard($request, 'program.create', function () use ($request) {
            $programs = $this->planning->createPrograms($request->user(), $request->validated(), $request->auditMeta());

            return response()->json([
                'message' => count($programs) > 1 ? count($programs).' program kerja tersimpan.' : 'Program kerja tersimpan.',
                'records' => array_map(fn (OverhaulWorkProgram $program) => $this->planning->presentProgram($program), $programs),
                'data' => $this->planning->state($request->user()),
            ], Response::HTTP_CREATED);
        });
    }

    public function updateProgram(OverhaulWorkProgramRequest $request, OverhaulWorkProgram $program): JsonResponse
    {
        return $this->guard($request, 'program.update', function () use ($request, $program) {
            $program = $this->planning->updateProgram($request->user(), $program, $request->validated(), $request->auditMeta());

            return response()->json([
                'message' => 'Program kerja diperbarui.',
                'record' => $this->planning->presentProgram($program),
                'data' => $this->planning->state($request->user()),
            ]);
        }, ['program_id' => $program->id]);
    }

    public function confirmProgram(DeleteOverhaulPlanningRecordRequest $request, OverhaulWorkProgram $program): JsonResponse
    {
        return $this->guard($request, 'program.confirm', function () use ($request, $program) {
            $program = $this->planning->confirmProgram($request->user(), $program, $request->auditMeta());

            return response()->json([
                'message' => 'Program kerja dikonfirmasi.',
                'record' => $this->planning->presentProgram($program),
                'data' => $this->planning->state($request->user()),
            ]);
        }, ['program_id' => $program->id]);
    }

    public function destroyProgram(DeleteOverhaulPlanningRecordRequest $request, OverhaulWorkProgram $program): Response
    {
        return $this->guard($request, 'program.delete', function () use ($request, $program) {
            $this->planning->deleteProgram($request->user(), $program, $request->auditMeta());

            return response()->noContent();
        }, ['program_id' => $program->id]);
    }

    /**
     * Menjalankan aksi dengan penanganan error terpusat:
     * - error validasi/otorisasi/HTTP diteruskan ke handler Laravel (422/403/404/...),
     * - konflik bisnis dicatat sebagai warning dan dikembalikan 409,
     * - error tak terduga dicatat lengkap di log lalu dibalas 500 tanpa membocorkan detail.
     */
    private function guard(Request $request, string $action, Closure $callback, array $context = []): Response
    {
        try {
            return $callback();
        } catch (ValidationException|AuthorizationException|HttpExceptionInterface $exception) {
            throw $exception;
        } catch (OverhaulPlanningException $exception) {
            Log::channel(self::LOG_CHANNEL)->warning('Rencana overhaul: '.$exception->reason(), $this->logContext($request, $action, $context + [
                'status' => $exception->status(),
                'detail' => $exception->getMessage(),
            ]));

            return $exception->render($request);
        } catch (Throwable $exception) {
            Log::channel(self::LOG_CHANNEL)->error('Rencana overhaul: permintaan gagal diproses', $this->logContext($request, $action, $context + [
                'exception' => $exception::class,
                'error' => $exception->getMessage(),
                'location' => $exception->getFile().':'.$exception->getLine(),
            ]));

            return response()->json([
                'message' => 'Terjadi kesalahan pada server. Perubahan tidak disimpan, silakan coba lagi.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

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
