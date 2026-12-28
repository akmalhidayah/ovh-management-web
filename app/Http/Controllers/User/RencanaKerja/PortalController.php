<?php

namespace App\Http\Controllers\User\RencanaKerja;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\RencanaKerja\SaveUserScheduleRequest;
use App\Models\ScheduleSubmissionPeriod;
use App\Services\UserSchedulePortalService;
use App\Support\UserRoleUiData;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class PortalController extends Controller
{
    private const LOG_CHANNEL = 'schedule_user_portal';

    public function __construct(private readonly UserSchedulePortalService $service) {}

    public function dashboard(Request $request): View
    {
        return $this->renderPortal($request, 'dashboard');
    }

    public function submissions(Request $request): View
    {
        return $this->renderPortal($request, 'submissions');
    }

    public function data(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'plant' => ['nullable', 'string', 'max:100'],
            'module' => ['nullable', 'string', Rule::in(ScheduleSubmissionPeriod::MODULES)],
        ]);

        return $this->guard($request, 'portal.data', function () use ($request, $validated): JsonResponse {
            return response()->json([
                'data' => $this->service->state(
                    $request->user(),
                    isset($validated['year']) ? (int) $validated['year'] : null,
                    $validated['plant'] ?? null,
                    $validated['module'] ?? null,
                ),
            ]);
        });
    }

    public function store(SaveUserScheduleRequest $request, string $module): JsonResponse
    {
        return $this->guard($request, 'portal.store', function () use ($request, $module): JsonResponse {
            $record = $this->service->createUserRequest(
                $request->user(),
                $module,
                $request->validated(),
                $request->file('drawing'),
                $request->file('location_photo'),
            );

            $filterYear = $request->filled('filter_year') ? (int) $request->input('filter_year') : (int) $record['year'];
            $filterPlant = $request->input('filter_plant');

            return response()->json([
                'message' => $record['is_draft']
                    ? 'Draf ajuan Rencana Kerja berhasil disimpan.'
                    : 'Ajuan Rencana Kerja berhasil dikirim dan menunggu evaluasi Tim Overhaul.',
                'record' => $record,
                'data' => $this->service->state(
                    $request->user(),
                    $filterYear,
                    is_string($filterPlant) ? $filterPlant : null,
                    $module,
                ),
            ], Response::HTTP_CREATED);
        });
    }

    public function update(SaveUserScheduleRequest $request, string $module, int $id): JsonResponse
    {
        return $this->guard($request, 'portal.update', function () use ($request, $module, $id): JsonResponse {
            $record = $this->service->updateUserRequest(
                $request->user(),
                $module,
                $id,
                $request->validated(),
                $request->file('drawing'),
                $request->file('location_photo'),
            );

            $filterYear = $request->filled('filter_year') ? (int) $request->input('filter_year') : (int) $record['year'];
            $filterPlant = $request->input('filter_plant');

            return response()->json([
                'message' => $record['is_draft']
                    ? 'Draf ajuan berhasil diperbarui.'
                    : 'Ajuan Rencana Kerja berhasil diperbarui.',
                'record' => $record,
                'data' => $this->service->state(
                    $request->user(),
                    $filterYear,
                    is_string($filterPlant) ? $filterPlant : null,
                    $module,
                ),
            ]);
        });
    }

    public function destroy(Request $request, string $module, int $id): JsonResponse
    {
        return $this->guard($request, 'portal.destroy', function () use ($request, $module, $id): JsonResponse {
            $year = $this->service->deleteUserRequest($request->user(), $module, $id);
            $filterYear = $request->filled('filter_year') ? (int) $request->input('filter_year') : $year;
            $filterPlant = $request->input('filter_plant');

            return response()->json([
                'message' => 'Ajuan Rencana Kerja berhasil dihapus.',
                'data' => $this->service->state(
                    $request->user(),
                    $filterYear,
                    is_string($filterPlant) ? $filterPlant : null,
                    $module,
                ),
            ]);
        });
    }

    public function attachment(Request $request, string $module, int $id, string $type): Response
    {
        try {
            $resolved = $this->service->resolveUserAttachment($request->user(), $module, $id, $type);
            $disk = Storage::disk($resolved['disk']);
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
        } catch (AuthorizationException $exception) {
            abort(Response::HTTP_FORBIDDEN, $exception->getMessage());
        } catch (HttpExceptionInterface $exception) {
            abort($exception->getStatusCode(), $exception->getMessage());
        } catch (Throwable $exception) {
            Log::channel(self::LOG_CHANNEL)->error('Gagal menyajikan lampiran portal rencana kerja user', [
                'user_id' => $request->user()?->id,
                'module' => $module,
                'record_id' => $id,
                'type' => $type,
                'error' => $exception->getMessage(),
            ]);

            abort(Response::HTTP_INTERNAL_SERVER_ERROR, 'Gagal mengambil lampiran ajuan.');
        }
    }

    private function renderPortal(Request $request, string $viewMode): View
    {
        $year = $request->filled('year') ? (int) $request->query('year') : null;
        $plant = is_string($request->query('plant')) ? $request->query('plant') : null;
        $module = is_string($request->query('module')) ? $request->query('module') : null;

        return view('user.rencana-kerja.dashboard', [
            'roleUi' => UserRoleUiData::layout('rencana_kerja'),
            'viewMode' => $viewMode,
            'portalData' => $this->service->state($request->user(), $year, $plant, $module),
        ]);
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
            Log::channel(self::LOG_CHANNEL)->error('Kesalahan tak terduga pada portal rencana kerja user', [
                'action' => $action,
                'user_id' => $request->user()?->id,
                'ip' => $request->ip(),
                'error' => $exception->getMessage(),
                'exception' => $exception::class,
            ]);

            return response()->json([
                'message' => 'Terjadi kesalahan saat memproses ajuan Rencana Kerja. Silakan coba lagi.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
