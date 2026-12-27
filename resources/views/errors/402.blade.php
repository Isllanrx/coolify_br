@extends('layouts.base')

@section('body')
    <body class="error-page-body text-black dark:text-inherit">
        <x-toast />
        <x-error-page
            code="402"
            :title="__('errors.402_title')"
            :description="__('errors.402_desc')" />
    </body>
@endsection
