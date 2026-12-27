<x-emails.layout>
You have been invited to "{{ \App\Notifications\ImageScan\NotificationText::mailMarkdown($team) }}" on "{{ config('app.name') }}".

{{ __('emails.please_click_here_url_to_accept', ['url' => $invitation_link]) }}

{{ __('emails.if_you_have_any_questions_please') }}<br><br>

{{ __('emails.if_it_was_not_you_who') }}
</x-emails.layout>
