<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 14mm 12mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #162436; font-size: {{ $compactFont ? '8.5px' : '10px' }}; line-height: 1.35; }
        .header { border-bottom: 2px solid #102343; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { margin: 0 0 3px; font-size: 14px; color: #102343; }
        .header p { margin: 0; color: #53667d; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; table-layout: auto; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th { background: #102343; color: #ffffff; text-align: left; font-weight: 700; padding: 5px 6px; border: 1px solid #cbd6e3; }
        td { padding: 4px 6px; border: 1px solid #cbd6e3; vertical-align: top; word-wrap: break-word; }
        tbody tr:nth-child(even) td { background: #f7f9fc; }
        .num { text-align: right; white-space: nowrap; }
        .empty { text-align: center; color: #53667d; padding: 14px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $title }}</h1>
        <p>{{ $subtitle }}</p>
    </div>

    <table>
        <thead>
            <tr>
                @foreach ($headers as $idx => $label)
                    <th class="{{ in_array($idx, $numericColumns, true) ? 'num' : '' }}">{{ $label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $line)
                <tr>
                    @foreach ($line as $idx => $value)
                        <td class="{{ in_array($idx, $numericColumns, true) ? 'num' : '' }}">{{ $value }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="{{ count($headers) }}">Belum ada data untuk ditampilkan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
