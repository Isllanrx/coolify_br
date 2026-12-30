<x-emails.layout>
{{ __('emails.database_backup_for_name', ['name' => $name]) }} @if($database_name)(db:{{ $database_name }})@endif with frequency of {{ $frequency }} was successful.

@isset($trigger)
{{ __('emails.trigger_trigger', ['trigger' => $trigger]) }}
@endisset
</x-emails.layout>
