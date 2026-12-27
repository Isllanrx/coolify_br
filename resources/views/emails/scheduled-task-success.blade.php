<x-emails.layout>
@isset($output)
{{ __('Scheduled task (:name) completed successfully with the following output:', ['name' => $task->name]) }}

<pre>
{{ $output }}
</pre>
@else
Scheduled task ({{ $task->name }}) completed successfully.
@endisset

{{ __('Click [here](:url) to view the task.', ['url' => $url]) }}
</x-emails.layout>
