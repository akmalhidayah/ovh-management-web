@php
    $workType = request()->query('work_type', 'barang');
    $workTypeLabel = match ($workType) {
        'jasa' => 'Rencana Kerja Jasa',
        'capex' => 'Rencana Kerja Capex',
        'fabrikasi' => 'Rencana Kerja Fabrikasi',
        'pgo' => 'Rencana Kerja PGO',
        'notulensi-rapat' => 'Notulensi Rapat',
        default => 'Rencana Kerja Barang',
    };
@endphp

@extends('layouts.dashboard')
@section('title', __($workTypeLabel))
@section('page_title', __($workTypeLabel))
@section('breadcrumb_parent', __('Rencana Kerja'))
@if (in_array($workType, ['barang', 'jasa', 'capex'], true))
    @section('hide_breadcrumb', '1')
@endif
@section('content')
    @include('admin.partials.schedule-submission-periods')
    @include('modules.schedule-content', [
        'workType' => $workType,
        'workTypeLabel' => $workTypeLabel,
    ])
@endsection
