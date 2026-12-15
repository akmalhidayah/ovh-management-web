@php
    $statusLabels = $statusLabels ?? [];
    $inspectionMetrics = $inspectionMetrics ?? ($qcMetrics ?? null);
    $filterOptions = $filterOptions ?? ['years' => collect(), 'plants' => collect(), 'areas' => collect(), 'approvalProgress' => collect()];
    $filters = $filters ?? ['type' => 'all', 'year' => (string) now()->year, 'plant' => 'all', 'area' => 'all', 'work_status' => 'all', 'approval_progress' => 'all', 'sort' => 'default', 'search' => ''];
    $filterRoute = $filters['type'] === 'commissioning' ? 'admin.commissioning' : 'admin.qc';
    $formatPercentage = fn ($value) => preg_replace('/,0$/', '', number_format((float) $value, 1, ',', '.'));
    $metricsLabel = $inspectionMetrics['label'] ?? ($filters['type'] === 'commissioning' ? 'Commissioning' : 'QC');
    $sectionTitle = $filters['type'] === 'commissioning' ? 'Commissioning' : 'Quality Control';
    $supportsRemarks = in_array(($filters['type'] ?? null), ['qc', 'commissioning'], true);
    $isAdminApproval = auth()->user()?->isAdminApproval();
    $canDeleteInspectionSubmission = ! $isAdminApproval;
    $canUpdateInspectionStatus = ! $isAdminApproval;
    $progressPillClass = fn ($value) => (float) $value >= 100 ? 'is-done' : ((float) $value > 0 ? 'is-partial' : 'is-zero');
@endphp

<div class="aqc">
    @include('admin.partials.qc-theme.head')

    {{-- Filter utama --}}
    <form method="GET" action="{{ route($filterRoute) }}" class="aqc-toolbar">
        <input type="hidden" name="search" value="{{ $filters['search'] }}">
        <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'default' }}">
        <input type="hidden" name="work_status" value="{{ $filters['work_status'] ?? 'all' }}">
        <input type="hidden" name="approval_progress" value="{{ $filters['approval_progress'] ?? 'all' }}">
        <div class="aqc-toolbar-fields">
            <label class="aqc-inline-field">
                <span>{{ __('Tahun') }}</span>
                <select class="aqc-select aqc-select--soft" name="year">
                    @foreach ($filterOptions['years'] as $year)
                        <option value="{{ $year }}" @selected($filters['year'] == $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </label>
            <label class="aqc-inline-field">
                <span>Plant</span>
                <select class="aqc-select aqc-select--soft" name="plant">
                    <option value="all">{{ __('Semua Plant') }}</option>
                    @foreach ($filterOptions['plants'] as $plant)
                        <option value="{{ $plant }}" @selected($filters['plant'] == $plant)>{{ $plant }}</option>
                    @endforeach
                </select>
            </label>
            <label class="aqc-inline-field">
                <span>Area</span>
                <select class="aqc-select aqc-select--soft" name="area">
                    <option value="all">{{ __('Semua Area') }}</option>
                    @foreach ($filterOptions['areas'] as $area)
                        <option value="{{ $area }}" @selected(($filters['area'] ?? 'all') == $area)>{{ $area }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="aqc-toolbar-side">
            <span class="aqc-updated">Data diperbarui {{ now()->format('d/m/Y, H.i') }}</span>
            <button class="aqc-btn aqc-btn--navy" type="submit">
                <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                <span>{{ __('Segarkan') }}</span>
            </button>
        </div>
    </form>

    <x-aqc-title :title="$sectionTitle" />

    @if ($inspectionMetrics)
        {{-- Kartu statistik --}}
        <div class="aqc-stats">
            <div class="aqc-stat">
                <span class="aqc-stat-icon" aria-hidden="true"><i class="bi bi-wrench"></i></span>
                <div class="min-w-0">
                    <div class="aqc-stat-title">{{ __('Peralatan') }}</div>
                    <div class="aqc-stat-value">
                        <strong data-count-value="{{ $inspectionMetrics['cards']['total'] }}" data-count-decimals="0">{{ number_format($inspectionMetrics['cards']['total'], 0, ',', '.') }}</strong>
                    </div>
                </div>
            </div>
            <div class="aqc-stat aqc-stat--teal">
                <span class="aqc-stat-icon" aria-hidden="true"><i class="bi bi-check2-circle"></i></span>
                <div class="min-w-0">
                    <div class="aqc-stat-title">{{ __('Peralatan Selesai') }}</div>
                    <div class="aqc-stat-value">
                        <strong data-count-value="{{ $inspectionMetrics['cards']['process'] }}" data-count-decimals="0">{{ number_format($inspectionMetrics['cards']['process'], 0, ',', '.') }}</strong>
                    </div>
                </div>
            </div>
            <div class="aqc-stat aqc-stat--blue">
                <span class="aqc-stat-icon" aria-hidden="true"><i class="bi bi-hourglass-split"></i></span>
                <div class="min-w-0">
                    <div class="aqc-stat-title">{{ __('Peralatan Berjalan') }}</div>
                    <div class="aqc-stat-value">
                        <strong data-count-value="{{ $inspectionMetrics['cards']['ongoing'] }}" data-count-decimals="0">{{ number_format($inspectionMetrics['cards']['ongoing'], 0, ',', '.') }}</strong>
                    </div>
                </div>
            </div>
            <div class="aqc-stat aqc-stat--steel">
                <span class="aqc-stat-icon" aria-hidden="true"><i class="bi bi-percent"></i></span>
                <div class="min-w-0">
                    <div class="aqc-stat-title">{{ __('Persentase') }}</div>
                    <div class="aqc-stat-value">
                        <strong data-count-value="{{ $inspectionMetrics['cards']['percentage'] }}" data-count-decimals="1" data-count-trim="true">{{ $formatPercentage($inspectionMetrics['cards']['percentage']) }}</strong>
                        <small>%</small>
                    </div>
                </div>
            </div>
            @if ($supportsRemarks)
                <div class="aqc-stat aqc-stat--slate">
                    <span class="aqc-stat-icon" aria-hidden="true"><i class="bi bi-file-earmark-text"></i></span>
                    <div class="min-w-0">
                        <div class="aqc-stat-title">{{ __('Formulir dengan Catatan') }}</div>
                        <div class="aqc-stat-value">
                            <strong data-count-value="{{ $inspectionMetrics['remarkForms'] ?? 0 }}" data-count-decimals="0">{{ number_format($inspectionMetrics['remarkForms'] ?? 0, 0, ',', '.') }}</strong>
                            <small>{{ __('Formulir') }}</small>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Rekap area + grafik --}}
        <div class="aqc-area-grid">
            <section class="aqc-card">
                <h2 class="aqc-card-title">{{ __('Rekap Peralatan per Area') }}</h2>
                <div class="aqc-area-table-wrap">
                    <table class="aqc-area-table">
                        <thead>
                            <tr>
                                <th scope="col">Area</th>
                                <th scope="col">{{ __('Peralatan') }}</th>
                                <th scope="col">{{ __('Selesai') }}</th>
                                <th scope="col">{{ __('Sedang Diuji') }}</th>
                                <th scope="col">{{ __('Progres') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($inspectionMetrics['areaRows'] as $row)
                                <tr>
                                    <td>{{ $row['area'] }}</td>
                                    <td>{{ number_format($row['equipment'], 0, ',', '.') }}</td>
                                    <td class="{{ $row['process'] > 0 ? 'aqc-num-done' : 'aqc-num-zero' }}">{{ number_format($row['process'], 0, ',', '.') }}</td>
                                    <td>
                                        @if ($row['ongoing'] > 0)
                                            <span class="aqc-badge-count">{{ number_format($row['ongoing'], 0, ',', '.') }}</span>
                                        @else
                                            <span class="aqc-dash">-</span>
                                        @endif
                                    </td>
                                    <td><span class="aqc-progress-pill {{ $progressPillClass($row['progress'] ?? 0) }}">{{ $formatPercentage($row['progress'] ?? 0) }}%</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="is-empty">{{ __('Belum ada master data equipment :type untuk filter ini.', ['type' => $metricsLabel]) }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($inspectionMetrics['areaRows']->isNotEmpty())
                            <tfoot>
                                <tr>
                                    <th scope="row">Total</th>
                                    <th>{{ number_format($inspectionMetrics['areaRows']->sum('equipment'), 0, ',', '.') }}</th>
                                    <th>{{ number_format($inspectionMetrics['areaRows']->sum('process'), 0, ',', '.') }}</th>
                                    <th>{{ number_format($inspectionMetrics['areaRows']->sum('ongoing'), 0, ',', '.') }}</th>
                                    <th><span class="aqc-progress-pill">{{ $formatPercentage($inspectionMetrics['cards']['percentage']) }}%</span></th>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </section>

            <section class="aqc-chart-card">
                <div class="aqc-chart-head">
                    <h2>{{ __('Progres per Area') }}</h2>
                    <ul class="aqc-legend">
                        <li><span class="is-done"></span>{{ __('Selesai 100%') }}</li>
                        <li><span class="is-partial"></span>{{ __('Sedang berjalan') }}</li>
                        <li><span class="is-zero"></span>{{ __('Belum dimulai') }}</li>
                    </ul>
                </div>
                <div class="aqc-chart-wrap">
                    <canvas data-qc-area-progress-chart='@json($inspectionMetrics['chart'])' role="img" aria-label="{{ __('Grafik progres :type per area', ['type' => $metricsLabel]) }}"></canvas>
                </div>
            </section>
        </div>
    @endif

    {{-- Tabel submission --}}
    <section class="aqc-card aqc-table-card">
        <form method="GET" action="{{ route($filterRoute) }}" class="aqc-table-filters admin-table-filter-form">
            <input type="hidden" name="year" value="{{ $filters['year'] }}">
            <input type="hidden" name="plant" value="{{ $filters['plant'] }}">
            <input type="hidden" name="area" value="{{ $filters['area'] ?? 'all' }}">
            <label class="aqc-field">
                <span>{{ __('Status Tabel') }}</span>
                <select class="aqc-select" name="work_status">
                    <option value="all" @selected(($filters['work_status'] ?? 'all') === 'all')>{{ __('Semua Status') }}</option>
                    <option value="close" @selected(($filters['work_status'] ?? 'all') === 'close')>Close</option>
                    <option value="ongoing" @selected(($filters['work_status'] ?? 'all') === 'ongoing')>On Going</option>
                </select>
            </label>
            <label class="aqc-field">
                <span>Approval Tabel</span>
                <select class="aqc-select" name="approval_progress">
                    <option value="all" @selected(($filters['approval_progress'] ?? 'all') === 'all')>{{ __('Semua Approval') }}</option>
                    <option value="none" @selected(($filters['approval_progress'] ?? 'all') === 'none')>{{ __('Belum submit') }}</option>
                    @foreach ($filterOptions['approvalProgress'] as $approvalProgress)
                        <option value="{{ $approvalProgress['key'] }}" @selected(($filters['approval_progress'] ?? 'all') === $approvalProgress['key'])>{{ __($approvalProgress['label']) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="aqc-field">
                <span>{{ __('Urutkan Tabel') }}</span>
                <select class="aqc-select" name="sort">
                    <option value="default" @selected(($filters['sort'] ?? 'default') === 'default')>{{ __('Bawaan') }}</option>
                    <option value="name_asc" @selected(($filters['sort'] ?? 'default') === 'name_asc')>{{ __('Nama A-Z') }}</option>
                    <option value="name_desc" @selected(($filters['sort'] ?? 'default') === 'name_desc')>{{ __('Nama Z-A') }}</option>
                    <option value="area_asc" @selected(($filters['sort'] ?? 'default') === 'area_asc')>{{ __('Area A-Z') }}</option>
                    <option value="area_desc" @selected(($filters['sort'] ?? 'default') === 'area_desc')>{{ __('Area Z-A') }}</option>
                </select>
            </label>
            <div class="aqc-field aqc-field--search">
                <label for="aqcTableSearch">{{ __('Cari Tabel') }}</label>
                <div class="aqc-search-row">
                    <div class="aqc-search">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" id="aqcTableSearch" class="aqc-input" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Formulir / peralatan / area') }}">
                    </div>
                    <button class="aqc-btn aqc-btn--navy aqc-btn--icon" type="submit" aria-label="{{ __('Cari') }}"><i class="bi bi-search"></i></button>
                </div>
            </div>
        </form>

        <div class="aqc-table-wrap">
            <table class="aqc-table admin-submission-table">
                <colgroup>
                    <col class="aqc-col-no">
                    <col class="aqc-col-type">
                    <col class="aqc-col-year">
                    <col class="aqc-col-location">
                    <col>
                    <col class="aqc-col-status">
                    <col class="aqc-col-approval">
                    <col class="aqc-col-action">
                </colgroup>
                <thead>
                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">{{ __('Jenis') }}</th>
                        <th scope="col">{{ __('Tahun') }}</th>
                        <th scope="col">{{ __('Lokasi') }}</th>
                        <th scope="col">{{ __('Peralatan') }}</th>
                        <th scope="col">Status</th>
                        <th scope="col">Approval</th>
                        <th scope="col" class="is-end">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($submissions as $submission)
                        @php
                            $approvalFlow = $submission->model?->approvalFlow;
                            $approvalSteps = $approvalFlow?->steps ?? collect();
                            $activeApprovalStep = $approvalSteps->firstWhere('status', 'active');
                            $approvedApprovalSteps = (int) ($submission->approval_approved_count ?? $approvalSteps->where('status', 'approved')->count());
                            $approvalTotalSteps = (int) ($submission->approval_total_count ?? $approvalSteps->count());
                            $approvalPercent = $approvalTotalSteps > 0 ? min(100, round(($approvedApprovalSteps / $approvalTotalSteps) * 100)) : 0;
                            $approvalModalId = $submission->model ? 'adminApprovalProgressModal'.$submission->type.$submission->model->id : null;
                            $approvalStatusLabel = $statusLabels[$submission->status] ?? $submission->status;
                            $activeApprovalStepLabel = $activeApprovalStep?->label;
                            $approvalProgressClass = $submission->approval_progress_class ?? 'admin-approval-progress-none';
                            $areaOwnerSourceLabel = trim((string) data_get($submission->model, 'approval_data.unit_kerja.label', ''));

                            if ($areaOwnerSourceLabel === '') {
                                $areaOwnerSourceLabel = trim((string) data_get($submission->model, 'approval_data.approved_by_unit_kerja.label', ''));
                            }

                            if ($areaOwnerSourceLabel === '') {
                                $areaOwnerSourceLabel = trim((string) data_get($submission->model, 'header_data.unit_kerja', ''));
                            }

                            if ($areaOwnerSourceLabel === '') {
                                $areaOwnerSourceLabel = trim((string) data_get($submission->model, 'general_info.unit_kerja', ''));
                            }

                            if (
                                $activeApprovalStepLabel
                                && $areaOwnerSourceLabel !== ''
                                && (
                                    \App\Support\AreaOwnerLabel::isPlaceholder(trim((string) $activeApprovalStepLabel))
                                    || Str::upper(trim((string) $activeApprovalStepLabel)) === Str::upper($areaOwnerSourceLabel)
                                )
                            ) {
                                $activeApprovalStepLabel = \App\Support\AreaOwnerLabel::approvalLabel($areaOwnerSourceLabel);
                            }

                            $approvalStatusTitle = $activeApprovalStep
                                ? 'Aktif: '.$activeApprovalStepLabel
                                : ($approvalFlow ? $approvalStatusLabel : null);

                            $remarks = collect($submission->remarks ?? []);
                            $remarksCount = (int) ($submission->remarks_count ?? $remarks->count());
                            $remarksModalId = $submission->model ? 'adminRemarksModal'.$submission->type.$submission->model->id : null;
                            $canResetInspectionStatus = $canUpdateInspectionStatus
                                && $submission->type === 'commissioning'
                                && ! $submission->model
                                && ($submission->inspection_status_update_url ?? null)
                                && in_array($submission->work_status ?? null, ['close', 'ongoing'], true);
                        @endphp
                        <tr>
                            <td>{{ $submissions->firstItem() + $loop->index }}</td>
                            <td>
                                <div class="aqc-actor">
                                    <span class="aqc-avatar" aria-hidden="true">
                                        @if (! empty($submission->user_photo_url))
                                            <img src="{{ $submission->user_photo_url }}" alt="">
                                        @else
                                            {{ $submission->user_initials ?? 'U' }}
                                        @endif
                                    </span>
                                    <span class="aqc-actor-text">
                                        <span class="aqc-actor-name" title="{{ $submission->user_name ?: __('Belum ada submitter') }}">{{ $submission->user_name ?: __('Belum ada submitter') }}</span>
                                        <span class="aqc-actor-kind">{{ $submission->type_label }}</span>
                                    </span>
                                </div>
                            </td>
                            <td class="aqc-year">{{ $submission->year ?: '-' }}</td>
                            <td>
                                <div class="aqc-location">{{ $submission->plant ?: '-' }}</div>
                                <div class="aqc-location-meta">{{ $submission->area ?: '-' }}</div>
                            </td>
                            <td>
                                <div class="aqc-equipment">
                                    @if ($submission->section_no ?? null)
                                        <span>{{ $submission->section_no }}</span>
                                        <span class="aqc-equipment-sep">-</span>
                                    @endif
                                    <span>{{ $submission->equipment ?: '-' }}</span>
                                </div>
                                <div class="aqc-meta">
                                    @if ($submission->form_number)
                                        <span>{{ $submission->form_number }}</span>
                                        <span>{{ $submission->submitted_at?->format('d M Y H:i') ?: '-' }}</span>
                                    @else
                                        <span>{{ $submission->functional_location ?? '-' }}</span>
                                        <span>{{ $submission->equipment_no ?? __('ID equipment belum ada') }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if (($submission->inspection_status_update_url ?? null) && $canUpdateInspectionStatus)
                                    <select class="admin-work-status-select @if (($submission->work_status ?? null) === 'close') admin-work-status-close @elseif (($submission->work_status ?? null) === 'ongoing') admin-work-status-ongoing @endif"
                                            data-inspection-status-select
                                            data-update-url="{{ $submission->inspection_status_update_url }}"
                                            data-has-digital-form="{{ $submission->form_number ? 'true' : 'false' }}"
                                            aria-label="{{ __('Status equipment') }}">
                                        <option value="" @selected(! in_array($submission->work_status ?? null, ['close', 'ongoing'], true))>{{ __('Pilih Status') }}</option>
                                        <option value="close" @selected(($submission->work_status ?? null) === 'close')>Close</option>
                                        <option value="ongoing" @selected(($submission->work_status ?? null) === 'ongoing')>On Going</option>
                                    </select>
                                @elseif (($submission->work_status ?? null) === 'close')
                                    <span class="admin-work-status-badge admin-work-status-close">Close</span>
                                @elseif (($submission->work_status ?? null) === 'ongoing')
                                    <span class="admin-work-status-badge admin-work-status-ongoing">On Going</span>
                                @else
                                    <span class="aqc-status-empty">-</span>
                                @endif
                            </td>
                            <td>
                                @if ($submission->status && $submission->status !== 'draft' && $approvalFlow && $approvalModalId)
                                    <button
                                        type="button"
                                        class="admin-approval-status-trigger {{ $activeApprovalStep ? 'is-active' : 'is-'.$submission->status }} {{ $approvalProgressClass }}"
                                        data-bs-toggle="modal"
                                        data-bs-target="#{{ $approvalModalId }}"
                                        title="Detail Approval: {{ $approvalStatusTitle }}"
                                        aria-label="Detail Approval {{ $approvalStatusTitle }}"
                                    >
                                        <span class="admin-approval-status-main">
                                            {{ $activeApprovalStep ? __('Aktif: :step', ['step' => $activeApprovalStepLabel]) : __($approvalStatusLabel) }}
                                        </span>
                                        @if ($approvalTotalSteps > 0)
                                            <span class="aqc-approval-progress">
                                                <span class="aqc-approval-bar" aria-hidden="true"><span style="width: {{ $approvalPercent }}%"></span></span>
                                                <span class="admin-approval-status-meta">TTD {{ $approvedApprovalSteps }}/{{ $approvalTotalSteps }}</span>
                                            </span>
                                        @endif
                                    </button>
                                @elseif ($submission->status && $submission->status !== 'draft')
                                    <span class="admin-approval-status-trigger is-{{ $submission->status }} {{ $approvalProgressClass }}">
                                        <span class="admin-approval-status-main">{{ __($approvalStatusLabel) }}</span>
                                        @if ($approvalTotalSteps > 0)
                                            <span class="aqc-approval-progress">
                                                <span class="aqc-approval-bar" aria-hidden="true"><span style="width: {{ $approvalPercent }}%"></span></span>
                                                <span class="admin-approval-status-meta">TTD {{ $approvedApprovalSteps }}/{{ $approvalTotalSteps }}</span>
                                            </span>
                                        @endif
                                    </span>
                                @else
                                    <span class="admin-approval-status-trigger admin-approval-progress-none">
                                        <span class="admin-approval-status-main">{{ __('Belum submit') }}</span>
                                    </span>
                                @endif
                            </td>
                            <td class="is-end">
                                <div class="aqc-actions">
                                    @if ($supportsRemarks && $remarksCount > 0 && $remarksModalId)
                                        <button type="button" class="aqc-icon-btn aqc-icon-btn--remarks admin-remarks-card" data-bs-toggle="modal" data-bs-target="#{{ $remarksModalId }}" title="Remarks" aria-label="Remarks">
                                            <i class="bi bi-exclamation-lg" aria-hidden="true"></i>
                                            <span class="admin-remarks-count">{{ $remarksCount }}</span>
                                        </button>
                                    @endif

                                    @if ($submission->pdf_route)
                                        <a href="{{ $submission->pdf_route }}" target="_blank" class="aqc-icon-btn admin-inspection-icon-btn" title="PDF" aria-label="PDF">
                                            <i class="bi bi-file-earmark-text"></i>
                                        </a>
                                    @elseif (! $canResetInspectionStatus)
                                        <span class="aqc-muted-dash">-</span>
                                    @endif

                                    @if ($canResetInspectionStatus)
                                        <button type="button"
                                                class="aqc-icon-btn aqc-icon-btn--warning admin-inspection-icon-btn"
                                                data-reset-inspection-status-button
                                                data-update-url="{{ $submission->inspection_status_update_url }}"
                                                data-equipment-label="{{ $submission->equipment ?: 'equipment ini' }}"
                                                title="{{ __('Reset Status Equipment') }}"
                                                aria-label="{{ __('Reset Status Equipment') }}">
                                            <i class="bi bi-arrow-counterclockwise"></i>
                                        </button>
                                    @endif

                                    @if ($canDeleteInspectionSubmission && $submission->model)
                                        <form method="POST"
                                              action="{{ $submission->type === 'qc' ? route('admin.qc.submissions.destroy', $submission->model) : route('admin.commissioning.submissions.destroy', $submission->model) }}"
                                              class="d-inline"
                                              data-admin-delete-submission-form
                                              data-delete-label="{{ $submission->form_number ?: $submission->equipment }}"
                                              data-restore-url="{{ $submission->type === 'qc' ? route('admin.qc.submissions.restore-draft', $submission->model) : route('admin.commissioning.submissions.restore-draft', $submission->model) }}"
                                              data-can-restore="{{ $submission->status && $submission->status !== 'draft' ? 'true' : 'false' }}"
                                              data-submission-kind="{{ $submission->type_label }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="aqc-icon-btn aqc-icon-btn--danger admin-inspection-icon-btn" title="{{ __('Kelola Submission') }}" aria-label="{{ __('Kelola Submission') }}">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="is-empty">
                                {{ __($filters['type'] === 'commissioning' ? 'Belum ada master data equipment untuk filter ini.' : 'Belum ada submission untuk filter ini.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('admin.partials.qc-theme.pagination', ['paginator' => $submissions, 'unit' => 'data'])
    </section>
</div>

@if ($supportsRemarks)
    @foreach ($submissions->getCollection()->filter(fn ($submission) => ($submission->remarks_count ?? 0) > 0 && $submission->model) as $submission)
        @php
            $remarksModalId = 'adminRemarksModal'.$submission->type.$submission->model->id;
            $remarks = collect($submission->remarks ?? []);
        @endphp
        <div class="modal fade admin-remarks-modal aqc-modal" id="{{ $remarksModalId }}" tabindex="-1" aria-labelledby="{{ $remarksModalId }}Label" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title" id="{{ $remarksModalId }}Label">Remarks {{ $submission->form_number }}</h5>
                            <div class="admin-remarks-modal-subtitle">{{ $submission->equipment ?: '-' }} &middot; {{ $submission->area ?: '-' }}</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
                    </div>
                    <div class="modal-body">
                        <div class="admin-remarks-list">
                            @foreach ($remarks as $remark)
                                @php
                                    $remarkResult = strtoupper(preg_replace('/\s+/', ' ', trim((string) ($remark['result'] ?? ''))));
                                    $remarkResultClass = match (true) {
                                        in_array($remarkResult, ['YES', 'OK', 'BAIK'], true) => 'is-yes',
                                        in_array($remarkResult, ['NO', 'NOT OK', 'NOT OKAY', 'PERLU PERBAIKAN', 'TIDAK LAYAK'], true) => 'is-no',
                                        default => '',
                                    };
                                @endphp
                                <article class="admin-remarks-item {{ $remarkResultClass }}">
                                    <div class="admin-remarks-item-meta">
                                        <span>{{ $remark['section'] ?? 'Remarks' }}</span>
                                    </div>
                                    @if (! empty($remark['item']))
                                        <div class="admin-remarks-item-title">{{ $remark['item'] }}</div>
                                    @endif
                                    <div class="admin-remarks-item-text">{!! nl2br(e($remark['text'] ?? '')) !!}</div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="aqc-btn aqc-btn--outline" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endif

@foreach ($submissions->getCollection()->filter(fn ($submission) => $submission->model?->approvalFlow) as $submission)
    @php
        $activeApprovalStep = $submission->model->approvalFlow?->steps->firstWhere('status', 'active');
        $adminCopyApprovalLinkUrl = $submission->status === 'pending_approval' && $activeApprovalStep
            ? ($submission->type === 'qc'
                ? route('admin.qc.submissions.approval-link', $submission->model)
                : route('admin.commissioning.submissions.approval-link', $submission->model))
            : null;
    @endphp
    @include('approvals._progress', [
        'submission' => $submission->model,
        'modalId' => 'adminApprovalProgressModal'.$submission->type.$submission->model->id,
        'copyApprovalLinkUrl' => $adminCopyApprovalLinkUrl,
    ])
@endforeach

@if ($inspectionMetrics)
    @push('scripts')
        <script>
            document.querySelectorAll('[data-count-value]').forEach(function (element) {
                const target = Number.parseFloat(element.dataset.countValue || '0');
                const decimals = Number.parseInt(element.dataset.countDecimals || '0', 10);
                const suffix = element.dataset.countSuffix || '';
                const trim = element.dataset.countTrim === 'true';
                const duration = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 900;
                const formatter = new Intl.NumberFormat('id-ID', {
                    minimumFractionDigits: trim ? 0 : decimals,
                    maximumFractionDigits: decimals,
                });

                const render = function (value) {
                    element.textContent = formatter.format(value) + suffix;
                };

                if (!Number.isFinite(target) || duration === 0) {
                    render(Number.isFinite(target) ? target : 0);
                    return;
                }

                const start = performance.now();

                const tick = function (time) {
                    const progress = Math.min((time - start) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    render(target * eased);

                    if (progress < 1) {
                        requestAnimationFrame(tick);
                        return;
                    }

                    render(target);
                };

                render(0);
                requestAnimationFrame(tick);
            });

            document.querySelectorAll('[data-qc-area-progress-chart]').forEach(function (canvas) {
                if (!window.Chart) {
                    return;
                }

                const chartData = JSON.parse(canvas.dataset.qcAreaProgressChart || '{"labels":[],"data":[]}');
                const values = (chartData.data || []).map(function (value) { return Number(value || 0); });
                const formatValue = function (value) {
                    return (Number.isInteger(value) ? value : value.toFixed(1).replace('.', ',')) + '%';
                };
                const barFill = function (context) {
                    const chart = context.chart;
                    const value = Number(context.raw || 0);
                    const area = chart.chartArea;

                    if (!area) {
                        return value >= 100 ? '#5fd0bf' : '#f0bd5a';
                    }

                    const gradient = chart.ctx.createLinearGradient(0, area.top, 0, area.bottom);

                    if (value >= 100) {
                        gradient.addColorStop(0, '#9be8dc');
                        gradient.addColorStop(1, '#129a8b');
                    } else {
                        gradient.addColorStop(0, '#f6cf7a');
                        gradient.addColorStop(1, '#d9952f');
                    }

                    return gradient;
                };
                const valueLabelPlugin = {
                    id: 'aqcAreaValueLabels',
                    afterDatasetsDraw: function (chart) {
                        const context = chart.ctx;
                        const meta = chart.getDatasetMeta(0);

                        context.save();
                        context.textAlign = 'center';
                        context.textBaseline = 'bottom';
                        context.font = '600 11px Poppins, system-ui, sans-serif';

                        meta.data.forEach(function (bar, index) {
                            const value = values[index] || 0;

                            if (value <= 0) {
                                // Garis tipis merah untuk area yang belum dimulai.
                                context.fillStyle = '#f07a85';
                                context.fillRect(bar.x - bar.width / 2, chart.chartArea.bottom - 3, bar.width, 3);
                            }

                            context.fillStyle = value >= 100 ? '#d9fbf5' : (value > 0 ? '#f6cf7a' : '#f9a8b0');
                            context.fillText(formatValue(value), bar.x, (value > 0 ? bar.y : chart.chartArea.bottom - 3) - 4);
                        });

                        context.restore();
                    },
                };

                new Chart(canvas, {
                    type: 'bar',
                    data: {
                        labels: chartData.labels,
                        datasets: [{
                            label: 'Progres',
                            data: values,
                            backgroundColor: barFill,
                            borderRadius: { topLeft: 6, topRight: 6 },
                            borderSkipped: 'bottom',
                            maxBarThickness: 46,
                            categoryPercentage: .72,
                            barPercentage: .8,
                        }],
                    },
                    plugins: [valueLabelPlugin],
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: 22, right: 4, bottom: 0, left: 0 } },
                        animation: { duration: 900, easing: 'easeOutCubic' },
                        animations: { y: { from: 0 } },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#0b1d36',
                                padding: 10,
                                titleFont: { size: 12, weight: 600, family: 'Poppins' },
                                bodyFont: { size: 12, family: 'Poppins' },
                                callbacks: {
                                    label: function (context) {
                                        return 'Progres: ' + formatValue(Number(context.parsed.y || 0));
                                    },
                                },
                            },
                        },
                        scales: {
                            y: {
                                min: 0,
                                max: 100,
                                border: { display: false },
                                ticks: {
                                    stepSize: 25,
                                    color: '#c9d8e6',
                                    padding: 8,
                                    font: { size: 10, family: 'Poppins' },
                                    callback: function (value) { return value + '%'; },
                                },
                                grid: { color: 'rgba(255, 255, 255, .1)' },
                            },
                            x: {
                                border: { color: 'rgba(255, 255, 255, .25)' },
                                grid: { display: false },
                                ticks: {
                                    color: '#e6eef6',
                                    font: { size: 9, weight: 600, family: 'Poppins' },
                                    autoSkip: false,
                                    maxRotation: 0,
                                    minRotation: 0,
                                    padding: 6,
                                    callback: function (value) {
                                        const label = String(this.getLabelForValue(value)).toUpperCase();
                                        const words = label.split(' ');
                                        const lines = [];

                                        words.forEach(function (word) {
                                            const lastIndex = lines.length - 1;

                                            if (lastIndex >= 0 && (lines[lastIndex] + ' ' + word).length <= 14) {
                                                lines[lastIndex] = lines[lastIndex] + ' ' + word;
                                                return;
                                            }

                                            lines.push(word);
                                        });

                                        return lines.slice(0, 3);
                                    },
                                },
                            },
                        },
                    },
                });
            });

            @if ($canUpdateInspectionStatus)
                document.querySelectorAll('[data-inspection-status-select]').forEach(function (select) {
                    select.addEventListener('change', async function () {
                        const previousValue = select.dataset.previousValue ?? '';

                        if (select.value === 'close' && select.dataset.hasDigitalForm !== 'true') {
                            const confirmed = confirm(window.ovhText('Belum ada form commissioning digital untuk equipment ini. Jika dilanjutkan, status akan Close dan tersimpan ke riwayat. Lanjutkan?'));

                            if (!confirmed) {
                                select.value = previousValue;
                                return;
                            }
                        }

                        select.disabled = true;

                        try {
                            const response = await fetch(select.dataset.updateUrl, {
                                method: 'PATCH',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                                },
                                body: JSON.stringify({ inspection_status: select.value }),
                            });

                            if (!response.ok) {
                                throw new Error(window.ovhText('Gagal memperbarui status.'));
                            }

                            window.location.reload();
                        } catch (error) {
                            select.value = previousValue;
                            select.disabled = false;
                            alert(error.message || window.ovhText('Gagal memperbarui status.'));
                        }
                    });

                    select.dataset.previousValue = select.value;
                });

                document.querySelectorAll('[data-reset-inspection-status-button]').forEach(function (button) {
                    button.addEventListener('click', async function () {
                        const label = button.dataset.equipmentLabel || 'equipment ini';
                        let confirmed = true;

                        if (window.Swal) {
                            const result = await window.Swal.fire({
                                title: window.ovhText('Reset status equipment?'),
                                text: window.ovhText('Equipment :label akan dikembalikan ke status belum dipakai dan bisa dipilih lagi di form Commissioning.', { label }),
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonText: window.ovhText('Ya, reset'),
                                cancelButtonText: window.ovhText('Batal'),
                                confirmButtonColor: '#f59e0b',
                            });

                            confirmed = result.isConfirmed;
                        } else {
                            confirmed = confirm(window.ovhText('Reset status equipment :label agar bisa dipakai lagi?', { label }));
                        }

                        if (!confirmed) {
                            return;
                        }

                        button.disabled = true;

                        try {
                            const response = await fetch(button.dataset.updateUrl, {
                                method: 'PATCH',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                                },
                                body: JSON.stringify({ inspection_status: null }),
                            });

                            if (!response.ok) {
                                throw new Error(window.ovhText('Gagal reset status equipment.'));
                            }

                            window.location.reload();
                        } catch (error) {
                            button.disabled = false;

                            if (window.Swal) {
                                window.Swal.fire({
                                    icon: 'error',
                                    title: window.ovhText('Reset gagal'),
                                    text: error.message || window.ovhText('Silakan coba lagi.'),
                                });
                                return;
                            }

                            alert(error.message || window.ovhText('Gagal reset status equipment.'));
                        }
                    });
                });
            @endif
        </script>
    @endpush
@endif

@if ($canDeleteInspectionSubmission)
    @push('scripts')
        <script>
            function submitAdminSubmissionRestore(form) {
                const restoreUrl = form.dataset.restoreUrl;

                if (!restoreUrl) {
                    return;
                }

                const restoreForm = document.createElement('form');
                restoreForm.method = 'POST';
                restoreForm.action = restoreUrl;
                restoreForm.className = 'd-none';

                const csrf = document.createElement('input');
                csrf.type = 'hidden';
                csrf.name = '_token';
                csrf.value = form.querySelector('input[name="_token"]')?.value || document.querySelector('meta[name="csrf-token"]')?.content || '';

                const method = document.createElement('input');
                method.type = 'hidden';
                method.name = '_method';
                method.value = 'PATCH';

                restoreForm.appendChild(csrf);
                restoreForm.appendChild(method);
                document.body.appendChild(restoreForm);
                restoreForm.submit();
            }

            document.querySelectorAll('[data-admin-delete-submission-form]').forEach(function (form) {
                form.addEventListener('submit', async function (event) {
                    event.preventDefault();

                    const label = form.dataset.deleteLabel || window.ovhText('submission ini');
                    const kind = form.dataset.submissionKind || 'submission';
                    const canRestore = form.dataset.canRestore === 'true';
                    let confirmed = false;

                    if (window.Swal) {
                        const result = await window.Swal.fire({
                            title: canRestore ? window.ovhText('Kelola submission?') : window.ovhText('Hapus submission?'),
                            text: canRestore
                                ? window.ovhText(':kind :label bisa dihapus permanen atau dikembalikan ke draft agar user bisa edit ulang.', { kind, label })
                                : window.ovhText('Submission :label akan dihapus permanen beserta attachment dan data approval terkait.', { label }),
                            icon: 'warning',
                            showCancelButton: true,
                            showDenyButton: canRestore,
                            confirmButtonText: window.ovhText('Ya, hapus permanen'),
                            denyButtonText: window.ovhText('Kembalikan ke draft'),
                            cancelButtonText: window.ovhText('Batal'),
                            confirmButtonColor: '#dc3545',
                            denyButtonColor: '#2563eb',
                        });

                        confirmed = result.isConfirmed;

                        if (result.isDenied) {
                            submitAdminSubmissionRestore(form);
                            return;
                        }
                    } else {
                        if (canRestore && window.confirm(window.ovhText('Kembalikan :kind :label ke draft? Tekan Cancel untuk lanjut ke pilihan hapus.', { kind, label }))) {
                            submitAdminSubmissionRestore(form);
                            return;
                        }

                        confirmed = window.confirm(window.ovhText('Hapus permanen submission :label?', { label }));
                    }

                    if (confirmed) {
                        form.submit();
                    }
                });
            });
        </script>
    @endpush
@endif

@include('approvals._copy-link-script')
