<x-emails.layout>
@foreach ($databases as $database_name => $databases)

@if(data_get($databases,'failed_count') > 0)

<div style="color:red">

{{ __('emails.name_backups_there_were_some_failed', ['name' => $database_name]) }}

</div>

@else

{{ __('emails.name_backups_all_backups_were_successful', ['name' => $database_name]) }}

@endif

@endforeach
</x-emails.layout>
