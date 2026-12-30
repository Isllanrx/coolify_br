<x-emails.layout>
{{ __('emails.name_has_been_automatically_stopped_after', ['name' => $name, 'count' => $restart_count, 'max' => $max_restart_count]) }}

{{ __('emails.the_application_appears_to_be_in') }}

{{ __('emails.url', ['url' => $resource_url]) }}
</x-emails.layout>
