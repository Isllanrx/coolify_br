<x-emails.layout>
{{ __('emails.docker_cleanup_on_name_failed_with', ['name' => $name]) }}

<pre>
{{ $text }}
</pre>

@isset($reminder)
{{ $reminder }}
@endisset

</x-emails.layout>
