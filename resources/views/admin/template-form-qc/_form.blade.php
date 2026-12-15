@php
    use App\Support\QcTemplates\FixedQcTemplate;

    $statusOptions = ['draft' => 'Draft', 'active' => 'Aktif', 'inactive' => 'Nonaktif'];
    $typeOptions = FixedQcTemplate::types();
    $selectedType = old('template_type', $template->template_type ?: FixedQcTemplate::TYPE_GENERAL);
    $schema = FixedQcTemplate::normalizeSchema($selectedType, old() ? [
        'rows' => old('general_rows', []),
        'welder_rows' => old('welding_welder_rows', []),
        'result_rows' => old('welding_result_rows', []),
        'stator_rows' => old('electrical_stator_rows', []),
        'rotor_rows' => old('electrical_rotor_rows', []),
        'ovality_rows' => old('electrical_ovality_rows', []),
        'installation_rows' => old('electrical_installation_rows', []),
        'uncouple_rows' => old('electrical_uncouple_rows', []),
        'approval_defaults' => old('approval_defaults', []),
    ] : ($template->body_schema ?? FixedQcTemplate::defaultSchema($selectedType)));
    $generalRows = $schema['rows'] ?? FixedQcTemplate::defaultSchema(FixedQcTemplate::TYPE_GENERAL)['rows'];
    $welderRows = $schema['welder_rows'] ?? [];
    $resultRows = $schema['result_rows'] ?? FixedQcTemplate::defaultSchema(FixedQcTemplate::TYPE_WELDING)['result_rows'];
    $electricalDefaults = FixedQcTemplate::defaultSchema(FixedQcTemplate::TYPE_ELECTRICAL);
    $electricalStatorRows = $schema['stator_rows'] ?? $electricalDefaults['stator_rows'];
    $electricalRotorRows = $schema['rotor_rows'] ?? $electricalDefaults['rotor_rows'];
    $electricalOvalityRows = $schema['ovality_rows'] ?? $electricalDefaults['ovality_rows'];
    $electricalInstallationRows = $schema['installation_rows'] ?? $electricalDefaults['installation_rows'];
    $electricalUncoupleRows = $schema['uncouple_rows'] ?? $electricalDefaults['uncouple_rows'];
    $approvalDefaults = $schema['approval_defaults'] ?? FixedQcTemplate::defaultApprovalDefaults($selectedType);

    if ($generalRows === []) {
        $generalRows = FixedQcTemplate::defaultSchema(FixedQcTemplate::TYPE_GENERAL)['rows'];
    }

    if ($resultRows === []) {
        $resultRows = FixedQcTemplate::defaultSchema(FixedQcTemplate::TYPE_WELDING)['result_rows'];
    }

    $codeInputValue = old('code', $template->code);
    $codeManualValue = $codeInputValue;
    $codeNumberValue = '001';

    if (preg_match('/^QCR-(.+)-(\d+)$/i', (string) $codeInputValue, $codeMatches) === 1) {
        $codeManualValue = $codeMatches[1];
        $codeNumberValue = $codeMatches[2];
    } elseif (preg_match('/^QCR-.+-(\d+)$/i', (string) $template->code, $templateCodeMatches) === 1) {
        $codeNumberValue = $templateCodeMatches[1];
    }
@endphp

<form action="{{ $action }}" method="POST">
    @csrf
    @isset($method)
        @method($method)
    @endisset

    <div class="content-card mb-3">
        <div class="row g-3">
            <div class="col-12 col-md-4">
                <label class="form-label">{{ __('Kode Form') }}</label>
                <div class="input-group">
                    <span class="input-group-text">QCR-</span>
                    <input type="text" name="code" class="form-control @error('code') is-invalid @enderror" value="{{ $codeManualValue }}" placeholder="BC">
                    <span class="input-group-text">-{{ $codeNumberValue }}</span>
                </div>
                @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-8">
                <label class="form-label">{{ __('Nama Template') }}</label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $template->name) }}" required placeholder="{{ __('Contoh: Standard QCR Penggantian Belt Conveyor') }}">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label">{{ __('Kategori') }}</label>
                <input type="text" name="category" class="form-control" value="{{ old('category', $template->category ?? 'QC') }}" placeholder="QC">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label">{{ __('Versi') }}</label>
                <input type="text" name="version" class="form-control" value="{{ old('version', $template->version ?? '1.0') }}">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $template->status ?? 'draft') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label">{{ __('Template Type / Jenis Template') }}</label>
                <select name="template_type" class="form-select" data-template-type>
                    @foreach ($typeOptions as $value => $label)
                        <option value="{{ $value }}" @selected($selectedType === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12">
                <label class="form-label">{{ __('Deskripsi') }}</label>
                <textarea name="description" rows="3" class="form-control" placeholder="{{ __('Ringkasan penggunaan template') }}">{{ old('description', $template->description) }}</textarea>
            </div>
        </div>
    </div>

    <div class="content-card mb-3">
        <div class="card-heading">
            <h2>Header</h2>
            <span class="text-muted small">{{ __('Terkunci') }}</span>
        </div>
        <div class="qc-info-grid">
            @php
                $headerRows = FixedQcTemplate::headerRows($selectedType);
                $headerFieldMap = collect(FixedQcTemplate::headerFields($selectedType))->keyBy('key');
            @endphp
            @foreach ($headerRows as $row)
                @foreach ($row as $fieldKey)
                    @php
                        $field = $headerFieldMap[$fieldKey];
                    @endphp
                    <div class="qc-info-field">
                        <label>{{ $field['label'] }}</label>
                        <input type="{{ $field['type'] }}" class="form-control" disabled>
                    </div>
                @endforeach
            @endforeach
        </div>
    </div>

    <div class="content-card" data-general-editor>
        <div class="card-heading align-items-center">
            <div>
                <h2>{{ __('Body QC Umum') }}</h2>
                <div class="text-muted small">{{ __('Atur row default tabel QC Umum.') }}</div>
            </div>
            <button type="button" class="btn btn-primary btn-sm" data-add-general-row>
                <i class="bi bi-plus-lg me-1"></i>{{ __('Tambah Row') }}
            </button>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light text-center">
                    <tr>
                        <th style="width: 70px;">{{ __('Urutan') }}</th>
                        <th>{{ __('Item Pengecekan') }}</th>
                        <th>{{ __('Standar') }}</th>
                        <th colspan="2">Status</th>
                        <th>{{ __('Catatan') }}</th>
                        <th style="width: 90px;">{{ __('Aksi') }}</th>
                    </tr>
                    <tr>
                        <th></th>
                        <th class="fw-normal fst-italic">{{ __('Mengikuti Jenis Alat') }}</th>
                        <th class="fw-normal fst-italic">{{ __('Mengikuti Jenis Alat') }}</th>
                        <th>Ok</th>
                        <th>Not Ok</th>
                        <th></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody data-general-row-list>
                    @foreach ($generalRows as $index => $row)
                        <tr data-general-row>
                            <td><input type="number" name="general_rows[{{ $index }}][urutan]" class="form-control form-control-sm" value="{{ $row['urutan'] ?? $loop->iteration }}"></td>
                            <td><input type="text" name="general_rows[{{ $index }}][item_pengecekan]" class="form-control form-control-sm" value="{{ $row['item_pengecekan'] ?? '' }}" placeholder="{{ __('Item Pengecekan') }}"></td>
                            <td><input type="text" name="general_rows[{{ $index }}][standar]" class="form-control form-control-sm" value="{{ $row['standar'] ?? '' }}" placeholder="{{ __('Standar') }}"></td>
                            <td class="text-center"><input type="checkbox" disabled></td>
                            <td class="text-center"><input type="checkbox" disabled></td>
                            <td><input type="text" class="form-control form-control-sm" disabled placeholder="{{ __('Diisi user') }}"></td>
                            <td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm" data-remove-row>{{ __('Hapus') }}</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="content-card" data-welding-editor>
        <div class="card-heading">
            <div>
                <h2>{{ __('Body QC Welding') }}</h2>
                <div class="text-muted small">{{ __('Metode QC dan pengecekan ke tampil otomatis di form user. Admin hanya menyiapkan row default tabel.') }}</div>
            </div>
        </div>

        <div class="table-responsive mb-4">
            <table class="table table-bordered align-middle mb-0">
                <tbody>
                    <tr>
                        <td class="fw-semibold" style="width: 140px;">{{ __('Metode QC') }}</td>
                        @foreach (FixedQcTemplate::defaultMethods() as $method)
                            <td class="text-center fw-semibold">{{ $method }}</td>
                        @endforeach
                        <td class="border-0" style="width: 80px;"></td>
                        <td class="fw-semibold" style="width: 160px;">{{ __('Pengecekan ke:') }}</td>
                        @foreach (FixedQcTemplate::defaultCheckSteps() as $step)
                            <td class="text-center fw-semibold">{{ $step }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <td></td>
                        @foreach (FixedQcTemplate::defaultMethods() as $method)
                            <td class="text-center"><input type="checkbox" disabled></td>
                        @endforeach
                        <td class="border-0"></td>
                        <td></td>
                        @foreach (FixedQcTemplate::defaultCheckSteps() as $step)
                            <td class="text-center"><input type="checkbox" disabled></td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
            <strong>{{ __('Tabel Welder') }}</strong>
            <button type="button" class="btn btn-outline-primary btn-sm" data-add-welder-row>{{ __('Tambah Row Welder') }}</button>
        </div>
        <div class="table-responsive mb-4">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light text-center">
                    <tr>
                        <th style="width: 70px;">No</th>
                        <th>{{ __('Nama Welder') }}</th>
                        <th>{{ __('Posisi Pengelasan') }}</th>
                        <th>{{ __('Diameter Electrode') }}</th>
                        <th>Electrode/Filter</th>
                        <th>Amper</th>
                        <th>{{ __('Keterangan') }}</th>
                        <th style="width: 90px;">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody data-welder-row-list>
                    @foreach ($welderRows as $index => $row)
                        <tr data-welder-row>
                            <td><input type="text" name="welding_welder_rows[{{ $index }}][no]" class="form-control form-control-sm" value="{{ $row['no'] ?? $loop->iteration }}"></td>
                            <td><input type="text" name="welding_welder_rows[{{ $index }}][nama_welder]" class="form-control form-control-sm" value="{{ $row['nama_welder'] ?? '' }}"></td>
                            <td><input type="text" name="welding_welder_rows[{{ $index }}][posisi_pengelasan]" class="form-control form-control-sm" value="{{ $row['posisi_pengelasan'] ?? '' }}"></td>
                            <td><input type="text" name="welding_welder_rows[{{ $index }}][diameter_electrode]" class="form-control form-control-sm" value="{{ $row['diameter_electrode'] ?? '' }}"></td>
                            <td><input type="text" name="welding_welder_rows[{{ $index }}][electrode_filter]" class="form-control form-control-sm" value="{{ $row['electrode_filter'] ?? '' }}"></td>
                            <td><input type="text" name="welding_welder_rows[{{ $index }}][amper]" class="form-control form-control-sm" value="{{ $row['amper'] ?? '' }}"></td>
                            <td><input type="text" name="welding_welder_rows[{{ $index }}][keterangan]" class="form-control form-control-sm" value="{{ $row['keterangan'] ?? '' }}"></td>
                            <td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm" data-remove-row>{{ __('Hapus') }}</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
            <strong>{{ __('Tabel Hasil QC Welding') }}</strong>
            <button type="button" class="btn btn-outline-primary btn-sm" data-add-result-row>{{ __('Tambah Row Hasil') }}</button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light text-center">
                    <tr>
                        <th style="width: 70px;">No</th>
                        <th>{{ __('Deskripsi') }}</th>
                        <th>{{ __('Baik') }}</th>
                        <th>{{ __('Perlu Perbaikan') }}</th>
                        <th>{{ __('Tidak Layak') }}</th>
                        <th>{{ __('Keterangan') }}</th>
                        <th style="width: 90px;">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody data-result-row-list>
                    @foreach ($resultRows as $index => $row)
                        <tr data-result-row>
                            <td><input type="text" name="welding_result_rows[{{ $index }}][no]" class="form-control form-control-sm" value="{{ $row['no'] ?? $loop->iteration }}"></td>
                            <td><input type="text" name="welding_result_rows[{{ $index }}][deskripsi]" class="form-control form-control-sm" value="{{ $row['deskripsi'] ?? '' }}"></td>
                            <td class="text-center"><input type="checkbox" disabled></td>
                            <td class="text-center"><input type="checkbox" disabled></td>
                            <td class="text-center"><input type="checkbox" disabled></td>
                            <td><input type="text" name="welding_result_rows[{{ $index }}][keterangan]" class="form-control form-control-sm" value="{{ $row['keterangan'] ?? '' }}"></td>
                            <td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm" data-remove-row>{{ __('Hapus') }}</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @include('admin.template-form-qc.partials.fixed-electrical-editor')

    <div class="content-card" data-locked-body-editor>
        <div class="card-heading">
            <div>
                <h2>{{ __('Body Form Fixed') }}</h2>
                <div class="text-muted small">{{ __('Kolom dan isi tabel mengikuti format QC yang diberikan. Admin mengatur nama dan judul approval.') }}</div>
            </div>
            <span class="badge text-bg-secondary">{{ __('Terkunci') }}</span>
        </div>
        <div data-castable-summary>
            @include('admin.template-form-qc.partials.fixed-castable-locked-body')
        </div>
        <div data-brics-summary>
            @include('admin.template-form-qc.partials.fixed-brics-locked-body')
        </div>
    </div>

    <div class="content-card mt-3">
        <div class="card-heading">
            <h2>{{ __('Catatan') }}</h2>
            <span class="text-muted small">{{ __('Terkunci') }}</span>
        </div>
        <textarea class="form-control" rows="4" placeholder="{{ __('Catatan diisi oleh user QC') }}" disabled></textarea>
    </div>

    <div class="content-card mt-3">
        <div class="card-heading">
            <h2>{{ __('Lampiran Foto/Gambar') }}</h2>
            <span class="text-muted small">{{ __('Terkunci') }}</span>
        </div>
        <div class="row g-3">
            @foreach (['Foto Before', 'Foto After', 'Dokumen Pendukung'] as $label)
                <div class="col-12 col-md-4">
                    <div class="qc-preview-attachment-box h-100">
                        <i class="bi bi-images"></i>
                        <strong>{{ $label }}</strong>
                        <span>{{ __('Upload oleh user QC') }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="content-card mt-3">
        <div class="card-heading">
            <h2>Approval Footer</h2>
            <span class="text-muted small">{{ __('Terkunci') }}</span>
        </div>
        <p class="text-muted">{{ __('Baru bisa ter approve jika form sudah terisi semua & Final Check sudah tercentang:') }}</p>
        <label class="d-inline-flex align-items-center gap-2 mb-3">
            <input type="checkbox" disabled>
            <strong>Final Check</strong>
        </label>
        @foreach ($typeOptions as $approvalType => $approvalLabel)
            @php
                $typeSchema = $approvalType === $selectedType
                    ? $schema
                    : FixedQcTemplate::normalizeSchema($approvalType, $template->template_type === $approvalType ? ($template->body_schema ?? []) : []);
                $typeApprovalDefaults = $typeSchema['approval_defaults'] ?? FixedQcTemplate::defaultApprovalDefaults($approvalType);
                $approvalColumns = FixedQcTemplate::approvalColumnsWithDefaults($approvalType, $typeApprovalDefaults);
            @endphp
            <div class="qc-approval-grid {{ $selectedType === $approvalType ? '' : 'd-none' }}"
                 style="--qc-approval-columns: {{ count($approvalColumns) }}"
                 data-approval-editor="{{ $approvalType }}">
                @foreach ($approvalColumns as $column)
                    @php
                        $approvalDefault = $typeApprovalDefaults[$column['key']] ?? [];
                        $approvalName = $approvalDefault['name'] ?? '';
                        $groupEditable = FixedQcTemplate::approvalGroupIsEditable($approvalType, $column['key']);
                        $labelEditable = FixedQcTemplate::approvalLabelIsEditable($approvalType, $column['key']);
                        $approvalGroup = $groupEditable
                            ? old("approval_defaults.{$column['key']}.group", $approvalDefault['group'] ?? $column['group'])
                            : ($approvalDefault['group'] ?? $column['group']);
                        $approvalLabel = $labelEditable
                            ? old("approval_defaults.{$column['key']}.label", $approvalDefault['label'] ?? $column['label'])
                            : ($approvalDefault['label'] ?? $column['label']);
                        $editablePlaceholder = FixedQcTemplate::approvalEditablePlaceholder($approvalType, $column['key']);
                        $approvalGroupInput = FixedQcTemplate::approvalEditableValue($approvalType, $column['key'], $approvalGroup);
                        $approvalLabelInput = FixedQcTemplate::approvalEditableValue($approvalType, $column['key'], $approvalLabel);
                    @endphp
                    <div class="qc-approval-box">
                        @if ($labelEditable)
                            <small>{{ $approvalGroup }}</small>
                            <input type="text"
                                   name="approval_defaults[{{ $column['key'] }}][label]"
                                   class="form-control form-control-sm text-center mt-2 fw-semibold"
                                   value="{{ $approvalLabelInput }}"
                                   placeholder="{{ $editablePlaceholder }}"
                                   @disabled($selectedType !== $approvalType)>
                        @elseif ($groupEditable)
                            <strong>{{ $approvalLabel }}</strong>
                            <input type="text"
                                   name="approval_defaults[{{ $column['key'] }}][group]"
                                   class="form-control form-control-sm text-center mt-2 fw-semibold"
                                   value="{{ $approvalGroupInput }}"
                                   placeholder="{{ $editablePlaceholder }}"
                                   @disabled($selectedType !== $approvalType)>
                        @else
                            <small>{{ $approvalGroup }}</small>
                            <strong>{{ $approvalLabel }}</strong>
                        @endif
                        <input type="text"
                               name="approval_defaults[{{ $column['key'] }}][name]"
                               class="form-control mt-2"
                               value="{{ old("approval_defaults.{$column['key']}.name", $approvalName) }}"
                               placeholder="{{ __('Nama penanda tangan') }}"
                               @disabled($selectedType !== $approvalType)>
                        <input type="date" class="form-control mt-2" disabled>
                        <span>{{ ($column['role'] ?? null) === 'QC Inspektor' ? 'Tanda tangan user QC' : 'Tanda tangan terkunci' }}</span>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>

    <div class="d-flex flex-wrap justify-content-end gap-2">
        <a href="{{ route('admin.template-form-qc.index') }}" class="btn btn-outline-secondary">{{ __('Batal') }}</a>
        <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
    </div>
</form>

@push('scripts')
    <script>
        (() => {
            const typeSelect = document.querySelector('[data-template-type]');
            const generalEditor = document.querySelector('[data-general-editor]');
            const weldingEditor = document.querySelector('[data-welding-editor]');
            const lockedBodyEditor = document.querySelector('[data-locked-body-editor]');
            const electricalEditor = document.querySelector('[data-electrical-editor]');
            const castableSummary = document.querySelector('[data-castable-summary]');
            const bricsSummary = document.querySelector('[data-brics-summary]');
            const approvalEditors = document.querySelectorAll('[data-approval-editor]');
            const generalList = document.querySelector('[data-general-row-list]');
            const welderList = document.querySelector('[data-welder-row-list]');
            const resultList = document.querySelector('[data-result-row-list]');

            const syncType = () => {
                const isWelding = typeSelect?.value === 'welding';
                const isCastable = typeSelect?.value === 'castable';
                const isBrics = typeSelect?.value === 'brics';
                const isElectrical = typeSelect?.value === 'electrical';
                const isLockedBody = isCastable || isBrics;
                generalEditor?.classList.toggle('d-none', isWelding || isLockedBody || isElectrical);
                weldingEditor?.classList.toggle('d-none', !isWelding);
                lockedBodyEditor?.classList.toggle('d-none', !isLockedBody);
                electricalEditor?.classList.toggle('d-none', !isElectrical);
                castableSummary?.classList.toggle('d-none', !isCastable);
                bricsSummary?.classList.toggle('d-none', !isBrics);
                approvalEditors.forEach((editor) => {
                    const active = editor.dataset.approvalEditor === typeSelect?.value;
                    editor.classList.toggle('d-none', !active);
                    editor.querySelectorAll('input, select, textarea').forEach((input) => {
                        if (!input.matches('[type="date"]')) input.disabled = !active;
                    });
                });
            };

            const nextIndex = (list, selector) => list.querySelectorAll(selector).length;

            document.querySelector('[data-add-general-row]')?.addEventListener('click', () => {
                const index = nextIndex(generalList, '[data-general-row]');
                generalList.insertAdjacentHTML('beforeend', `<tr data-general-row>
                    <td><input type="number" name="general_rows[${index}][urutan]" class="form-control form-control-sm" value="${index + 1}"></td>
                    <td><input type="text" name="general_rows[${index}][item_pengecekan]" class="form-control form-control-sm" placeholder="Item Pengecekan"></td>
                    <td><input type="text" name="general_rows[${index}][standar]" class="form-control form-control-sm" placeholder="Standar"></td>
                    <td class="text-center"><input type="checkbox" disabled></td>
                    <td class="text-center"><input type="checkbox" disabled></td>
                    <td><input type="text" class="form-control form-control-sm" disabled placeholder="Diisi user"></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm" data-remove-row>Hapus</button></td>
                </tr>`);
            });

            document.querySelector('[data-add-welder-row]')?.addEventListener('click', () => {
                const index = nextIndex(welderList, '[data-welder-row]');
                welderList.insertAdjacentHTML('beforeend', `<tr data-welder-row>
                    <td><input type="text" name="welding_welder_rows[${index}][no]" class="form-control form-control-sm" value="${index + 1}"></td>
                    <td><input type="text" name="welding_welder_rows[${index}][nama_welder]" class="form-control form-control-sm"></td>
                    <td><input type="text" name="welding_welder_rows[${index}][posisi_pengelasan]" class="form-control form-control-sm"></td>
                    <td><input type="text" name="welding_welder_rows[${index}][diameter_electrode]" class="form-control form-control-sm"></td>
                    <td><input type="text" name="welding_welder_rows[${index}][electrode_filter]" class="form-control form-control-sm"></td>
                    <td><input type="text" name="welding_welder_rows[${index}][amper]" class="form-control form-control-sm"></td>
                    <td><input type="text" name="welding_welder_rows[${index}][keterangan]" class="form-control form-control-sm"></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm" data-remove-row>Hapus</button></td>
                </tr>`);
            });

            document.querySelector('[data-add-result-row]')?.addEventListener('click', () => {
                const index = nextIndex(resultList, '[data-result-row]');
                resultList.insertAdjacentHTML('beforeend', `<tr data-result-row>
                    <td><input type="text" name="welding_result_rows[${index}][no]" class="form-control form-control-sm" value="${index + 1}"></td>
                    <td><input type="text" name="welding_result_rows[${index}][deskripsi]" class="form-control form-control-sm"></td>
                    <td class="text-center"><input type="checkbox" disabled></td>
                    <td class="text-center"><input type="checkbox" disabled></td>
                    <td class="text-center"><input type="checkbox" disabled></td>
                    <td><input type="text" name="welding_result_rows[${index}][keterangan]" class="form-control form-control-sm"></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm" data-remove-row>Hapus</button></td>
                </tr>`);
            });

            const electricalFields = {
                stator: { item: 'Parameter' },
                rotor: { item: 'Parameter' },
                ovality: { ring: 'Ring', standard: 'Standar' },
                installation: { activity: 'Aktivitas', standard: 'Standar' },
                uncouple: { item: 'Item', label_1: 'Label 1', label_2: 'Label 2', label_3: 'Label 3' },
            };
            const nextElectricalIndex = (list, tableKey) => {
                const indexes = Array.from(list.querySelectorAll(`[name^="electrical_${tableKey}_rows["]`))
                    .map((input) => Number(input.name.match(/\[(\d+)]/)?.[1]))
                    .filter(Number.isFinite);

                return indexes.length ? Math.max(...indexes) + 1 : 0;
            };

            document.querySelectorAll('[data-add-electrical-row]').forEach((button) => {
                button.addEventListener('click', () => {
                    const tableKey = button.dataset.addElectricalRow;
                    const list = document.querySelector(`[data-electrical-row-list="${tableKey}"]`);
                    const index = nextElectricalIndex(list, tableKey);
                    const rowNumber = list.querySelectorAll('[data-electrical-row]').length + 1;
                    const inputs = Object.entries(electricalFields[tableKey] || {})
                        .map(([field, label]) => `<td><input type="text" name="electrical_${tableKey}_rows[${index}][${field}]" class="form-control form-control-sm" placeholder="${label}"></td>`)
                        .join('');
                    const checklistFields = tableKey === 'installation'
                        ? '<td class="text-center"><input type="checkbox" disabled></td><td><input type="text" class="form-control form-control-sm" disabled placeholder="Diisi user; wajib jika NOT OK"></td>'
                        : '';

                    list.insertAdjacentHTML('beforeend', `<tr data-electrical-row>
                        <td class="text-center">${rowNumber}</td>
                        ${inputs}
                        ${checklistFields}
                        <td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm" data-remove-row>Hapus</button></td>
                    </tr>`);
                });
            });

            document.addEventListener('click', (event) => {
                const remove = event.target.closest('[data-remove-row]');
                if (remove) {
                    remove.closest('tr')?.remove();
                }
            });

            typeSelect?.addEventListener('change', syncType);
            syncType();
        })();
    </script>
@endpush
