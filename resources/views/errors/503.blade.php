@extends('layouts.base')

@section('body')
    <body class="error-page-body text-black dark:text-inherit">
        <x-toast />
        <x-error-page
            code="503"
            :title="__('errors.503_title')"
            :description="__('errors.503_desc')" />
    </body>
@endsection
