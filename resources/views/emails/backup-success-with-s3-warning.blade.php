<x-emails.layout>
{{ __('emails.database_backup_for_name', ['name' => $name]) }} @if($database_name)(db:{{ $database_name }})@endif with frequency of {{ $frequency }} succeeded locally but failed to upload to the backup storage.

@isset($trigger)
{{ __('emails.trigger_trigger', ['trigger' => $trigger]) }}
@endisset

@isset($s3_error)
{{ __('emails.storage_error_s3_error', ['s3_error' => $s3_error]) }}
@endisset

@if($s3_storage_url)
{{ __('emails.check_storage_configuration_s3_storage_url', ['s3_storage_url' => $s3_storage_url]) }}
@endif
</x-emails.layout>
