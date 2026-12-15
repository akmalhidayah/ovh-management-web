@php
    $copy = \App\Support\Schedule\Barang\AjuanForm::text();
    $choices = \App\Support\Schedule\Barang\AjuanForm::options($sb);
    $barangFormLocale ??= \App\Support\Schedule\Barang\AjuanForm::DEFAULT_LOCALE;
    $copyIndex = $barangFormLocale === 'en' ? 1 : 0;
@endphp

<dialog class="sb-dialog sb-dialog--request" data-sb-modal="edit" aria-labelledby="sb-edit-title" lang="{{ $barangFormLocale }}">
    <header class="sb-dialog-head">
        <span class="sb-dialog-icon"><i class="bi bi-pencil" aria-hidden="true"></i></span>
        <div>
            <h2 id="sb-edit-title" data-sb-edit-text="title">{{ $copy['title'][$copyIndex] }}</h2>
            <p data-sb-edit-text="subtitle">{{ $copy['subtitle'][$copyIndex] }}</p>
        </div>
        <span class="sb-dialog-badge" data-sb-edit-mode data-sb-edit-text="add">{{ $copy['add'][$copyIndex] }}</span>
        <label class="sb-edit-language">
            <span class="visually-hidden" data-sb-edit-text="language">{{ $copy['language'][$copyIndex] }}</span>
            <select data-sb-edit-language data-save-url="{{ route('admin.schedule.barang.form-language', [], false) }}">
                <option value="id" lang="id" @selected($barangFormLocale === 'id')>Indonesia</option>
                <option value="en" lang="en" @selected($barangFormLocale === 'en')>English</option>
            </select>
        </label>
        <button type="button" class="sb-icon-btn sb-close" data-sb-close data-sb-edit-label="close" aria-label="{{ $copy['close'][$copyIndex] }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>

    <form class="sb-edit-form" data-sb-edit-form novalidate>
        <div class="sb-dialog-body sb-edit-body">
            <p class="sb-edit-legend">
                <span><span class="sb-manual-mark" aria-hidden="true">*</span> <span data-sb-edit-text="manual">{{ $copy['manual'][$copyIndex] }}</span></span>
                <span data-sb-edit-text="automatic">{{ $copy['automatic'][$copyIndex] }}</span>
            </p>
            <p class="sb-form-error" data-sb-edit-language-error role="alert" hidden></p>
            <section class="sb-edit-section sb-edit-section--tint">
                <h3 data-sb-edit-text="bom_section">{{ $copy['bom_section'][$copyIndex] }}</h3>
                <div class="sb-input-grid">
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'year', 'readOnly' => true])
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'unit', 'manual' => true, 'required' => true, 'class' => 'sb-span-2'])
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'plant_section', 'manual' => true])
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'plant', 'manual' => true, 'required' => true])
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'program', 'manual' => true, 'class' => 'sb-span-3'])
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'functional_location', 'readOnly' => true, 'class' => 'sb-span-2'])
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'equipment_description', 'readOnly' => true])
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'equipment_id', 'manual' => true, 'list' => 'sb-equipment-options'])
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'qty_bom', 'manual' => true, 'type' => 'number', 'min' => 0, 'step' => 'any'])
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'uom_bom', 'readOnly' => true])
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'lifetime', 'manual' => true, 'type' => 'number', 'min' => 0])
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'usage_plan', 'manual' => true])
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'mat_group', 'readOnly' => true])
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'mat_group_description', 'readOnly' => true])
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'mrp_type', 'readOnly' => true])
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'equipment_type', 'readOnly' => true])
                </div>
            </section>

            <section class="sb-edit-section">
                <h3 data-sb-edit-text="spec_section">{{ $copy['spec_section'][$copyIndex] }}</h3>
                <div class="sb-spec-grid">
                    <div class="sb-input-grid sb-input-grid--spec">
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'notification', 'manual' => true])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'order', 'manual' => true])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'reservation'])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'material_no', 'manual' => true, 'list' => 'sb-material-options'])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'short_text', 'readOnly' => true, 'class' => 'sb-span-2'])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'qty', 'manual' => true, 'type' => 'number', 'min' => 0.01, 'step' => 'any', 'required' => true])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'uom', 'readOnly' => true])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'brand_policy'])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'brand_reference'])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'delivery', 'manual' => true, 'type' => 'number', 'min' => 0])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'warranty', 'manual' => true, 'type' => 'number', 'min' => 0])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'warranty_type', 'class' => 'sb-span-2'])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'coo', 'manual' => true, 'class' => 'sb-span-2'])

                        <div class="sb-span-2">
                            <span class="sb-file-label" id="sb-documents-label" data-sb-edit-text="documents">{{ $copy['documents'][$copyIndex] }}</span>
                            <details class="sb-documents" data-sb-documents>
                                <summary aria-labelledby="sb-documents-label sb-documents-choice"><span id="sb-documents-choice" data-sb-document-summary>{{ $copy['pick_documents'][$copyIndex] }}</span></summary>
                                <fieldset>
                                    <legend class="visually-hidden" data-sb-edit-text="documents">{{ $copy['documents'][$copyIndex] }}</legend>
                                    @foreach ($choices['documents'] as $value => $key)
                                        <label><input type="checkbox" data-sb-document value="{{ $value }}"> <span data-sb-edit-text="{{ $key }}">{{ $copy[$key][$copyIndex] }}</span></label>
                                    @endforeach
                                </fieldset>
                            </details>
                            <input type="hidden" name="documents">
                        </div>

                        <div class="sb-span-full">
                            <span class="sb-file-label" id="sb-drawing-label" data-sb-edit-text="drawing">{{ $copy['drawing'][$copyIndex] }}</span>
                            <div class="sb-file-control">
                                <input type="file" id="sb-drawing" class="visually-hidden" data-sb-drawing accept="image/*,.pdf,.dwg"
                                       aria-labelledby="sb-drawing-action sb-drawing-label" aria-describedby="sb-drawing-name">
                                <label for="sb-drawing" id="sb-drawing-action" class="sb-btn sb-btn--light"><i class="bi bi-folder2-open" aria-hidden="true"></i> <span data-sb-edit-text="pick_file">{{ $copy['pick_file'][$copyIndex] }}</span></label>
                                <small id="sb-drawing-name" data-sb-drawing-name aria-live="polite">{{ $copy['empty_file'][$copyIndex] }}</small>
                            </div>
                        </div>
                    </div>
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'long_text', 'readOnly' => true, 'type' => 'textarea', 'class' => 'sb-long-text'])
                </div>
                <p class="sb-catalog-hint" data-sb-edit-text="catalog_hint">{{ $copy['catalog_hint'][$copyIndex] }}</p>
            </section>

            <section class="sb-edit-section">
                <h3 data-sb-edit-text="price_section">{{ $copy['price_section'][$copyIndex] }}</h3>
                <div class="sb-input-grid">
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'po_ref', 'manual' => true, 'class' => 'sb-span-2'])
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'po_date', 'manual' => true, 'type' => 'date', 'class' => 'sb-span-2'])
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'price', 'manual' => true, 'type' => 'number', 'min' => 0, 'required' => true, 'class' => 'sb-span-2'])
                    @include('modules.schedule.barang.ajuan-field', ['field' => 'link', 'type' => 'url', 'class' => 'sb-span-4'])
                </div>
            </section>

            <div class="sb-edit-last">
                <section class="sb-edit-section">
                    <h3 data-sb-edit-text="budget_section">{{ $copy['budget_section'][$copyIndex] }}</h3>
                    <div class="sb-input-grid sb-input-grid--total">
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'qty_price', 'readOnly' => true])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'total', 'readOnly' => true])
                    </div>
                </section>
                <section class="sb-edit-section sb-edit-section--tint">
                    <h3 data-sb-edit-text="evaluation_section">{{ $copy['evaluation_section'][$copyIndex] }}</h3>
                    <div class="sb-input-grid sb-input-grid--spec">
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'bom_status', 'manual' => true])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'material_category', 'manual' => true])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'qty_approved', 'manual' => true, 'type' => 'number', 'min' => 0, 'step' => 'any'])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'price_approved', 'manual' => true, 'type' => 'number', 'min' => 0])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'approved_total', 'readOnly' => true])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'status'])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'category', 'manual' => true, 'class' => 'sb-span-2'])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'stage', 'manual' => true, 'class' => 'sb-span-2'])
                        @include('modules.schedule.barang.ajuan-field', ['field' => 'evaluation_note', 'class' => 'sb-span-2'])
                    </div>
                </section>
            </div>
            <aside class="sb-info"><i class="bi bi-info-circle" aria-hidden="true"></i> <span data-sb-edit-text="info">{{ $copy['info'][$copyIndex] }}</span></aside>
        </div>

        <footer class="sb-dialog-foot">
            <p class="sb-form-error sb-edit-error" data-sb-edit-error role="alert" hidden></p>
            <button type="button" class="sb-btn sb-btn--draft" data-sb-draft data-sb-edit-text="draft">{{ $copy['draft'][$copyIndex] }}</button>
            <button type="button" class="sb-btn sb-btn--light" data-sb-close data-sb-edit-text="cancel">{{ $copy['cancel'][$copyIndex] }}</button>
            <button type="submit" class="sb-btn"><i class="bi bi-check-lg" aria-hidden="true"></i> <span data-sb-edit-text="save">{{ $copy['save'][$copyIndex] }}</span></button>
        </footer>
    </form>

    <datalist id="sb-equipment-options">
        @foreach ($sb['rows'] as $row)
            <option value="{{ $row['equipment_id'] }}" label="{{ $row['equipment_description'] }}"></option>
        @endforeach
    </datalist>
    <datalist id="sb-material-options">
        @foreach ($sb['rows'] as $row)
            <option value="{{ $row['material_no'] }}" label="{{ $row['short_text'] }}"></option>
        @endforeach
    </datalist>
    <script type="application/json" data-sb-edit-copy>{!! \Illuminate\Support\Js::encode($copy) !!}</script>
</dialog>
