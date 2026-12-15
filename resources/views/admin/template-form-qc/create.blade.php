@extends('layouts.dashboard')

@section('title', __('Buat Template Form QC'))
@section('page_title', __('Template Form QC'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('Buat Template Form QC') }}</h1>
            <p>{{ __('Buat template QC dengan header, catatan, lampiran, dan approval standar. Admin hanya mengatur body.') }}</p>
        </div>
    </div>

    @include('admin.template-form-qc._form', [
        'action' => route('admin.template-form-qc.store'),
        'submitLabel' => 'Simpan Template',
    ])
@endsection
