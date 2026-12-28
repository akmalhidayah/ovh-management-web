<?php

namespace App\Http\Controllers\Admin\Schedule;

use App\Http\Controllers\Controller;
use App\Models\ScheduleSubmissionPeriod;
use App\Services\ScheduleSubmissionPeriodService;
use App\Support\Schedule\Barang\Access;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ScheduleSubmissionPeriodController extends Controller
{
    public function __construct(private readonly ScheduleSubmissionPeriodService $service) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless(Access::canManage($request->user()), Response::HTTP_FORBIDDEN, 'Anda tidak memiliki hak akses mengelola periode pengajuan.');

        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100'],
        ]);

        $year = isset($validated['year']) ? (int) $validated['year'] : (int) now()->year;

        return response()->json([
            'year' => $year,
            'periods' => array_values($this->service->statusMatrix($year)),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        abort_unless(Access::canManage($request->user()), Response::HTTP_FORBIDDEN, 'Anda tidak memiliki hak akses mengelola periode pengajuan.');

        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'periods' => ['required', 'array', 'min:1'],
            'periods.*.module' => ['required', 'string', Rule::in(ScheduleSubmissionPeriod::MODULES)],
            'periods.*.is_open' => ['required', 'boolean'],
            'periods.*.opens_at' => ['nullable', 'date'],
            'periods.*.closes_at' => ['nullable', 'date'],
            'periods.*.announcement' => ['nullable', 'string', 'max:500'],
        ], [
            'year.required' => 'Tahun periode wajib dipilih.',
            'periods.required' => 'Daftar konfigurasi periode wajib dikirim.',
            'periods.*.module.in' => 'Kategori modul Rencana Kerja tidak valid.',
            'periods.*.announcement.max' => 'Pengumuman maksimal 500 karakter.',
        ]);

        foreach ($validated['periods'] as $idx => $item) {
            if (! empty($item['opens_at']) && ! empty($item['closes_at']) && strtotime((string) $item['closes_at']) < strtotime((string) $item['opens_at'])) {
                throw ValidationException::withMessages([
                    "periods.{$idx}.closes_at" => 'Waktu penutupan tidak boleh lebih awal dari waktu pembukaan.',
                ]);
            }
        }

        try {
            $year = (int) $validated['year'];
            $matrix = $this->service->savePeriods($request->user(), $year, $validated['periods']);

            return response()->json([
                'message' => "Pengaturan periode pengajuan Rencana Kerja tahun {$year} berhasil disimpan.",
                'year' => $year,
                'periods' => array_values($matrix),
            ]);
        } catch (HttpExceptionInterface $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Gagal memperbarui periode pengajuan rencana kerja', [
                'actor_id' => $request->user()?->id,
                'error' => $exception->getMessage(),
                'exception' => $exception::class,
            ]);

            return response()->json([
                'message' => 'Gagal menyimpan pengaturan periode pengajuan.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
