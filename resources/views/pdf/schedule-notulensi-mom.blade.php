<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Minutes of Meeting — {{ $meeting->title }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 14mm 14mm 14mm;
        }

        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 9pt;
            color: #1e293b;
            margin: 0;
            padding: 0;
            line-height: 1.42;
        }

        .page {
            position: relative;
        }

        .page-break {
            page-break-before: always;
        }

        .banner-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            border-bottom: 1.5px solid #475569;
        }

        .banner-title {
            background-color: #8b2626;
            color: #ffffff;
            font-size: 12pt;
            font-weight: 700;
            letter-spacing: 0.6px;
            padding: 8px 14px;
            width: 56%;
            vertical-align: middle;
        }

        .banner-logo-cell {
            text-align: right;
            vertical-align: middle;
            padding: 4px 0 6px 10px;
        }

        .banner-sig-logo {
            max-height: 36px;
            max-width: 150px;
        }

        .banner-sig-text {
            font-size: 8.5pt;
            font-weight: 700;
            color: #1e293b;
            letter-spacing: 0.4px;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .meta-table td,
        .meta-table th {
            border: 1px solid #94a3b8;
            padding: 5px 8px;
            vertical-align: middle;
        }

        .meta-logo-box {
            width: 24%;
            text-align: center;
            background-color: #f8fafc;
        }

        .meta-logo-box img {
            max-width: 78px;
            max-height: 78px;
        }

        .meta-doc-title {
            background-color: #f8fafc;
            font-weight: 700;
            font-size: 10pt;
            text-transform: uppercase;
            color: #0f2544;
        }

        .meta-label {
            width: 24%;
            background-color: #fde8dc;
            font-weight: 700;
            color: #1e293b;
        }

        .meta-value {
            color: #0f172a;
        }

        .agenda-list {
            margin: 0;
            padding-left: 15px;
        }

        .agenda-list li {
            margin-bottom: 2px;
        }

        .hse-box {
            border: 1px solid #cbd5e1;
            background-color: #fffbfb;
            padding: 7px 10px;
            margin-bottom: 10px;
        }

        .hse-title {
            color: #b91c1c;
            font-weight: 700;
            font-size: 9pt;
            margin: 0 0 4px 0;
        }

        .hse-list {
            margin: 0;
            padding-left: 16px;
            font-size: 8.2pt;
            color: #334155;
        }

        .hse-list li {
            margin-bottom: 2px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 8.3pt;
        }

        .items-table th {
            background-color: #d9dde2;
            color: #0f172a;
            font-weight: 700;
            text-align: center;
            border: 1px solid #64748b;
            padding: 6px 5px;
        }

        .items-table td {
            border: 1px solid #64748b;
            padding: 6px 6px;
            vertical-align: top;
            word-wrap: break-word;
        }

        .items-table td.col-no {
            text-align: center;
            font-weight: 700;
            width: 5%;
        }

        .items-table td.col-desc {
            width: 16%;
            font-weight: 600;
        }

        .items-table td.col-masalah {
            width: 22%;
        }

        .items-table td.col-tindak {
            width: 22%;
        }

        .items-table td.col-note {
            width: 22%;
        }

        .items-table td.col-pic {
            width: 13%;
        }

        .note-box {
            border: 1px solid #64748b;
            margin-top: 8px;
            margin-bottom: 14px;
        }

        .note-box-head {
            border-bottom: 1px solid #94a3b8;
            background-color: #f8fafc;
            padding: 4px 8px;
            font-weight: 700;
            font-size: 8.5pt;
        }

        .note-box-body {
            padding: 8px;
            min-height: 52px;
            font-size: 8.5pt;
            white-space: pre-line;
        }

        .sign-wrap {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .sign-wrap td.spacer {
            width: 56%;
        }

        .sign-box-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }

        .sign-box-table td {
            border: 1px solid #64748b;
            padding: 5px 8px;
            text-align: center;
        }

        .sign-city {
            font-weight: 700;
            background-color: #f8fafc;
            width: 42%;
        }

        .sign-space {
            height: 68px;
            vertical-align: top;
            padding-top: 6px !important;
        }

        .sign-name {
            font-weight: 700;
            color: #0f172a;
        }

        .attachment-heading {
            text-align: center;
            font-size: 10.5pt;
            font-weight: 700;
            letter-spacing: 0.4px;
            margin: 6px 0 10px 0;
            color: #0f2544;
        }

        .attachment-section-title {
            font-size: 9pt;
            font-weight: 700;
            margin: 0 0 6px 0;
            color: #1e293b;
        }

        .photo-frame {
            border: 1px solid #64748b;
            margin-bottom: 14px;
        }

        .photo-frame-head {
            background-color: #fde8dc;
            border-bottom: 1px solid #64748b;
            padding: 5px 8px;
            font-weight: 700;
            font-size: 8.5pt;
        }

        .photo-frame-body {
            text-align: center;
            padding: 10px;
            height: 270px;
            vertical-align: middle;
        }

        .photo-frame-body.tall {
            height: 590px;
        }

        .photo-frame-body img {
            max-width: 100%;
            max-height: 255px;
        }

        .photo-frame-body.tall img {
            max-width: 100%;
            max-height: 575px;
        }

        .photo-placeholder {
            color: #94a3b8;
            font-style: italic;
            padding-top: 110px;
        }

        .photo-placeholder.tall {
            padding-top: 260px;
        }

        .page-footer {
            margin-top: 12px;
            border-top: 1px solid #cbd5e1;
            padding-top: 4px;
            font-size: 7.5pt;
            color: #64748b;
            width: 100%;
        }

        .page-footer td.right {
            text-align: right;
        }

        .multiline {
            white-space: pre-line;
        }
    </style>
</head>
<body>
{{-- ==================== HALAMAN 1 ==================== --}}
<div class="page">
    <table class="banner-table">
        <tr>
            <td class="banner-title">MINUTES OF MEETING</td>
            <td class="banner-logo-cell">
                @if ($logoSig)
                    <img src="{{ $logoSig }}" alt="SIG" class="banner-sig-logo">
                @else
                    <span class="banner-sig-text">SEMEN INDONESIA GROUP</span>
                @endif
            </td>
        </tr>
    </table>

    <table class="meta-table">
        <tr>
            <td class="meta-logo-box" rowspan="4">
                @if ($logoTonasa)
                    <img src="{{ $logoTonasa }}" alt="PT Semen Tonasa">
                @else
                    <strong>PT SEMEN TONASA</strong>
                @endif
            </td>
            <td class="meta-doc-title" colspan="2">{{ $meeting->title ?: 'NOTULEN RAPAT' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Hari / Tanggal</td>
            <td class="meta-value">{{ $meetingDateLabel }}</td>
        </tr>
        <tr>
            <td class="meta-label">Pukul</td>
            <td class="meta-value">{{ $meeting->time_label ?: '—' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Tempat</td>
            <td class="meta-value">{{ $meeting->location ?: '—' }}</td>
        </tr>
    </table>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Plant / Kategori</td>
            <td class="meta-value">{{ $meeting->plant }} · Rapat {{ $categoryLabel }} ({{ $meeting->year }})</td>
        </tr>
        <tr>
            <td class="meta-label">Agenda</td>
            <td class="meta-value">
                @if (count($agenda) > 0)
                    <ul class="agenda-list">
                        @foreach ($agenda as $point)
                            <li>{{ $point }}</li>
                        @endforeach
                    </ul>
                @else
                    —
                @endif
            </td>
        </tr>
        <tr>
            <td class="meta-label">Pimpinan Rapat</td>
            <td class="meta-value">{{ $meeting->leader ?: '—' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Notulis</td>
            <td class="meta-value">{{ $meeting->secretary ?: '—' }}</td>
        </tr>
    </table>

    <div class="hse-box">
        <div class="hse-title">Informasi HSE</div>
        <ul class="hse-list">
            @foreach ($hse as $rule)
                <li>{{ $rule }}</li>
            @endforeach
        </ul>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th>No</th>
                <th>Deskripsi</th>
                <th>Uraian Masalah</th>
                <th>Tindak Lanjut</th>
                <th>Note</th>
                <th>PIC</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($firstPageItems as $idx => $item)
                <tr>
                    <td class="col-no">{{ $idx + 1 }}</td>
                    <td class="col-desc multiline">{{ $item->deskripsi }}</td>
                    <td class="col-masalah multiline">{{ $item->masalah }}</td>
                    <td class="col-tindak multiline">{{ $item->tindak_lanjut }}</td>
                    <td class="col-note multiline">{{ $item->note }}</td>
                    <td class="col-pic multiline">{{ $item->pic }}</td>
                </tr>
            @empty
                <tr>
                    <td class="col-no">1</td>
                    <td colspan="5" style="text-align:center;color:#64748b;font-style:italic;">Belum ada poin pembahasan tercatat.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="page-footer">
        <tr>
            <td>PT Semen Tonasa · Minutes of Meeting ({{ $categoryLabel }}) · {{ $meeting->plant }}</td>
            <td class="right">Halaman 1 dari 4</td>
        </tr>
    </table>
</div>

{{-- ==================== HALAMAN 2 ==================== --}}
<div class="page page-break">
    <table class="banner-table">
        <tr>
            <td class="banner-title">MINUTES OF MEETING</td>
            <td class="banner-logo-cell">
                @if ($logoSig)
                    <img src="{{ $logoSig }}" alt="SIG" class="banner-sig-logo">
                @else
                    <span class="banner-sig-text">SEMEN INDONESIA GROUP</span>
                @endif
            </td>
        </tr>
    </table>

    @if ($secondPageItems->count() > 0)
        <table class="items-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Deskripsi</th>
                    <th>Uraian Masalah</th>
                    <th>Tindak Lanjut</th>
                    <th>Note</th>
                    <th>PIC</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($secondPageItems as $idx => $item)
                    <tr>
                        <td class="col-no">{{ $idx + 3 }}</td>
                        <td class="col-desc multiline">{{ $item->deskripsi }}</td>
                        <td class="col-masalah multiline">{{ $item->masalah }}</td>
                        <td class="col-tindak multiline">{{ $item->tindak_lanjut }}</td>
                        <td class="col-note multiline">{{ $item->note }}</td>
                        <td class="col-pic multiline">{{ $item->pic }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div style="border:1px solid #cbd5e1;padding:12px;text-align:center;color:#64748b;font-size:8.5pt;margin-bottom:14px;">
            Seluruh poin hasil pembahasan rapat telah dicantumkan pada Halaman 1.
        </div>
    @endif

    <div class="note-box">
        <div class="note-box-head">Note :</div>
        <div class="note-box-body">{{ $meeting->footer_note ?: '—' }}</div>
    </div>

    <table class="sign-wrap">
        <tr>
            <td class="spacer"></td>
            <td>
                <table class="sign-box-table">
                    <tr>
                        <td class="sign-city">{{ $meeting->sign_city ?: 'Pangkep' }}</td>
                        <td>{{ $signDateLabel }}</td>
                    </tr>
                    <tr>
                        <td colspan="2" class="sign-space">
                            <div>TTD</div>
                            <div style="height:44px;"></div>
                            <div class="sign-name">{{ $meeting->leader ?: 'Pimpinan Rapat' }}</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="page-footer">
        <tr>
            <td>PT Semen Tonasa · Minutes of Meeting ({{ $categoryLabel }}) · {{ $meeting->plant }}</td>
            <td class="right">Halaman 2 dari 4</td>
        </tr>
    </table>
</div>

{{-- ==================== HALAMAN 3: LAMPIRAN 1 ==================== --}}
<div class="page page-break">
    <table class="banner-table">
        <tr>
            <td class="banner-title">MINUTES OF MEETING</td>
            <td class="banner-logo-cell">
                @if ($logoSig)
                    <img src="{{ $logoSig }}" alt="SIG" class="banner-sig-logo">
                @else
                    <span class="banner-sig-text">SEMEN INDONESIA GROUP</span>
                @endif
            </td>
        </tr>
    </table>

    <div class="attachment-heading">LAMPIRAN 1 — DOKUMENTASI RAPAT</div>
    <div class="attachment-section-title">A. Dokumentasi Rapat</div>

    <div class="photo-frame">
        <div class="photo-frame-head">Foto 1</div>
        <div class="photo-frame-body">
            @if ($foto1)
                <img src="{{ $foto1 }}" alt="Dokumentasi Foto 1">
            @else
                <div class="photo-placeholder">Belum ada foto dokumentasi 1</div>
            @endif
        </div>
    </div>

    <div class="photo-frame">
        <div class="photo-frame-head">Foto 2</div>
        <div class="photo-frame-body">
            @if ($foto2)
                <img src="{{ $foto2 }}" alt="Dokumentasi Foto 2">
            @else
                <div class="photo-placeholder">Belum ada foto dokumentasi 2</div>
            @endif
        </div>
    </div>

    <table class="page-footer">
        <tr>
            <td>PT Semen Tonasa · Lampiran 1 Dokumentasi Rapat · {{ $meeting->plant }}</td>
            <td class="right">Halaman 3 dari 4</td>
        </tr>
    </table>
</div>

{{-- ==================== HALAMAN 4: LAMPIRAN 2 ==================== --}}
<div class="page page-break">
    <table class="banner-table">
        <tr>
            <td class="banner-title">MINUTES OF MEETING</td>
            <td class="banner-logo-cell">
                @if ($logoSig)
                    <img src="{{ $logoSig }}" alt="SIG" class="banner-sig-logo">
                @else
                    <span class="banner-sig-text">SEMEN INDONESIA GROUP</span>
                @endif
            </td>
        </tr>
    </table>

    <div class="attachment-heading">LAMPIRAN 2 — DAFTAR HADIR RAPAT</div>
    <div class="attachment-section-title">B. Daftar Hadir Rapat</div>

    <div class="photo-frame">
        <div class="photo-frame-head">Foto Daftar Hadir</div>
        <div class="photo-frame-body tall">
            @if ($daftarHadir)
                <img src="{{ $daftarHadir }}" alt="Daftar Hadir Rapat">
            @else
                <div class="photo-placeholder tall">Belum ada foto daftar hadir</div>
            @endif
        </div>
    </div>

    <table class="page-footer">
        <tr>
            <td>PT Semen Tonasa · Lampiran 2 Daftar Hadir Rapat · {{ $meeting->plant }}</td>
            <td class="right">Halaman 4 dari 4</td>
        </tr>
    </table>
</div>
</body>
</html>
