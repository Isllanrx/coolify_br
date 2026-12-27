<x-emails.layout>
{{ __('emails.a_resource_container_has_been_restarted', ['container' => $containerName, 'server' => $serverName]) }}

@if ($containerName === 'coolify-proxy')
{{ __('emails.coolify_proxy_should_run_on_your') }}

{{ __('emails.if_you_dont_want_to_use') }}
@endif
</x-emails.layout>
