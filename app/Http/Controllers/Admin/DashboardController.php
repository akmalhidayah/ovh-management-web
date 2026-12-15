<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MasterDataRecord;
use App\Services\OverhaulPlanningService;
use App\Support\AdminDashboardPageData;
use App\Support\AdminInspectionSubmissionPageData;
use App\Support\Schedule\Barang\AjuanForm;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function dashboard(Request $request): View
    {
        return view('admin.dashboard', AdminDashboardPageData::make($request));
    }

    public function overview(): View
    {
        return view('admin.overview');
    }

    public function procurementBarang(): View
    {
        return $this->procurementView('barang');
    }

    public function procurementJasa(): View
    {
        return $this->procurementView('jasa');
    }

    public function procurementCapex(): View
    {
        return $this->procurementView('capex');
    }

    public function procurementActionLog(): View
    {
        return $this->procurementView('action-log');
    }

    public function procurementMinutesOfMeeting(): View
    {
        return $this->procurementView('minutes-of-meeting');
    }

    public function kalenderOverhaul(Request $request, OverhaulPlanningService $planning): View
    {
        return view('admin.kalender-overhaul', ['planningState' => $planning->state($request->user())]);
    }

    public function schedule(Request $request): View
    {
        $locale = $request->session()->get(AjuanForm::LOCALE_SESSION_KEY);

        return view('admin.schedule', [
            'barangFormLocale' => in_array($locale, AjuanForm::LOCALES, true) ? $locale : AjuanForm::DEFAULT_LOCALE,
        ]);
    }

    public function commissioning(Request $request): View
    {
        $request->merge(['type' => 'commissioning']);

        return view('admin.qc.index', AdminInspectionSubmissionPageData::make($request, 'commissioning'));
    }

    public function qc(Request $request): View
    {
        $request->merge(['type' => 'qc']);

        return view('admin.qc.index', AdminInspectionSubmissionPageData::make($request, 'qc'));
    }

    public function equipment(): View
    {
        return view('admin.equipment');
    }

    public function mom(): View
    {
        return view('admin.mom');
    }

    public function dokumen(): View
    {
        return view('admin.dokumen');
    }

    private function procurementView(string $section): View
    {
        return view('admin.procurement', [
            'section' => $section,
            'plantOptions' => MasterDataRecord::query()
                ->whereIn('document_category', [
                    MasterDataRecord::CATEGORY_QC,
                    MasterDataRecord::CATEGORY_COMMISSIONING,
                ])
                ->whereNotNull('plant')
                ->where('plant', '<>', '')
                ->distinct()
                ->orderBy('plant')
                ->pluck('plant'),
            'yearOptions' => MasterDataRecord::query()
                ->whereIn('document_category', [
                    MasterDataRecord::CATEGORY_QC,
                    MasterDataRecord::CATEGORY_COMMISSIONING,
                ])
                ->whereNotNull('year')
                ->where('year', '<>', '')
                ->distinct()
                ->orderByDesc('year')
                ->pluck('year')
                ->prepend((string) now()->year)
                ->unique()
                ->values(),
            'currentYear' => (string) now()->year,
        ]);
    }
}
