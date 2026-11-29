@extends('layouts.crm')

@section('title', 'Tracking Links — CRM')

@section('content')
    <h1 class="crm-page-title">Tracking Links</h1>

    @livewire('tracking.tracking-link-manager')
@endsection