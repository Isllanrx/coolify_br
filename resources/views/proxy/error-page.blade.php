@extends('proxy.layout')

@if (($status ?? 404) === 503)
    @section('title', 'Site not available')

    @section('content')
        <p class="status" aria-label="{{ __('common.503_service_unavailable') }}">503</p>
        <h1>{{ __('common.this_site_is_not_available_at') }}</h1>
        <p><span id="host">{{ __('common.this_site') }}</span> {{ __('common.cannot_answer_your_request_right_now') }}</p>
    @endsection
@else
    @section('title', 'Site not found')

    @section('content')
        <p class="status" aria-label="{{ __('common.404_not_found') }}">404</p>
        <h1>{{ __('common.there_is_no_site_at_this') }}</h1>
        <p><span id="host">{{ __('common.this_site') }}</span> is not configured on this server.</p>
    @endsection
@endif
