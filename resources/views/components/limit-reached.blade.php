<div class="flex flex-col items-center justify-center h-32">
    <span class="text-xl font-bold dark:text-white">{{ __('common.you_have_reached_the_limit_of') }} {{ $name }} {{ __('common.you_can_create') }}</span>
    <span>{{ __('common.please') }} <a class="dark:text-white underline" {{ wireNavigate() }} href="{{ route('subscription.show') }}">{{ __('common.upgrade_your_subscription') }}</a> {{ __('common.to_create_more') }}
        {{ $name }}.</span>
</div>
