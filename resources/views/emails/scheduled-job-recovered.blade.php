<x-emails.layout>
{{ __('emails.title_the_last_run_succeeded_after', ['title' => $title]) }}

@if ($url)
{{ __('emails.click_here_url_to_open_it', ['url' => $url]) }}
@endif
</x-emails.layout>
