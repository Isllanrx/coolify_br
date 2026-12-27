<x-emails.layout>
{{ $summary }}

@if ($url)
{{ __('emails.click_here_url_to_open_the', ['url' => $url]) }}
@endif
</x-emails.layout>
