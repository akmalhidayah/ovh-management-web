@props(['title'])

{{-- Judul seksi halaman QC/Commissioning/Template + label tanggal update. Slot = tombol aksi opsional. --}}
<div class="aqc-title-row">
    <h1 class="aqc-title">{{ $title }}</h1>
    <div class="aqc-title-side">
        {{ $slot }}
        <span class="aqc-update-pill">
            <i class="bi bi-calendar3" aria-hidden="true"></i>
            <span>Tanggal Update</span>
            <strong>{{ now()->locale('id')->translatedFormat('l, d/m/Y') }}</strong>
        </span>
    </div>
</div>
