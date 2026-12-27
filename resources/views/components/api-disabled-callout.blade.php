@props(['message' => __('common.this_feature_uses_the_coolify_api')])

@unless (instanceSettings()->is_api_enabled)
    <x-callout type="warning" :title="__('common.api_access_is_turned_off')" {{ $attributes }}>
        {{ $message }}
        @if (isInstanceAdmin())
            <div class="mt-2">
                <a href="{{ route('settings.advanced') }}" class="button" {{ wireNavigate() }}>{{ __('common.enable_api_access') }}</a>
            </div>
        @else
            {{ __('common.ask_an_instance_admin_to_enable') }}
        @endif
    </x-callout>
@endunless
