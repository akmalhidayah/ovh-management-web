<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 14mm 12mm; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            color: #142943;
            font-size: {{ $compactFont ? '8pt' : '9pt' }};
            margin: 0;
        }
        .header {
            border-bottom: 2px solid #102343;
            padding-bottom: 6px;
            margin-bottom: 10px;
        }
        .header h1 {
            margin: 0 0 3px;
            font-size: 13pt;
            color: #102343;
        }
        .header p {
            margin: 0;
            font-size: 8pt;
            color: #53667d;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        thead {
            display: table-header-group;
        }
        tr {
            page-break-inside: avoid;
        }
        th, td {
            border: 1px solid #cbd6e3;
            padding: 4px 5px;
            text-align: left;
            vertical-align: top;
            word-wrap: break-word;
        }
        thead th {
            background-color: #102343;
            color: #ffffff;
            font-weight: bold;
            font-size: {{ $compactFont ? '7.5pt' : '8.5pt' }};
        }
        tbody tr:nth-child(even) td {
            background-color: #f4f7fa;
        }
        .num {
            text-align: right;
            white-space: nowrap;
        }
        .empty {
            text-align: center;
            color: #53667d;
            padding: 12px;
        }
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
                @foreach ($headers as $index => $label)
                    <th class="{{ in_array($index, $numericColumns, true) ? 'num' : '' }}">{{ $label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $index => $cell)
                        <td class="{{ in_array($index, $numericColumns, true) ? 'num' : '' }}">{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headers) }}" class="empty">Belum ada data untuk dicetak.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
