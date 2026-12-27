@extends('layouts.base')

@section('body')
    <body class="error-page-body text-black dark:text-inherit">
        <x-toast />
        <x-error-page
            code="500"
            :title="__('errors.500_title')"
            :description="__('errors.500_desc')"
            tone="danger">
            @if ($exception->getMessage() !== '')
                <div class="error-message">
                    {!! Purify::clean($exception->getMessage()) !!}
                </div>
            @endif
        </x-error-page>
    </body>
@endsection
