<x-emails.layout>
{{ $summary }}

@if ($last_execution_at)
{{ __('emails.the_last_execution_was_at_time', ['time' => $last_execution_at]) }}
@else
{{ __('emails.this_schedule_has_never_produced_an') }}
@endif

@if ($url)
{{ __('emails.click_here_url_to_open_the', ['url' => $url]) }}
@endif
</x-emails.layout>
