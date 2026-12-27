<x-emails.layout>
{{ $title ?? "Scheduled task ({$task->name}) failed." }}

{{ $summary ?? '' }}

@isset($output)
{{ __('common.last_error') }}

<pre>
{{ $output }}
</pre>
@endisset

{{ __('emails.click_here_url_to_view_the', ['url' => $url]) }}
</x-emails.layout>
