<x-emails.layout>
{{ $intro }}
@if (count($resources) > 0)

{{ __('emails.resources') }}

@foreach ($resources as $resource)
@if ($resource['url'])
### [{{ $resource['name'] }}]({{ $resource['url'] }})
@else
### {{ $resource['name'] }}
@endif

@if ($resource['summary'] !== '')
{{ $resource['summary'] }}

@endif
@foreach ($resource['why'] as $why)
- {{ $why }}
@endforeach

@endforeach
@endif
@if (count($ignores) > 0)
{{ __('emails.ignores_that_end_within_7_days') }}

@foreach ($ignores as $ignore)
- {{ $ignore['subject'] }}{{ $ignore['resource'] ? ' on '.$ignore['resource'] : ' on all resources' }}, ends on {{ $ignore['expires_at'] }}
@endforeach

@endif
@if (count($servers) > 0)
{{ __('emails.servers_whose_scans_failed_for_2') }}

@foreach ($servers as $server)
- [{{ $server['name'] }}]({{ $server['url'] }})
@endforeach

@endif
{{ __('emails.see_all_results_on_the_security', ['url' => $url]) }}
</x-emails.layout>
