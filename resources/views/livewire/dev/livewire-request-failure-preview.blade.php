<div class="mx-auto flex min-h-screen w-full max-w-3xl flex-col gap-6 px-6 py-12">
    <div class="flex flex-col gap-2">
        <p class="text-xs font-semibold uppercase tracking-wider text-coollabs">{{ __('common.development_tool') }}</p>
        <h1 class="text-2xl font-semibold text-neutral-950 dark:text-white">{{ __('common.livewire_request_failure_preview') }}</h1>
        <p class="text-sm leading-6 text-neutral-600 dark:text-fg-dim">
            {{ __('common.each_button_returns_proxy_style_html') }}
        </p>
    </div>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        @foreach ($statuses as $status)
            <x-forms.button wire:click="fail({{ $status }})" class="justify-between">
                <span>{{ in_array($status, [504, 522, 524], true) ? 'Gateway timeout' : 'Proxy unavailable' }}</span>
                <span class="font-mono text-xs text-neutral-500 dark:text-fg-faint">{{ $status }}</span>
            </x-forms.button>
        @endforeach
    </div>

    <p class="text-xs text-neutral-500 dark:text-fg-faint">
        {{ __('common.this_route_is_registered_only_when') }} <code class="font-mono">APP_ENV</code> {{ __('common.is_local_or_testing') }}
    </p>
</div>
