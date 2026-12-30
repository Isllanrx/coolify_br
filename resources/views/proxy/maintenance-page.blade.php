@extends('proxy.layout')

@section('title', 'Under maintenance')

@section('content')
    <p class="status" aria-label="{{ __('common.503_service_unavailable') }}">503</p>
    <h1>{{ __('common.we_are_doing_some_maintenance') }}</h1>
    <p><span id="host">{{ __('common.this_site') }}</span> {{ __('common.is_temporarily_unavailable_for_maintenance_please') }}</p>
@endsection
