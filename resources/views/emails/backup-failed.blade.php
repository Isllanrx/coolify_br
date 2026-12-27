<x-emails.layout>
@if($database_name)
{{ __('emails.database_backup_for_name_db_database', ['name' => $name, 'database' => $database_name, 'frequency' => $frequency]) }}
@else
{{ __('emails.database_backup_for_name_with_frequency', ['name' => $name, 'frequency' => $frequency]) }}
@endif

@isset($trigger)
{{ __('emails.trigger_trigger', ['trigger' => $trigger]) }}
@endisset

@isset($output)
### {{ __('common.reason') }}

{{ $output }}
@endisset

@isset($reminder)
{{ $reminder }}
@endisset
</x-emails.layout>
