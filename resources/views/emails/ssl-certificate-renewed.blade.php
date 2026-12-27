<x-emails.layout>
<h2>{{ __('common.ssl_certificates_renewed') }}</h2>

<p>{{ __('emails.ssl_certificates_have_been_renewed_for') }}</p>

<ul>
@foreach($resources as $resource)
    <li>{{ $resource->name }}</li>
@endforeach
</ul>

<div style="margin: 20px 0; padding: 15px; background-color: #fff3cd; border: 1px solid #ffeeba; border-radius: 4px;">
    <strong>{{ __('emails.action_required') }}</strong> {{ __('emails.these_resources_need_to_be_redeployed') }}
</div>

<p>{{ __('emails.the_old_ssl_certificates_will_remain') }}</p>

@if(isset($urls) && count($urls) > 0)
<div style="margin-top: 20px;">
    <p>{{ __('emails.you_can_redeploy_these_resources_here') }}</p>
    <ul>
    @foreach($urls as $name => $url)
        <li><a href="{{ $url }}">{{ $name }}</a></li>
    @endforeach
    </ul>
</div>
@endif
</x-emails.layout> 
