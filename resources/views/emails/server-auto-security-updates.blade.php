<x-emails.layout>
@if ($failed)
{{ __('emails.the_automatic_security_updates_on_your', ['name' => $name]) }}
@else
{{ __('emails.the_automatic_security_updates_on_your_server', ['name' => $name, 'packages' => count($packages)]) }}
@endif

{{ __('emails.summary_run_started_started_at_server', ['started_at' => $started_at]) }}
@if ($reboot_required)
{{ __('emails.a_reboot_is_required_to_apply') }}
@endif

@if ($packages !== [])
## {{ $failed ? 'Packages to update' : 'Updated packages' }}

@foreach ($packages as $package)
- {{ $package }}
@endforeach
@endif

@if ($error_lines !== [])
{{ __('emails.errors') }}

@foreach ($error_lines as $error)
- {{ $error }}
@endforeach
@endif

{{ __('emails.server_url', ['server_url' => $server_url]) }}
</x-emails.layout>
