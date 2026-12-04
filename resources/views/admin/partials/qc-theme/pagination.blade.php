{{-- Footer tabel: ringkasan + navigasi halaman. Variabel: $paginator (LengthAwarePaginator), opsional $unit. --}}
@php $unit = $unit ?? 'hasil'; @endphp
<div class="aqc-pager">
    <div class="aqc-pager-summary">
        @if ($paginator->total() > 0)
            Menampilkan <strong>{{ $paginator->firstItem() }}</strong> sampai <strong>{{ $paginator->lastItem() }}</strong>
            dari <strong>{{ $paginator->total() }}</strong> {{ $unit }}
        @else
            Menampilkan 0 {{ $unit }}
        @endif
    </div>
    @if ($paginator->hasPages())
        <nav aria-label="Navigasi halaman">
            <ul class="aqc-pager-list">
                <li>
                    @if ($paginator->onFirstPage())
                        <span class="aqc-page is-disabled" aria-disabled="true" aria-label="Sebelumnya"><i class="bi bi-chevron-left"></i></span>
                    @else
                        <a class="aqc-page" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya"><i class="bi bi-chevron-left"></i></a>
                    @endif
                </li>
                @foreach ($paginator->onEachSide(1)->linkCollection()->slice(1, -1) as $link)
                    <li>
                        @if ($link['url'] === null)
                            <span class="aqc-page is-gap">{{ $link['label'] }}</span>
                        @elseif ($link['active'])
                            <span class="aqc-page is-active" aria-current="page">{{ $link['label'] }}</span>
                        @else
                            <a class="aqc-page" href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                        @endif
                    </li>
                @endforeach
                <li>
                    @if ($paginator->hasMorePages())
                        <a class="aqc-page" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Berikutnya"><i class="bi bi-chevron-right"></i></a>
                    @else
                        <span class="aqc-page is-disabled" aria-disabled="true" aria-label="Berikutnya"><i class="bi bi-chevron-right"></i></span>
                    @endif
                </li>
            </ul>
        </nav>
    @endif
</div>
