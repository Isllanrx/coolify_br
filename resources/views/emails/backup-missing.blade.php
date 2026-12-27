{{ __('common.the_enabled_backup_schedule_for_name', ['name' => $database_name, 'days' => $days]) }}

@if ($last_execution_at)
{{ __('emails.the_last_execution_was_at_time', ['time' => $last_execution_at]) }}
@else
{{ __('emails.this_schedule_has_never_produced_an') }}
@endif
