<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Term of Reference (TOR) — {{ $tor->title }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 15mm 15mm 15mm;
        }

        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 9pt;
            color: #1e293b;
            margin: 0;
            padding: 0;
            line-height: 1.48;
        }

        .page-break {
            page-break-before: always;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #0f2544;
            margin-bottom: 10px;
            padding-bottom: 6px;
        }

        .header-table td {
            vertical-align: middle;
            padding: 4px 0;
        }

        .header-left {
            width: 18%;
            text-align: left;
        }

        .header-center {
            width: 64%;
            text-align: center;
        }

        .header-right {
            width: 18%;
            text-align: right;
        }

        .logo-st {
            max-height: 46px;
            max-width: 72px;
        }

        .logo-sig {
            max-height: 36px;
            max-width: 120px;
        }

        .tor-super {
            font-size: 8pt;
            font-weight: 700;
            color: #64748b;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .tor-heading {
            font-size: 13pt;
            font-weight: 700;
            color: #0f2544;
            letter-spacing: 0.4px;
            margin: 2px 0;
        }

        .tor-subtitle {
            font-size: 8.5pt;
            color: #475569;
        }

        .meta-bar {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 8.4pt;
        }

        .meta-bar td {
            border: 1px solid #cbd5e1;
            padding: 5px 8px;
        }

        .meta-bar td.lbl {
            background-color: #f1f5f9;
            font-weight: 700;
            width: 18%;
            color: #0f2544;
        }

        .title-banner {
            background-color: #0f2544;
            color: #ffffff;
            padding: 8px 12px;
            font-size: 10.5pt;
            font-weight: 700;
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .section-block {
            margin-bottom: 11px;
        }

        .section-title {
            font-size: 9.5pt;
            font-weight: 700;
            color: #0f2544;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 3px;
            margin: 0 0 5px 0;
        }

        .section-body {
            font-size: 8.8pt;
            color: #1e293b;
            white-space: pre-line;
            text-align: justify;
        }

        .rundown-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            font-size: 8.5pt;
        }

        .rundown-table th {
            background-color: #0f2544;
            color: #ffffff;
            border: 1px solid #0f2544;
            padding: 6px 7px;
            text-align: left;
            font-weight: 700;
        }

        .rundown-table td {
            border: 1px solid #94a3b8;
            padding: 5px 7px;
            vertical-align: top;
        }

        .rundown-table td.col-no {
            width: 7%;
            text-align: center;
            font-weight: 700;
        }

        .rundown-table td.col-time {
            width: 22%;
        }

        .rundown-table td.col-pic {
            width: 24%;
        }

        .sign-place {
            text-align: right;
            font-size: 8.8pt;
            margin: 14px 0 8px 0;
            color: #1e293b;
        }

        .sign-grid {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }

        .sign-grid td {
            width: 50%;
            border: 1px solid #94a3b8;
            padding: 8px 12px;
            text-align: center;
            vertical-align: top;
        }

        .sign-role {
            font-weight: 700;
            color: #0f2544;
            font-size: 8.8pt;
        }

        .sign-gap {
            height: 58px;
        }

        .sign-name {
            font-weight: 700;
            text-decoration: underline;
            font-size: 9pt;
            color: #0f172a;
        }

        .sign-title {
            font-size: 8.2pt;
            color: #475569;
            margin-top: 2px;
        }

        .page-footer {
            margin-top: 14px;
            border-top: 1px solid #cbd5e1;
            padding-top: 4px;
            font-size: 7.5pt;
            color: #64748b;
            width: 100%;
        }

        .page-footer td.right {
            text-align: right;
        }
    </style>
</head>
<body>
{{-- ==================== HALAMAN 1 ==================== --}}
<div>
    <table class="header-table">
        <tr>
            <td class="header-left">
                @if ($logoTonasa)
                    <img src="{{ $logoTonasa }}" alt="PT Semen Tonasa" class="logo-st">
                @else
                    <strong>PT SEMEN TONASA</strong>
                @endif
            </td>
            <td class="header-center">
                <div class="tor-super">PT Semen Tonasa · Manajemen Overhaul</div>
                <div class="tor-heading">TERM OF REFERENCE (TOR)</div>
                <div class="tor-subtitle">Plant {{ $tor->plant }} · Tahun {{ $tor->year }}</div>
            </td>
            <td class="header-right">
                @if ($logoSig)
                    <img src="{{ $logoSig }}" alt="SIG" class="logo-sig">
                @else
                    <strong>SIG</strong>
                @endif
            </td>
        </tr>
    </table>

    <table class="meta-bar">
        <tr>
            <td class="lbl">Nomor Dokumen</td>
            <td>{{ $tor->doc_number ?: '—' }}</td>
            <td class="lbl">Tanggal</td>
            <td>{{ $torDateLabel }}</td>
        </tr>
        <tr>
            <td class="lbl">Plant / Unit</td>
            <td>{{ $tor->plant }}</td>
            <td class="lbl">Status</td>
            <td>{{ $tor->is_draft ? 'Draf' : 'Final' }}</td>
        </tr>
    </table>

    <div class="title-banner">{{ $tor->title }}</div>

    <div class="section-block">
        <div class="section-title">1. Latar Belakang</div>
        <div class="section-body">{{ $tor->background ?: '—' }}</div>
    </div>

    <div class="section-block">
        <div class="section-title">2. Maksud &amp; Tujuan</div>
        <div class="section-body">{{ $tor->objectives ?: '—' }}</div>
    </div>

    <div class="section-block">
        <div class="section-title">3. Waktu &amp; Tempat</div>
        <div class="section-body">{{ $tor->schedule_venue ?: '—' }}</div>
    </div>

    <div class="section-block">
        <div class="section-title">4. Peserta</div>
        <div class="section-body">{{ $tor->participants ?: '—' }}</div>
    </div>

    <div class="section-block">
        <div class="section-title">5. Agenda Pembahasan</div>
        <div class="section-body">{{ $tor->discussion_agenda ?: '—' }}</div>
    </div>

    <table class="page-footer">
        <tr>
            <td>PT Semen Tonasa · Term of Reference (TOR) · {{ $tor->plant }}</td>
            <td class="right">Halaman 1 dari 2</td>
        </tr>
    </table>
</div>

{{-- ==================== HALAMAN 2 ==================== --}}
<div class="page-break">
    <table class="header-table">
        <tr>
            <td class="header-left">
                @if ($logoTonasa)
                    <img src="{{ $logoTonasa }}" alt="PT Semen Tonasa" class="logo-st">
                @else
                    <strong>PT SEMEN TONASA</strong>
                @endif
            </td>
            <td class="header-center">
                <div class="tor-super">PT Semen Tonasa · Manajemen Overhaul</div>
                <div class="tor-heading">TERM OF REFERENCE (TOR)</div>
                <div class="tor-subtitle">{{ $tor->doc_number ? $tor->doc_number.' · ' : '' }}Plant {{ $tor->plant }}</div>
            </td>
            <td class="header-right">
                @if ($logoSig)
                    <img src="{{ $logoSig }}" alt="SIG" class="logo-sig">
                @else
                    <strong>SIG</strong>
                @endif
            </td>
        </tr>
    </table>

    <div class="section-block">
        <div class="section-title">6. Susunan Acara</div>
        <table class="rundown-table">
            <thead>
                <tr>
                    <th style="text-align:center;width:7%;">No</th>
                    <th style="width:22%;">Waktu</th>
                    <th>Kegiatan</th>
                    <th style="width:24%;">PIC</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rundown as $index => $row)
                    <tr>
                        <td class="col-no">{{ $index + 1 }}</td>
                        <td class="col-time">{{ $row['waktu'] ?? '—' }}</td>
                        <td>{{ $row['kegiatan'] ?? '—' }}</td>
                        <td class="col-pic">{{ $row['pic'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td class="col-no">1</td>
                        <td colspan="3" style="text-align:center;color:#64748b;font-style:italic;">Belum ada susunan acara tercatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="section-block">
        <div class="section-title">7. Output yang Diharapkan</div>
        <div class="section-body">{{ $tor->expected_output ?: '—' }}</div>
    </div>

    <div class="section-block">
        <div class="section-title">8. Dokumen Pendukung</div>
        <div class="section-body">{{ $tor->supporting_docs ?: '—' }}</div>
    </div>

    <div class="section-block">
        <div class="section-title">9. Penutup</div>
        <div class="section-body">{{ $tor->closing ?: '—' }}</div>
    </div>

    <div class="sign-place">{{ $tor->sign_city ?: 'Pangkep' }}, {{ $signDateLabel }}</div>
    <table class="sign-grid">
        <tr>
            <td>
                <div class="sign-role">Disusun Oleh,</div>
                <div class="sign-gap"></div>
                <div class="sign-name">{{ $tor->prepared_by_name ?: '........................................' }}</div>
                <div class="sign-title">{{ $tor->prepared_by_title ?: 'Penyusun Dokumen' }}</div>
            </td>
            <td>
                <div class="sign-role">Disetujui Oleh,</div>
                <div class="sign-gap"></div>
                <div class="sign-name">{{ $tor->approved_by_name ?: '........................................' }}</div>
                <div class="sign-title">{{ $tor->approved_by_title ?: 'Pimpinan / Approver' }}</div>
            </td>
        </tr>
    </table>

    <table class="page-footer">
        <tr>
            <td>PT Semen Tonasa · Term of Reference (TOR) · {{ $tor->plant }}</td>
            <td class="right">Halaman 2 dari 2</td>
        </tr>
    </table>
</div>
</body>
</html>
