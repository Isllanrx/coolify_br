{{ Illuminate\Mail\Markdown::parse('---') }}

{{ __('common.thank_you') }}<br>
{{ config('app.name') ?? 'Coolify' }}

{{ Illuminate\Mail\Markdown::parse('['.__('common.contact_support_2').'](https://coolify.io/docs/contact)') }}
