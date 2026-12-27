<x-emails.layout>
{{ $summary }}

{{ __('emails.frequency_value', ['value' => $frequency]) }}

@isset($output)
### {{ __('common.reason') }}

{{ $output }}
@endisset

@isset($reminder)
{{ $reminder }}
@endisset

@if ($url)
{{ __('emails.click_here_url_to_open_the', ['url' => $url]) }}
@endif
</x-emails.layout>
