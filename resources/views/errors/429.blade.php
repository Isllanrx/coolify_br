@extends('layouts.base')

@section('body')
    <body class="error-page-body text-black dark:text-inherit">
        <x-toast />
        <x-error-page
            code="429"
            :title="__('errors.429_title')"
            :description="__('errors.429_desc')" />
    </body>
@endsection
