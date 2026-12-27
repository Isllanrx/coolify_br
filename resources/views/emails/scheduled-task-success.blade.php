<x-emails.layout>
@isset($output)
{{ __('emails.scheduled_task_name_completed_successfully_with', ['name' => $task->name]) }}

<pre>
{{ $output }}
</pre>
@else
{{ __('emails.scheduled_task_name_completed_successfully', ['name' => $task->name]) }}
@endisset

{{ __('emails.click_here_url_to_view_the', ['url' => $url]) }}
</x-emails.layout>
