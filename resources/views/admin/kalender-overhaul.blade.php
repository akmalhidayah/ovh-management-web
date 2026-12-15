@extends('layouts.dashboard')
@section('title', __('Rencana Overhaul & Pengadaan'))
@section('page_title', __('Rencana Overhaul & Pengadaan'))
@section('hide_breadcrumb', true)
@section('content')
    @include('modules.kalender-overhaul-content')
@endsection
